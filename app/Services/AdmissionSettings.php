<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdmissionSettings
{
    public function current(bool $lock = false): array
    {
        $stored = $lock ? Setting::where('key', 'admission_examination')->sharedLock()->value('value') : Setting::get('admission_examination');

        return $stored === null
            ? ['enabled' => (bool) config('admission.intake_enabled'), 'policies' => config('admission.policies', [])]
            : json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
    }

    public function enabled(bool $lock = false): bool
    {
        return $this->current($lock)['enabled'] === true;
    }

    public function save(User $actor, array $input): void
    {
        abort_unless($actor->hasRole('admin'), 403);
        $intent = Validator::make($input, ['intent' => ['required', 'in:save,disable']])->validate()['intent'];
        $data = $intent === 'disable' ? [] : Validator::make($input, [
            'school_year' => ['required', 'regex:/^[0-9]{4}-[0-9]{4}$/D'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'program_ids' => ['required', 'array', 'min:1'],
            'program_ids.*' => ['required', 'integer', 'distinct', 'exists:programs,id'],
            'distinct_verifier' => ['required', 'boolean'],
            'access_minutes' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'session_minutes' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'enabled' => ['required', 'boolean'],
        ])->validate();

        DB::transaction(function () use ($actor, $intent, $data) {
            DB::table('entrance_examination_locks')->where('id', 1)->lockForUpdate()->firstOrFail();
            $before = $this->current(true);
            $after = $before;
            if ($intent === 'disable') {
                $after['enabled'] = false;
            } else {
                $term = Setting::academicSettings(true);
                $semester = match ($term['current_semester'] ?? null) {
                    '1st' => 1, '2nd' => 2, default => 0
                };
                if ($data['school_year'] !== ($term['current_school_year'] ?? '') || (int) $data['semester'] !== $semester) {
                    throw ValidationException::withMessages(['admission' => 'The academic term changed or is unsupported. Reload Academic Settings before saving examination intake.']);
                }
                $missing = Program::whereNotIn('id', $data['program_ids'])->pluck('name');
                if ($data['enabled'] && $missing->isNotEmpty()) {
                    throw ValidationException::withMessages(['program_ids' => 'Select every program available to new students before enabling intake. Missing: '.$missing->implode(', ')]);
                }
                $policies = array_values(array_filter($before['policies'], fn ($policy) => $policy['school_year'] !== $data['school_year'] || (int) $policy['semester'] !== $semester));
                $policies[] = ['key' => 'admin-settings', 'version' => (string) Str::uuid(),
                    'school_year' => $data['school_year'], 'semester' => $semester,
                    'program_ids' => array_map('intval', $data['program_ids']), 'exam_required' => true,
                    'distinct_verifier' => (bool) $data['distinct_verifier'], 'access_minutes' => (int) $data['access_minutes'],
                    'session_minutes' => (int) $data['session_minutes']];
                $after = ['enabled' => (bool) $data['enabled'], 'policies' => $policies];
            }
            Setting::set('admission_examination', json_encode($after, JSON_THROW_ON_ERROR));
            AuditLog::create(['user_id' => $actor->id, 'action' => 'settings.admission.updated',
                'description' => 'Updated examination intake settings.', 'metadata' => ['before' => $before, 'after' => $after],
                'ip_address' => request()->ip(), 'user_agent' => request()->userAgent()]);
        }, 3);
    }
}
