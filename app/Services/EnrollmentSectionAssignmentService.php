<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\TimetableDraft;
use Illuminate\Validation\ValidationException;

class EnrollmentSectionAssignmentService
{
    /** Called inside the new-enrollment transaction, with bounded outer retries. */
    public function assignPublishedGroup(Enrollment $enrollment, ?int $actorId = null, ?int $targetGroupId = null, ?string $reason = null): ?TimetableDraft
    {
        if ($enrollment->status !== 'pending' || $enrollment->is_paid || (! $targetGroupId && ! $enrollment->requires_section_assignment)
            || $enrollment->payments()->exists() || $enrollment->replacementRequests()->exists()
            || (! $targetGroupId && $enrollment->subjectOfferings()->exists())) {
            throw ValidationException::withMessages(['enrollment' => 'Block assignment requires a pending unpaid enrollment without payment or replacement records. Use Registrar reassignment to change recorded sections.']);
        }
        if ($targetGroupId && (! $actorId || trim($reason ?? '') === '')) {
            throw ValidationException::withMessages(['section_exception_reason' => 'Record the reason for this Registrar block assignment or reassignment.']);
        }
        if (! $targetGroupId && ! $enrollment->original_cohort_id && Enrollment::where('user_id', $enrollment->user_id)
            ->where('program_id', $enrollment->program_id)->where('status', 'approved')->whereKeyNot($enrollment->id)->exists()) {
            // Historical section letters do not establish a cohort across terms.
            return null;
        }

        $subjectIds = array_map('intval', $enrollment->subject_ids ?? []);
        // Match the complete-load validator's lock order before locking offerings.
        CourseSubject::whereIn('id', $subjectIds)->orderBy('id')->lockForUpdate()->get();
        $groups = TimetableDraft::where('program_id', $enrollment->program_id)
            ->where('year_level', $enrollment->year_level)->where('school_year', $enrollment->school_year)
            ->where('semester', $enrollment->semester)->where('status', 'published')->where('is_demo', false)
            ->when($targetGroupId, fn ($query) => $query->whereKey($targetGroupId))
            ->when(! $targetGroupId && $enrollment->original_cohort_id, fn ($query) => $query
                ->where(fn ($cohort) => $cohort->where('cohort_origin_id', $enrollment->original_cohort_id)->orWhere('id', $enrollment->original_cohort_id)))
            ->orderBy('id')->lockForUpdate()->get();
        $validator = app(EnrollmentSubjectReplacementService::class);
        foreach ($groups as $group) {
            $schedules = ClassSchedule::where('timetable_draft_id', $group->id)
                ->whereIn('course_subject_id', $subjectIds)->orderBy('id')->lockForUpdate()->get();
            if (count($subjectIds) !== $schedules->count()
                || $schedules->pluck('course_subject_id')->unique()->count() !== count($subjectIds)
                || $schedules->contains(fn ($schedule) => $schedule->section_code !== $group->group_code
                    || (int) $schedule->hosting_program_id !== (int) $enrollment->program_id
                    || (! $enrollment->is_irregular && $schedule->requires_irregular))) {
                continue;
            }
            $choices = $schedules->pluck('id', 'course_subject_id')->all();
            $previous = $enrollment->subjectOfferings()->pluck('class_schedule_id', 'curriculum_subject_id')->all();
            $previousGroups = ClassSchedule::whereIn('id', array_values($previous))->pluck('timetable_draft_id')->unique()->values()->all();
            if ($targetGroupId && $previous == $choices) {
                throw ValidationException::withMessages(['target_group_id' => 'This complete block is already assigned. No changes were made.']);
            }
            if ($targetGroupId) {
                $enrollment->subjectOfferings()->delete();
            }
            try {
                // Reuses complete-load validation and current seat counts AFTER
                // offering locks. Failed reassignment rolls back in the caller's transaction.
                $validator->validateApprovalLoad($enrollment, $choices);
            } catch (ValidationException $exception) {
                if ($targetGroupId) {
                    throw $exception;
                }
                continue;
            }
            $enrollment->original_cohort_id ??= $group->cohort_origin_id ?: $group->id;
            $enrollment->requires_section_assignment = false;
            $enrollment->save();
            AuditLog::create([
                'user_id' => $actorId ?? $enrollment->user_id, 'action' => $targetGroupId ? 'enrollment.block_reassigned' : 'enrollment.sections_assigned',
                'description' => ($targetGroupId ? 'Registrar reassigned published group ' : 'Assigned published group ').$group->group_code.' to enrollment #'.$enrollment->id.'.',
                'metadata' => ['enrollment_id' => $enrollment->id, 'school_year' => $enrollment->school_year,
                    'semester' => $enrollment->semester, 'original_cohort_id' => $enrollment->original_cohort_id,
                    'timetable_draft_id' => $group->id, 'previous_timetable_ids' => $previousGroups,
                    'previous_assignments' => $previous, 'assignments' => $choices,
                    'reason' => $targetGroupId ? trim($reason) : null],
            ]);

            return $group;
        }

        return null;
    }
}
