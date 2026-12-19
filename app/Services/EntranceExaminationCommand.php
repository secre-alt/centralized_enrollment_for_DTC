<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EntranceExaminationCommand
{
    public static function authorize(User $actor, string $permission): void
    {
        abort_unless($actor->status === 'active' && $actor->hasAnyRole(['admin', 'registrar']) && $actor->can($permission), 403);
    }

    public function run(int $caseId, ?User $actor, string $action, array $command, callable $callback): array
    {
        Validator::make($command, ['operation_key' => ['required', 'uuid']])->validate();
        $applicationId = AdmissionCase::findOrFail($caseId)->application_id;

        return DB::transaction(function () use ($caseId, $applicationId, $actor, $action, $command, $callback) {
            DB::table('entrance_examination_locks')->where('id', 1)->sharedLock()->first();
            Application::whereKey($applicationId)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($caseId)->lockForUpdate()->firstOrFail();
            // Callers pass allowlisted business fields only; capabilities never enter command history.
            ksort($command);
            $fingerprint = hash('sha256', json_encode([$caseId, $actor?->id, $action, $command], JSON_THROW_ON_ERROR));
            $event = DB::table('entrance_examination_events')->where('operation_key', $command['operation_key'])->lockForUpdate()->first();
            if ($event) {
                if (! hash_equals($event->fingerprint, $fingerprint)) {
                    throw ValidationException::withMessages(['operation_key' => 'This operation identifier has already been used for a different command.']);
                }

                return json_decode($event->after, true, 512, JSON_THROW_ON_ERROR);
            }
            $before = ['status' => $case->status, 'qualification' => $case->qualification, 'version' => $case->version];
            $result = $callback($case);
            $before = $result['_before'] ?? $before;
            unset($result['_before']);
            DB::table('entrance_examination_events')->insert([
                'operation_key' => $command['operation_key'], 'admission_case_id' => $caseId,
                'actor_user_id' => $actor?->id, 'actor_case_id' => $actor ? null : $caseId,
                'action' => $action, 'fingerprint' => $fingerprint,
                'before' => json_encode($before, JSON_THROW_ON_ERROR), 'after' => json_encode($result, JSON_THROW_ON_ERROR),
                'reason' => $command['reason'] ?? $command['evidence'] ?? null, 'created_at' => now(),
            ]);

            return $result;
        }, 3);
    }
}
