<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionEligibilityService
{
    public function casesForIdentity(?int $userId, ?string $email = null)
    {
        return AdmissionCase::whereHas('application', fn ($query) => $query->where(function ($identity) use ($userId, $email) {
            $identity->where('user_id', $userId ?: 0);
            if ($email) {
                $identity->orWhere('email', $email);
            }
        }));
    }

    /** Acquire admission locks before existing user/enrollment locks inside a write transaction. */
    public function lockForUser(int $userId, ?string $year = null, ?int $semester = null, ?int $programId = null): void
    {
        $user = User::findOrFail($userId);
        $cases = $this->casesForIdentity($userId, $user->email)->orderBy('application_id')->get();
        foreach ($cases as $snapshot) {
            $application = Application::whereKey($snapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
            if ((int) $application->user_id !== $userId) {
                throw ValidationException::withMessages(['admission' => 'This identity has an unresolved admission case. Registrar reconciliation is required.']);
            }
            if ($year !== null && ($year !== $case->school_year || $semester !== (int) $case->semester || $programId !== (int) $case->program_id)) {
                $continuing = $user->studentProfile()->where('program_id', $programId)->exists()
                    && $user->enrollments()->where('school_year', $case->school_year)->where('semester', $case->semester)
                        ->where('program_id', $programId)->where('status', 'approved')->where('is_paid', true)
                        ->whereHas('payments', fn ($q) => $q->where('status', 'verified'))->exists();
                if (! $continuing) {
                    throw ValidationException::withMessages(['admission' => 'Admission clearance does not cover this term and program. Contact the Registrar.']);
                }
            }
            $this->assertCaseOperation($case, 'enroll');
            if ($user->status !== 'active' || ! $user->email_verified_at) {
                throw ValidationException::withMessages(['admission' => 'Activate your eligible applicant account before enrolling.']);
            }
        }
    }

    public function assertUnlinkedAcademicIdentity(?int $userId, ?string $email): void
    {
        if ($this->casesForIdentity($userId, $email)->exists()) {
            throw ValidationException::withMessages(['admission' => 'Use the confirmed applicant workflow for this identity; academic-record provisioning cannot override its admission case.']);
        }
    }

    public function policyFor(string $year, int $semester, int $programId, string $classification): array
    {
        foreach (app(AdmissionSettings::class)->current(DB::transactionLevel() > 0)['policies'] as $policy) {
            if (($policy['school_year'] ?? null) === $year && ($policy['semester'] ?? null) === $semester
                && in_array($programId, $policy['program_ids'] ?? [], true) && $classification === 'new_student'
                && ! empty($policy['key']) && ! empty($policy['version']) && ($policy['exam_required'] ?? null) === true) {
                return $policy;
            }
        }
        throw ValidationException::withMessages(['admission' => 'Entrance examination settings are incomplete for this term and program. Contact the Registrar before resubmitting; your admission has not been cleared.']);
    }

    public function assertCaseOperation(AdmissionCase $case, string $operation): void
    {
        $application = $case->application()->when(DB::transactionLevel() > 0, fn ($q) => $q->lockForUpdate())->firstOrFail();
        $valid = $case->status === 'confirmed' && $case->classification === 'new_student'
            && ($case->policy_snapshot['exam_required'] ?? null) === true
            && ! in_array($case->qualification, ['revoked', 'reconciliation_required'], true)
            && in_array($application->status, ['under_review', 'approved'], true)
            && (int) $application->program_id === (int) $case->program_id
            && ! $application->pendingCancellationRequest()->exists();

        if (in_array($operation, ['activate', 'enroll', 'provision'], true)) {
            $valid = $valid && $case->qualification === 'cleared' && $case->attempts()
                ->where('outcome', 'passed')->whereNotNull('verified_at')->whereNotNull('released_at')
                ->whereNull('revoked_at')->whereHas('booking', fn ($q) => $q->where('status', 'completed')
                ->where('admission_case_id', $case->id)->whereHas('session', fn ($session) => $session
                ->where('school_year', $case->school_year)->where('semester', $case->semester)->where('program_id', $case->program_id)))
                ->when(DB::transactionLevel() > 0, fn ($q) => $q->lockForUpdate())->exists();
        } elseif ($operation !== 'book') {
            $valid = false;
        }
        if (! $valid) {
            throw ValidationException::withMessages(['admission' => 'Admission confirmation and the required released examination clearance must be resolved first.']);
        }
    }
}
