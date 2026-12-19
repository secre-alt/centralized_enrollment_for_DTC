<?php

namespace App\Services;

use App\Models\EntranceExaminationAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EntranceExaminationResultService
{
    public function command(int $attemptId, User $actor, string $action, array $input): EntranceExaminationAttempt
    {
        $permission = ['record' => 'record', 'verify' => 'verify', 'release' => 'release', 'revoke' => 'revoke'][$action] ?? null;
        abort_unless($permission, 404);
        EntranceExaminationCommand::authorize($actor, 'entrance-exams.'.$permission.'-results');
        $command = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'operation_key' => ['required', 'uuid'],
            'outcome' => [$action === 'record' ? 'required' : 'prohibited', 'in:passed,failed'],
            'reason' => ['required', 'string', 'max:2000']])->validate();
        $command['attempt_id'] = $attemptId;
        $snapshot = EntranceExaminationAttempt::findOrFail($attemptId);
        app(EntranceExaminationCommand::class)->run($snapshot->admission_case_id, $actor, 'result-'.$action, $command, function ($case) use ($attemptId, $actor, $action, $command) {
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
            $attempt = EntranceExaminationAttempt::whereKey($attemptId)->lockForUpdate()->firstOrFail();
            if ($attempt->version !== (int) $command['version'] || $attempt->revoked_at || $attempt->booking->status !== 'completed'
                || $attempt->booking->admission_case_id !== $case->id) {
                throw ValidationException::withMessages(['result' => 'The result changed or attendance is incomplete. Refresh before trying again.']);
            }
            $changes = ['version' => $attempt->version + 1, 'reason' => $command['reason']];
            $before = $attempt->only(['id', 'outcome', 'version', 'recorded_by', 'verified_by', 'released_by', 'revoked_by', 'reason']);
            if ($action === 'record' && ! $attempt->verified_at && ! $attempt->released_at) {
                $changes += ['outcome' => $command['outcome'], 'recorded_by' => $actor->id, 'recorded_at' => now()];
            } elseif ($action === 'verify' && $attempt->recorded_at && ! $attempt->verified_at && ! $attempt->released_at) {
                $separation = $case->policy_snapshot['distinct_verifier'] ?? null;
                if (! is_bool($separation) || ($separation && $attempt->recorded_by === $actor->id)) {
                    throw ValidationException::withMessages(['result' => 'Verification requires the approved recorder/verifier separation policy and an eligible verifier.']);
                }
                $changes += ['verified_by' => $actor->id, 'verified_at' => now()];
            } elseif ($action === 'release' && $attempt->verified_at && ! $attempt->released_at) {
                $changes += ['released_by' => $actor->id, 'released_at' => now()];
            } elseif ($action === 'revoke' && $attempt->released_at) {
                $user = $case->application->user;
                if ($user && ($user->status !== 'pending' || $user->email_verified_at || $user->enrollments()->exists())) {
                    throw ValidationException::withMessages(['result' => 'Post-activation revocation requires an approved academic and financial reconciliation procedure.']);
                }
                $changes += ['revoked_by' => $actor->id, 'revoked_at' => now()];
                if ($user) {
                    Password::broker('users')->deleteToken($user);
                }
                $case->update(['qualification' => 'revoked', 'access_hash' => null,
                    'access_generation' => $case->access_generation + 1, 'version' => $case->version + 1]);
            } else {
                throw ValidationException::withMessages(['result' => 'This result transition is unavailable.']);
            }
            $attempt->update($changes);
            if ($action === 'release' && $attempt->outcome === 'passed') {
                $case->update(['qualification' => 'cleared', 'version' => $case->version + 1]);
                app(ApplicantAccountProvisioningService::class)->provision($case);
            }

            return ['_before' => $before, 'attempt_id' => $attemptId, 'outcome' => $attempt->outcome, 'version' => $attempt->version,
                'recorded_by' => $attempt->recorded_by, 'verified_by' => $attempt->verified_by,
                'released_by' => $attempt->released_by, 'revoked_by' => $attempt->revoked_by];
        });

        return $snapshot->fresh();
    }
}
