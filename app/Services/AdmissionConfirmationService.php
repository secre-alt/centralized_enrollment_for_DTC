<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdmissionConfirmationService
{
    public function snapshot(Application $application): void
    {
        if ($application->academic_status !== 'new_student') {
            return;
        }
        DB::table('entrance_examination_locks')->where('id', 1)->sharedLock()->firstOrFail();
        if (! app(AdmissionSettings::class)->enabled(true)) {
            return;
        }
        $academic = Setting::academicSettings(true);
        $year = (string) ($academic['current_school_year'] ?? '');
        $semester = match ($academic['current_semester'] ?? null) {
            '1st' => 1, '2nd' => 2, default => 0
        };
        $policy = app(AdmissionEligibilityService::class)->policyFor($year, $semester, $application->program_id, 'new_student');
        AdmissionCase::create(['application_id' => $application->id, 'program_id' => $application->program_id,
            'school_year' => $year, 'semester' => $semester, 'classification' => 'new_student',
            'policy_key' => $policy['key'], 'policy_version' => $policy['version'], 'policy_snapshot' => $policy]);
    }

    public function confirm(int $applicationId, User $actor, array $command): AdmissionCase
    {
        EntranceExaminationCommand::authorize($actor, 'admissions.confirm');
        $command = Validator::make($command, [
            'school_year' => ['required', 'regex:/^\d{4}-\d{4}$/'], 'semester' => ['required', 'integer', 'in:1,2'],
            'classification' => ['required', 'in:new_student'], 'evidence' => ['required', 'string', 'max:2000'],
            'operation_key' => ['required', 'uuid'],
        ])->validate();

        return DB::transaction(function () use ($applicationId, $actor, $command) {
            DB::table('entrance_examination_locks')->where('id', 1)->sharedLock()->first();
            $application = Application::whereKey($applicationId)->lockForUpdate()->firstOrFail();
            if ($application->academic_status !== $command['classification']) {
                throw ValidationException::withMessages(['classification' => 'Verify and reconcile the applicant classification before confirming an examination admission.']);
            }
            $case = AdmissionCase::where('application_id', $applicationId)->lockForUpdate()->first();
            if (! $case) {
                if (! app(AdmissionSettings::class)->enabled(true)) {
                    throw ValidationException::withMessages(['admission' => 'New examination intake is disabled.']);
                }
                $policy = app(AdmissionEligibilityService::class)->policyFor($command['school_year'], (int) $command['semester'], $application->program_id, $command['classification']);
                $case = AdmissionCase::create([
                    'application_id' => $applicationId, 'program_id' => $application->program_id,
                    'school_year' => $command['school_year'], 'semester' => $command['semester'],
                    'classification' => $command['classification'], 'policy_key' => $policy['key'],
                    'policy_version' => $policy['version'], 'policy_snapshot' => $policy,
                ]);
            }
            app(EntranceExaminationCommand::class)->run($case->id, $actor, 'confirm-admission', $command, function ($locked) use ($application, $actor, $command) {
                if ($application->status !== 'under_review' || $application->user_id || User::where('email', $application->email)->exists() || $application->pendingCancellationRequest()->exists()
                    || $locked->status !== 'awaiting_confirmation' || $locked->school_year !== $command['school_year']
                    || (int) $locked->program_id !== (int) $application->program_id || $locked->classification !== $command['classification']
                    || (int) $locked->semester !== (int) $command['semester']) {
                    throw ValidationException::withMessages(['admission' => 'This admission cannot be confirmed in its current state.']);
                }
                $locked->update(['status' => 'confirmed', 'confirmation_evidence' => $command['evidence'],
                    'confirmed_by' => $actor->id, 'confirmed_at' => now(), 'version' => $locked->version + 1]);
                DB::table('admission_deliveries')->insert(['admission_case_id' => $locked->id,
                    'intent_key' => 'exam-access:'.$locked->id, 'kind' => 'exam_access', 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now()]);

                return ['case_id' => $locked->id, 'status' => 'confirmed'];
            });

            return $case->fresh();
        }, 3);
    }
}
