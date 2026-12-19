<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\CreditedSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentReplacementRequest;
use App\Models\EnrollmentSubjectOffering;
use App\Models\Payment;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\TimetableDraft;
use App\Models\User;
use App\Services\EnrollmentSectionAssignmentService;
use App\Services\EnrollmentSubjectReplacementService;
use App\Services\NotificationService;
use App\Services\StudentWelcome;
use App\Support\ListDateRange;
use App\Support\PromotionReviewContext;
use App\Support\TablePagination;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'review' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:200'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'school_year' => ['nullable', 'string', 'max:30'],
            'year_level' => ['nullable', 'integer', 'min:1'],
            'semester' => ['nullable', 'integer', 'min:1'],
            'classification' => ['nullable', 'in:regular,irregular'],
        ] + ListDateRange::rules($request));

        $query = Enrollment::with('user', 'program', 'payment')
            ->withExists(['replacementRequests as has_paid_resubmission' => fn ($revision) => $revision->where('status', 'reopen_requested')])
            ->awaitingRegistrarReview();
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $matches->whereHas('user', function ($user) use ($search) {
                    $user->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                })->orWhereHas('program', function ($program) use ($search) {
                    $program->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%');
                });
            });
        }
        foreach (['program_id', 'school_year', 'year_level', 'semester'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['classification'])) {
            $query->where('is_irregular', $filters['classification'] === 'irregular');
        }
        ListDateRange::apply($query, $filters, 'enrollments.created_at');
        $enrollments = $query
            ->latest()
            ->paginate(TablePagination::perPage(10))->withQueryString();

        $reviewEnrollment = null;
        if (! empty($filters['review'])) {
            $reviewEnrollment = Enrollment::whereKey($filters['review'])
                ->awaitingRegistrarReview()
                ->first();
        }

        $programs = Program::orderBy('name')->get(['id', 'name']);
        $academicFilters = [];
        foreach (['school_year', 'year_level', 'semester'] as $field) {
            $academicFilters[$field] = Enrollment::whereNotNull($field)->distinct()->orderBy($field)->pluck($field)->filter(fn ($value) => (string) $value !== '');
        }

        return view('registrar.enrollments.index', compact('enrollments', 'reviewEnrollment', 'programs', 'academicFilters'));
    }

    public function show(Request $request, Enrollment $enrollment, EnrollmentSubjectReplacementService $replacementService)
    {
        $promotionReview = $request->boolean('promotion');
        $candidateFilters = PromotionReviewContext::filters($request);
        $candidateUrl = PromotionReviewContext::url($request);
        $enrollment->load([
            'user',
            'program',
            'payment',
            'creditedSubjects.courseSubject',
            'replacementRequests.requester',
            'replacementRequests.items.originalSubject',
            'replacementRequests.items.originalSchedule.courseSubject.program',
            'replacementRequests.items.selectedSchedule.courseSubject.program',
            'replacementRequests.items.selectedSchedule.hostingProgram',
        ]);
        $subjects = CourseSubject::whereIn('id', $enrollment->subject_ids)
            ->with(['schedules.hostingProgram', 'equivalencies'])
            ->get();
        $programSubjects = CourseSubject::where('program_id', $enrollment->program_id)
            ->orderBy('year_level')->orderBy('semester')->orderBy('subject_code')
            ->get();
        $equivalentSubjects = CourseSubject::with('program')
            ->whereNotIn('id', $enrollment->subject_ids ?? [])
            ->orderBy('subject_code')
            ->get();
        $replacementRequest = $enrollment->replacementRequests
            ->where('status', 'open')
            ->sortByDesc('id')
            ->first();
        $reopenRequest = $enrollment->replacementRequests
            ->where('status', 'reopen_requested')
            ->sortByDesc('id')
            ->first();
        $replacementOptions = collect();
        if ($replacementRequest) {
            foreach ($replacementRequest->items as $item) {
                $replacementOptions[$item->id] = $replacementService->eligibleOfferings($enrollment, $item);
            }
        }

        return view('registrar.enrollments.show', compact(
            'enrollment',
            'subjects',
            'programSubjects',
            'equivalentSubjects',
            'replacementRequest',
            'reopenRequest',
            'replacementOptions',
            'promotionReview',
            'candidateFilters',
            'candidateUrl'
        ));
    }

    /**
     * Registrar-side COR lookup for any enrollment (reached from search or
     * the enrollment show page), not just the ones pending review. Reuses
     * the same student-facing Blade views since the layout is identical —
     * only the enrollment/subjects data and the "back" link differ.
     */
    public function showCor(Enrollment $enrollment)
    {
        if ($enrollment->status !== 'approved' || ! $enrollment->is_paid) {
            return redirect()->route('registrar.enrollments.show', $enrollment)
                ->with('error', 'A Certificate of Registration is only available once enrollment is approved and paid.');
        }

        $enrollment->load('user', 'program');
        $subjects = CourseSubject::whereIn('id', $enrollment->subject_ids ?? [])
            ->with('schedules.hostingProgram')
            ->orderBy('subject_code')
            ->get();
        $offeringAssignments = $enrollment->subjectOfferings()
            ->with(['classSchedule.courseSubject.program', 'classSchedule.hostingProgram'])
            ->get()
            ->keyBy('curriculum_subject_id');
        $totalUnits = $subjects->sum('units');

        return view('student.cor.show', [
            'enrollment' => $enrollment,
            'subjects' => $subjects,
            'offeringAssignments' => $offeringAssignments,
            'totalUnits' => $totalUnits,
            'backUrl' => route('registrar.enrollments.show', $enrollment),
        ]);
    }

    public function downloadCor(Enrollment $enrollment)
    {
        if ($enrollment->status !== 'approved' || ! $enrollment->is_paid) {
            return redirect()->route('registrar.enrollments.show', $enrollment)
                ->with('error', 'A Certificate of Registration is only available once enrollment is approved and paid.');
        }

        $enrollment->load('user', 'program');
        $subjects = CourseSubject::whereIn('id', $enrollment->subject_ids ?? [])
            ->with('schedules.hostingProgram')
            ->orderBy('subject_code')
            ->get();
        $offeringAssignments = $enrollment->subjectOfferings()
            ->with(['classSchedule.courseSubject.program', 'classSchedule.hostingProgram'])
            ->get()
            ->keyBy('curriculum_subject_id');
        $totalUnits = $subjects->sum('units');

        $pdf = Pdf::loadView('student.cor.pdf', compact('enrollment', 'subjects', 'totalUnits', 'offeringAssignments'));

        return $pdf->download('COR_'.str_replace(' ', '_', $enrollment->user->name).'.pdf');
    }

    public function approve(Request $request, Enrollment $enrollment, EnrollmentSubjectReplacementService $replacementService, EnrollmentSectionAssignmentService $sectionAssignmentService)
    {
        $validated = $request->validate([
            'section_choices' => ['nullable', 'array'],
            'section_choices.*' => ['nullable', 'integer', 'min:1'],
            'record_sections' => ['sometimes', 'accepted'],
            'quick_assign' => ['sometimes', 'accepted'],
            'section_exception_reason' => ['nullable', 'string', 'max:1000'],
            'target_group_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $enrollment = DB::transaction(function () use ($enrollment, $validated, $replacementService, $sectionAssignmentService, $request) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser($enrollment->user_id, $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            $lockedEnrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('enrollment_id', $lockedEnrollment->id)
                ->latest('id')
                ->first();

            if (! empty($validated['target_group_id'])) {
                if (empty($validated['record_sections'])) {
                    throw ValidationException::withMessages(['record_sections' => 'Block reassignment records sections; it does not approve enrollment.']);
                }
                $group = $sectionAssignmentService->assignPublishedGroup($lockedEnrollment, (int) $request->user()->id,
                    (int) $validated['target_group_id'], $validated['section_exception_reason'] ?? null);
                if (! $group) {
                    throw ValidationException::withMessages(['target_group_id' => 'The selected published block cannot accommodate this complete load. Previous assignments are unchanged.']);
                }

                return $lockedEnrollment;
            }

            $prepaymentAssignment = ! empty($validated['record_sections'])
                && $lockedEnrollment->status === 'pending' && $lockedEnrollment->requires_section_assignment
                && ! $lockedEnrollment->is_paid && ! $lockedEnrollment->payments()->exists();
            if (! $prepaymentAssignment && ($lockedEnrollment->requires_section_assignment || $lockedEnrollment->status !== 'pending' || ! $lockedEnrollment->is_paid || ! $payment || ! $payment->isVerified() || $payment->refund_status !== 'not_required')) {
                throw ValidationException::withMessages([
                    'enrollment' => 'The Cashier must verify payment before the Registrar can review this enrollment.',
                ]);
            }

            if (! empty($validated['quick_assign'])) {
                $reviewUrl = route('registrar.enrollments.index', ['review' => $lockedEnrollment->id]);
                if (! $prepaymentAssignment || empty($validated['record_sections'])) {
                    $exception = ValidationException::withMessages(['enrollment' => 'Quick assignment is available only for a new, unpaid enrollment that needs sections.']);
                    $exception->redirectTo = $reviewUrl;
                    throw $exception;
                }
                try {
                    $group = $sectionAssignmentService->assignPublishedGroup($lockedEnrollment, (int) $request->user()->id);
                } catch (ValidationException $exception) {
                    $exception->redirectTo = $reviewUrl;
                    throw $exception;
                }
                if (! $group) {
                    $exception = ValidationException::withMessages(['section_choices' => 'No published group can take this full load with the current seat and schedule rules. Choose sections manually or update the published timetable.']);
                    $exception->redirectTo = $reviewUrl;
                    throw $exception;
                }

                return $lockedEnrollment;
            }

            $openReplacement = EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'open')
                ->exists();
            if ($openReplacement) {
                throw ValidationException::withMessages([
                    'enrollment' => 'The student must respond to the open subject replacement request before approval.',
                ]);
            }

            $replacementService->validateApprovalLoad($lockedEnrollment, $validated['section_choices'] ?? [], ! empty($validated['record_sections']) && ! $prepaymentAssignment);
            $sectionExceptionReason = null;
            if ($prepaymentAssignment) {
                $assignedSchedules = $lockedEnrollment->subjectOfferings()->with('classSchedule')->get()->pluck('classSchedule');
                $singleGroup = $assignedSchedules->isNotEmpty()
                    && $assignedSchedules->every(fn ($schedule) => $schedule && $schedule->timetable_draft_id)
                    && $assignedSchedules->pluck('timetable_draft_id')->unique()->count() === 1
                    && $assignedSchedules->pluck('section_code')->unique()->count() === 1;
                if ($singleGroup) {
                    $assignedGroup = TimetableDraft::whereKey($assignedSchedules->first()->timetable_draft_id)
                        ->where('program_id', $lockedEnrollment->program_id)->where('year_level', $lockedEnrollment->year_level)
                        ->where('school_year', $lockedEnrollment->school_year)->where('semester', $lockedEnrollment->semester)
                        ->where('group_code', $assignedSchedules->first()->section_code)
                        ->where('status', 'published')->where('is_demo', false)->lockForUpdate()->first();
                    $singleGroup = $assignedGroup !== null;
                }
                if (! $lockedEnrollment->is_irregular && ! $singleGroup) {
                    throw ValidationException::withMessages(['section_choices' => 'Assign the complete Regular load to one published block. Use the block assignment form.']);
                }
                if ($singleGroup) {
                    $originId = $assignedGroup->cohort_origin_id ?: $assignedGroup->id;
                    if ($lockedEnrollment->original_cohort_id && (int) $lockedEnrollment->original_cohort_id !== (int) $originId
                        && trim($validated['section_exception_reason'] ?? '') === '') {
                        throw ValidationException::withMessages(['section_exception_reason' => 'Record why this student needs a different complete block.']);
                    }
                    $lockedEnrollment->original_cohort_id ??= $originId;
                    $sectionExceptionReason = $validated['section_exception_reason'] ?? null;
                }
                if (! $singleGroup) {
                    $sectionExceptionReason = trim($validated['section_exception_reason'] ?? '');
                    if ($sectionExceptionReason === '') {
                        throw ValidationException::withMessages(['section_exception_reason' => 'Record why this load needs sections outside one published group. The student may have different classmates across subjects.']);
                    }
                }
            }
            if (! empty($validated['record_sections'])) {
                if ($prepaymentAssignment) {
                    $lockedEnrollment->requires_section_assignment = false;
                }
                $lockedEnrollment->save();
                AuditLog::create([
                    'user_id' => auth()->id(), 'action' => 'enrollment.sections_reconciled',
                    'description' => 'Recorded section assignments for enrollment #'.$lockedEnrollment->id.'; enrollment remains pending.',
                    'metadata' => ['enrollment_id' => $lockedEnrollment->id, 'original_cohort_id' => $lockedEnrollment->original_cohort_id,
                        'school_year' => $lockedEnrollment->school_year, 'semester' => $lockedEnrollment->semester,
                        'assignments' => $lockedEnrollment->subjectOfferings()->pluck('class_schedule_id', 'curriculum_subject_id')->all(),
                        'section_exception_reason' => $sectionExceptionReason],
                ]);

                return $lockedEnrollment;
            }

            $user = $lockedEnrollment->user;
            if ($user->hasRole('new_applicant')) {
                $approvedApplicationExists = Application::where('user_id', $user->id)
                    ->where('program_id', $lockedEnrollment->program_id)
                    ->where('status', 'approved')
                    ->exists();

                if (! $approvedApplicationExists) {
                    throw ValidationException::withMessages([
                        'enrollment' => 'This applicant does not have an approved application for the enrollment program.',
                    ]);
                }

                $user->syncRoles(['student']);
                StudentWelcome::record($user);
            } elseif (! $user->hasAnyRole(['student', 'alumni', 'admin', 'registrar', 'cashier'])) {
                $user->assignRole('student');
            }

            $lockedEnrollment->update(['status' => 'approved']);
            $latestSubmittedRequest = EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'submitted')
                ->latest('id')
                ->first();
            $latestSubmittedRequest?->update(['status' => 'approved', 'resolved_at' => now()]);
            StudentProfile::createForEnrollmentIfMissing($user, $lockedEnrollment);

            return $lockedEnrollment->fresh(['user', 'program']);
        }, 3);

        if (! empty($validated['record_sections'])) {
            if (! $enrollment->is_paid) {
                NotificationService::sendUserUpdateSafely($enrollment->user, 'enrollment-sections-ready:'.$enrollment->id,
                    'Sections Assigned', 'The Registrar assigned your full subject load. You may now pay the enrollment fee. Final academic approval still follows payment verification.',
                    'success', route('portal.enrollment.payment-info', $enrollment), 'View payment instructions');
                foreach (User::role(['cashier', 'admin'])->get() as $cashier) {
                    NotificationService::sendForEvent($cashier, 'enrollment-sections-ready:'.$enrollment->id,
                        'Enrollment Ready for Payment', 'Sections are assigned for enrollment #'.$enrollment->id.'. Payment may now be recorded.',
                        'info', route('cashier.payments.show', $enrollment));
                }

                return redirect()->route('registrar.enrollments.show', $enrollment)->with('success', 'Sections assigned. The student can now pay; enrollment remains pending.');
            }

            return redirect()->route('registrar.enrollments.show', $enrollment)
                ->with('success', 'Sections recorded for reconciliation. Enrollment is still pending. Resolve other unknown assignments before approving.');
        }

        // ── Notify Student ────────────────────────────────────────────
        NotificationService::sendUserUpdateSafely(
            $enrollment->user,
            'enrollment-approved:'.$enrollment->id,
            'Enrollment Approved',
            'Your enrollment has been approved by the Registrar after payment verification.',
            'success',
            route('portal.enrollment.index'),
            'View enrollment status'
        );

        // ── Notify Admin ──────────────────────────────────────────────
        $admins = User::role('admin')->get();
        foreach ($admins as $admin) {
            NotificationService::send(
                $admin,
                'Enrollment Approved',
                'Registrar approved '.$enrollment->user->name.'\'s enrollment for '.
                $enrollment->program->name.'.',
                'success',
                route('registrar.enrollments.index')
            );
        }

        return redirect()->route('registrar.enrollments.index')
            ->with('success', 'Enrollment approved. Student has been notified.');
    }

    public function reject(Request $request, Enrollment $enrollment)
    {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ]);

        $enrollment = DB::transaction(function () use ($enrollment, $validated) {
            $lockedEnrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $hasVerifiedPayment = Payment::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'verified')
                ->exists();

            if ($lockedEnrollment->status !== 'pending' || ! $lockedEnrollment->is_paid || ! $hasVerifiedPayment) {
                throw ValidationException::withMessages([
                    'enrollment' => 'Only enrollments with verified payment can be rejected by the Registrar.',
                ]);
            }

            if (EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'open')
                ->exists()) {
                throw ValidationException::withMessages([
                    'enrollment' => 'The student must choose replacement or request a refund before the Registrar can reject this enrollment.',
                ]);
            }

            $lockedEnrollment->update([
                'status' => 'rejected',
                'remarks' => $validated['remarks'],
            ]);
            Payment::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'verified')
                ->update(['refund_status' => 'pending']);
            $latestSubmittedRequest = EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'submitted')
                ->latest('id')
                ->first();
            $latestSubmittedRequest?->update([
                'status' => 'denied',
                'resolved_at' => now(),
            ]);

            return $lockedEnrollment->fresh(['user']);
        });

        // ── Notify Student ────────────────────────────────────────────
        NotificationService::sendUserUpdateSafely(
            $enrollment->user,
            'enrollment-rejected:'.$enrollment->id,
            'Enrollment Rejected',
            'Your enrollment was rejected after payment was verified. Contact the Cashier to arrange a refund; refunds are handled outside this system. Reason: '.$validated['remarks'],
            'danger',
            route('portal.enrollment.index'),
            'Review enrollment'
        );

        // ── Notify Admin ──────────────────────────────────────────────
        $admins = User::role('admin')->get();
        foreach ($admins as $admin) {
            NotificationService::send(
                $admin,
                'Enrollment Rejected',
                'Registrar rejected '.$enrollment->user->name.'\'s enrollment. Reason: '.$validated['remarks'],
                'warning',
                route('registrar.enrollments.index')
            );
        }

        foreach (User::role('cashier')->get() as $cashier) {
            NotificationService::send(
                $cashier,
                'Refund Follow-up Needed',
                $enrollment->user->name."'s paid enrollment was rejected by the Registrar. Contact the student to arrange the refund.",
                'warning',
                route('cashier.payments.show', $enrollment)
            );
        }

        return redirect()->route('registrar.enrollments.index')
            ->with('success', 'Enrollment rejected. Student and Cashier have been notified about refund follow-up.');
    }

    public function acceptRejectedSubjectChoices(
        Request $request,
        Enrollment $enrollment,
        EnrollmentReplacementRequest $replacementRequest,
        EnrollmentSubjectReplacementService $replacementService
    ) {
        $request->validate(['confirm_no_refund' => ['required', 'accepted']]);

        $reopened = DB::transaction(function () use ($enrollment, $replacementRequest, $replacementService) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser($enrollment->user_id, $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            User::whereKey($enrollment->user_id)->lockForUpdate()->firstOrFail();
            $locked = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $case = EnrollmentReplacementRequest::whereKey($replacementRequest->id)
                ->where('enrollment_id', $locked->id)->lockForUpdate()->firstOrFail();
            $payments = Payment::where('enrollment_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            if ($locked->status !== 'rejected' || ! $locked->is_paid || ! $payments->last()?->isVerified()
                || $case->status !== 'reopen_requested'
                || $payments->contains(fn ($payment) => $payment->refund_status === 'refunded'
                    || $payment->refunded_at !== null || $payment->refunded_by !== null
                    || $payment->refund_reference !== null || $payment->refund_amount !== null)
                || Enrollment::where('user_id', $locked->user_id)->where('id', '!=', $locked->id)
                    ->where('school_year', $locked->school_year)->where('semester', $locked->semester)
                    ->whereIn('status', ['pending', 'approved'])->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['enrollment' => 'This proposed change cannot be accepted. Confirm the enrollment and refund state with the Cashier.']);
            }

            $items = $case->items()->with('originalSubject')->orderBy('id')->get();
            $currentIds = collect($locked->subject_ids ?? [])->map(fn ($id) => (int) $id);
            if ($items->isEmpty() || $items->contains(fn ($item) => ! $currentIds->contains((int) $item->original_subject_id))) {
                throw ValidationException::withMessages(['enrollment' => 'The proposed subjects no longer match this enrollment. Reconcile the load before accepting.']);
            }
            $schedules = ClassSchedule::whereIn('id', $items->pluck('selected_schedule_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $selectedSchedules = [];
            $targetIds = [];
            foreach ($items as $item) {
                $schedule = $schedules->get((int) $item->selected_schedule_id);
                if (! $schedule || ! $item->originalSubject) {
                    throw ValidationException::withMessages(['enrollment' => 'A proposed section is no longer available. Ask the student to submit a new choice.']);
                }
                $replacementService->assertOfferingEligible($locked, $item, $schedule);
                $targetId = (int) $schedule->course_subject_id;
                if (in_array($targetId, $targetIds, true)) {
                    throw ValidationException::withMessages(['enrollment' => 'The proposed load contains a duplicate subject. Ask the student to choose again.']);
                }
                $targetIds[] = $targetId;
                $selectedSchedules[] = $schedule;
            }
            $affectedIds = $items->pluck('original_subject_id')->map(fn ($id) => (int) $id)->all();
            if (array_intersect($targetIds, $currentIds->diff($affectedIds)->all())) {
                throw ValidationException::withMessages(['enrollment' => 'A proposed subject duplicates an unaffected subject. Ask the student to choose again.']);
            }
            $replacementService->assertNoScheduleConflicts($locked, $selectedSchedules, $affectedIds);

            $before = $currentIds->all();
            $locked->subjectOfferings()->whereIn('curriculum_subject_id', $affectedIds)->delete();
            foreach ($items as $item) {
                $schedule = $schedules->get((int) $item->selected_schedule_id);
                $locked->subjectOfferings()->create([
                    'curriculum_subject_id' => $item->original_subject_id,
                    'class_schedule_id' => $schedule->id,
                ]);
            }
            $locked->is_irregular = (bool) $case->baseline_is_irregular || $replacementService->enrollmentRequiresIrregular($locked);
            $locked->status = 'pending';
            $locked->save();

            Payment::whereIn('id', $payments->where('status', 'verified')->pluck('id'))
                ->where('refund_status', 'pending')->update(['refund_status' => 'not_required']);
            $case->update(['status' => 'submitted', 'submitted_at' => now()]);
            AuditLog::create([
                'user_id' => auth()->id(), 'action' => 'enrollment.rejected_subject_choices_accepted',
                'description' => 'Accepted proposed subject replacements for paid enrollment #'.$locked->id.'.',
                'metadata' => ['enrollment_id' => $locked->id, 'replacement_request_id' => $case->id,
                    'original_subject_ids' => $before, 'subject_ids' => $before,
                    'assignments' => $items->map(fn ($item) => ['original_subject_id' => $item->original_subject_id,
                        'selected_schedule_id' => $item->selected_schedule_id])->all(),
                    'prior_refund_statuses' => $payments->pluck('refund_status', 'id')->all(),
                    'confirmed_no_external_refund' => true],
            ]);

            return $locked->load('user');
        }, 3);

        NotificationService::sendUserUpdateSafely($reopened->user, 'enrollment-replacement-choice-accepted:'.$replacementRequest->id,
            'Replacement Choices Accepted', 'The Registrar accepted your subject choices after confirming with the Cashier. Your original verified payment remains attached; the revised enrollment is pending final review.',
            'info', route('portal.enrollment.index'), 'View enrollment status');

        return redirect()->route('registrar.enrollments.show', $enrollment)
            ->with('success', 'Subject choices accepted. The same paid enrollment is pending final Registrar review; the original verified payment was preserved.');
    }

    public function returnForSubjectReplacement(Request $request, Enrollment $enrollment)
    {
        $validated = $request->validate([
            'affected_subject_ids' => ['required', 'array', 'min:1'],
            'affected_subject_ids.*' => ['required', 'integer', 'distinct', 'exists:course_subjects,id'],
            'unavailable_schedule_ids' => ['nullable', 'array'],
            'unavailable_schedule_ids.*' => ['nullable', 'integer', 'exists:class_schedules,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'recover_rejection' => ['sometimes', 'accepted'],
            'confirm_no_refund' => $request->has('recover_rejection') ? ['required', 'accepted'] : ['sometimes', 'accepted'],
        ]);

        $replacementRequest = DB::transaction(function () use ($enrollment, $validated) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser($enrollment->user_id, $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            User::whereKey($enrollment->user_id)->lockForUpdate()->firstOrFail();
            $lockedEnrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $recovering = ! empty($validated['recover_rejection']);
            if ($recovering) {
                if (Enrollment::where('user_id', $lockedEnrollment->user_id)
                    ->where('id', '!=', $lockedEnrollment->id)
                    ->where('school_year', $lockedEnrollment->school_year)->where('semester', $lockedEnrollment->semester)
                    ->whereIn('status', ['pending', 'approved'])->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['enrollment' => 'Another active enrollment exists for this term. Reconcile it before recovering this rejection.']);
                }
                $payments = Payment::where('enrollment_id', $lockedEnrollment->id)->orderBy('id')->lockForUpdate()->get();
                if ($lockedEnrollment->status !== 'rejected' || ! $lockedEnrollment->is_paid
                    || ! $payments->last()?->isVerified()
                    || $payments->contains(fn ($payment) => $payment->refund_status === 'refunded'
                        || $payment->refunded_at !== null || $payment->refunded_by !== null
                        || $payment->refund_reference !== null || $payment->refund_amount !== null)
                    || $lockedEnrollment->replacementRequests()->whereIn('status', ['open', 'reopen_requested', 'refund_requested', 'refunded'])->exists()) {
                    throw ValidationException::withMessages(['enrollment' => 'This rejection cannot be recovered. Confirm the refund and revision state with the Cashier.']);
                }
                AuditLog::create([
                    'user_id' => auth()->id(), 'action' => 'enrollment.rejection_recovered',
                    'description' => 'Returned rejected paid enrollment #'.$lockedEnrollment->id.' for subject replacement.',
                    'metadata' => ['enrollment_id' => $lockedEnrollment->id, 'old_status' => 'rejected', 'new_status' => 'pending',
                        'original_rejection_reason' => $lockedEnrollment->remarks, 'correction_reason' => $validated['reason'],
                        'affected_subject_ids' => $validated['affected_subject_ids'],
                        'prior_refund_statuses' => $payments->pluck('refund_status', 'id')->all(), 'confirmed_no_external_refund' => true],
                ]);
                // Cancel only the uncompleted reconciliation flag; collections and receipts remain intact.
                Payment::whereIn('id', $payments->where('status', 'verified')->pluck('id'))
                    ->where('refund_status', 'pending')->update(['refund_status' => 'not_required']);
                $lockedEnrollment->update(['status' => 'pending']);
            }
            $verifiedPayment = Payment::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'verified')
                ->lockForUpdate()
                ->exists();

            if ($lockedEnrollment->status !== 'pending' || ! $lockedEnrollment->is_paid || ! $verifiedPayment) {
                throw ValidationException::withMessages([
                    'enrollment' => 'Only a paid enrollment with verified payment can be returned for subject replacement.',
                ]);
            }

            if (EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->exists()) {
                throw ValidationException::withMessages([
                    'enrollment' => 'There is already an open subject replacement request for this enrollment.',
                ]);
            }

            $currentSubjectIds = collect($lockedEnrollment->subject_ids ?? [])->map(fn ($id) => (int) $id);
            $affectedIds = collect($validated['affected_subject_ids'])->map(fn ($id) => (int) $id);
            $subjectsBelongToProgram = CourseSubject::whereIn('id', $affectedIds)
                ->where('program_id', $lockedEnrollment->program_id)
                ->count();

            if ($currentSubjectIds->intersect($affectedIds)->count() !== $affectedIds->count()
                || $subjectsBelongToProgram !== $affectedIds->count()) {
                throw ValidationException::withMessages([
                    'affected_subject_ids' => 'Select only subjects in this enrollment and its official program.',
                ]);
            }

            $unavailableSchedules = $validated['unavailable_schedule_ids'] ?? [];
            foreach ($unavailableSchedules as $subjectId => $scheduleId) {
                if (! $scheduleId) {
                    continue;
                }

                $belongsToSubject = ClassSchedule::whereKey($scheduleId)
                    ->where('course_subject_id', $subjectId)
                    ->exists();
                if (! $affectedIds->contains((int) $subjectId) || ! $belongsToSubject) {
                    throw ValidationException::withMessages([
                        'unavailable_schedule_ids' => 'An unavailable offering must belong to one of the selected affected subjects.',
                    ]);
                }
            }

            $baselineIsIrregular = EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->orderBy('id')
                ->value('baseline_is_irregular');

            $replacementRequest = EnrollmentReplacementRequest::create([
                'enrollment_id' => $lockedEnrollment->id,
                'requested_by' => auth()->id(),
                'status' => 'open',
                'reason' => trim($validated['reason']),
                'baseline_is_irregular' => $baselineIsIrregular === null
                    ? (bool) $lockedEnrollment->is_irregular
                    : (bool) $baselineIsIrregular,
            ]);
            foreach ($affectedIds as $subjectId) {
                $scheduleId = $unavailableSchedules[$subjectId] ?? null;
                if (! $scheduleId) {
                    $scheduleId = EnrollmentSubjectOffering::where('enrollment_id', $lockedEnrollment->id)
                        ->where('curriculum_subject_id', $subjectId)
                        ->value('class_schedule_id');
                }

                $replacementRequest->items()->create([
                    'original_subject_id' => $subjectId,
                    'original_schedule_id' => $scheduleId,
                ]);
            }

            return $replacementRequest->load('items.originalSubject', 'enrollment.user', 'enrollment.program');
        });

        NotificationService::sendUserUpdateSafely(
            $replacementRequest->enrollment->user,
            'subject-replacement-required:'.$replacementRequest->id,
            'Subject Replacement Required',
            'The Registrar returned your paid enrollment for a subject decision. Your verified payment remains attached. Reason: '.$replacementRequest->reason,
            'warning',
            route('portal.enrollment.index'),
            'Review enrollment'
        );

        return redirect()->route('registrar.enrollments.show', $enrollment)
            ->with('success', 'Enrollment returned to the student for subject replacement. The verified payment was preserved.');
    }

    // ── Alumni Promotion ─────────────────────────────────────────────────────
    //
    // Only available when the enrollment is approved + paid and the user still
    // holds the 'student' role. Admin is allowed as well (route middleware
    // already covers registrar|admin).

    public function promoteToAlumni(Request $request, User $user)
    {
        // Reject repeated promotion and accounts without the student role.
        if (! $user->hasRole('student') || $user->hasRole('alumni')) {
            return redirect()->back()
                ->with('error', 'This action is only available for student accounts awaiting promotion.');
        }

        $validated = $request->validate([
            'graduation_year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
        ]);

        // Serialize repeated promotions and keep profile, roles and audit atomic.
        DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $lockedUser->hasRole('student') || $lockedUser->hasRole('alumni')) {
                throw ValidationException::withMessages(['promotion' => 'This account is no longer a student awaiting promotion.']);
            }
            $profile = $lockedUser->studentProfile()->lockForUpdate()->first();
            $enrollment = $lockedUser->enrollments()->forAlumniReview()->orderByDesc('id')->lockForUpdate()->first();
            if (! $profile || $profile->academic_status === 'alumni' || ! $enrollment) {
                throw ValidationException::withMessages(['promotion' => 'Promotion requires an existing student record and an approved, paid enrollment.']);
            }
            $before = ['academic_status' => $profile->academic_status, 'graduation_year' => $profile->graduation_year];
            $profile->update(['graduation_year' => $validated['graduation_year'], 'academic_status' => 'alumni']);
            $lockedUser->removeRole('student');
            $lockedUser->assignRole('alumni');
            AuditLog::create(['user_id' => auth()->id(), 'action' => 'academic_record.promoted',
                'description' => 'Academic record #'.$profile->id.' promoted to alumni',
                'metadata' => ['record_id' => $profile->id, 'enrollment_id' => $enrollment->id, 'before' => $before,
                    'after' => ['academic_status' => 'alumni', 'graduation_year' => $validated['graduation_year']]]]);
        }, 3);

        // Notify the newly promoted alumni.
        NotificationService::send(
            $user,
            'Promoted to Alumni',
            'Congratulations! You have been officially recorded as a DTC graduate (Batch '.
                $validated['graduation_year'].'). Your alumni portal is now active.',
            'success',
            route('portal.dashboard')
        );

        return redirect()->route('registrar.students.show', ['student' => $user->studentProfile()->firstOrFail(),
            'candidates' => PromotionReviewContext::filters($request), 'promotion_complete' => 1])
            ->with('success', $user->name.' has been promoted to Alumni (Batch '.$validated['graduation_year'].').');
    }

    // ── Credited Subjects (documentation only — see CreditedSubject model) ──
    //
    // Route middleware already restricts this whole controller to
    // registrar|admin, but ownership/consistency of the *data* still needs
    // explicit checks: a course_subject_id from the client is never trusted
    // to actually belong to the enrollment's program.

    public function storeCreditedSubject(Request $request, Enrollment $enrollment)
    {
        $validated = $request->validate([
            'course_subject_id' => ['required', 'exists:course_subjects,id'],
            'equivalent_subject' => ['nullable', 'string', 'max:255'],
            'equivalent_school' => ['nullable', 'string', 'max:255'],
            'credited_units' => ['nullable', 'numeric', 'min:0', 'max:6'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        // The credited subject must be a real subject in this enrollment's
        // own program — never trust that the client-submitted ID is scoped
        // correctly on its own.
        $belongsToProgram = CourseSubject::where('id', $validated['course_subject_id'])
            ->where('program_id', $enrollment->program_id)
            ->exists();

        if (! $belongsToProgram) {
            abort(422, 'That subject does not belong to this enrollment\'s program.');
        }

        CreditedSubject::updateOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'course_subject_id' => $validated['course_subject_id'],
            ],
            [
                'equivalent_subject' => $validated['equivalent_subject'] ?? null,
                'equivalent_school' => $validated['equivalent_school'] ?? null,
                'credited_units' => $validated['credited_units'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]
        );

        return redirect()->route('registrar.enrollments.show', $enrollment)
            ->with('success', 'Credited subject saved.');
    }

    public function updateCreditedSubject(Request $request, CreditedSubject $creditedSubject)
    {
        $validated = $request->validate([
            'equivalent_subject' => ['nullable', 'string', 'max:255'],
            'equivalent_school' => ['nullable', 'string', 'max:255'],
            'credited_units' => ['nullable', 'numeric', 'min:0', 'max:6'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $creditedSubject->update(array_merge($validated, [
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]));

        return redirect()->route('registrar.enrollments.show', $creditedSubject->enrollment_id)
            ->with('success', 'Credited subject updated.');
    }

    public function destroyCreditedSubject(CreditedSubject $creditedSubject)
    {
        $enrollmentId = $creditedSubject->enrollment_id;
        $creditedSubject->delete();

        return redirect()->route('registrar.enrollments.show', $enrollmentId)
            ->with('success', 'Credited subject removed.');
    }
}
