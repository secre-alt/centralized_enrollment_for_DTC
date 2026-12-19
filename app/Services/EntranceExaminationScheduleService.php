<?php

namespace App\Services;

use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EntranceExaminationScheduleService
{
    public function affectedBookings(array $dates, bool $lock = false)
    {
        return EntranceExaminationBooking::whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->whereHas('session', fn ($q) => $q->whereBetween('date', [$dates['start_date'], $dates['end_date']])
                ->when(! empty($dates['start_time']), fn ($times) => $times->where('start_time', '<', $dates['end_time'])->where('end_time', '>', $dates['start_time'])))
            ->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get();
    }

    public function create(User $actor, array $input): EntranceExaminationSession
    {
        EntranceExaminationCommand::authorize($actor, 'entrance-exams.manage-schedules');
        $data = Validator::make($input, [
            'school_year' => ['required', 'regex:/^\d{4}-\d{4}$/'], 'semester' => ['required', 'integer', 'in:1,2'],
            'program_id' => ['required', 'integer', 'exists:programs,id'], 'date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'venue' => ['required', 'string', 'max:255'], 'instructions' => ['nullable', 'string', 'max:4000'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'], 'status' => ['required', 'in:published'],
            'operation_key' => ['required', 'uuid'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data) {
            DB::table('entrance_examination_locks')->where('id', 1)->lockForUpdate()->first();
            ksort($data);
            $fingerprint = hash('sha256', json_encode([$actor->id, $data], JSON_THROW_ON_ERROR));
            $event = DB::table('entrance_examination_events')->where('operation_key', $data['operation_key'])->first();
            if ($event) {
                abort_unless(hash_equals($event->fingerprint, $fingerprint), 409);

                return EntranceExaminationSession::findOrFail(json_decode($event->after, true)['session_id']);
            }
            app(AdmissionEligibilityService::class)->policyFor($data['school_year'], (int) $data['semester'], (int) $data['program_id'], 'new_student');
            if (app(AppointmentScheduleService::class)->isClosed($data['date'], $data['start_time'], $data['end_time'], true)) {
                throw ValidationException::withMessages(['date' => 'The examination conflicts with an office closure.']);
            }
            $session = EntranceExaminationSession::create(collect($data)->except('operation_key')->all() + ['created_by' => $actor->id]);
            DB::table('entrance_examination_events')->insert(['operation_key' => $data['operation_key'], 'actor_user_id' => $actor->id,
                'action' => 'session-created', 'fingerprint' => $fingerprint, 'after' => json_encode(['session_id' => $session->id]), 'created_at' => now()]);

            return $session;
        }, 3);
    }
}
