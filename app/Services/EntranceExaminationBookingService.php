<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EntranceExaminationBookingService
{
    public function book(int $caseId, array $input): EntranceExaminationBooking
    {
        $command = Validator::make($input, ['session_id' => ['required', 'integer'], 'operation_key' => ['required', 'uuid']])->validate();
        $result = app(EntranceExaminationCommand::class)->run($caseId, null, 'book', $command, function (AdmissionCase $case) use ($command) {
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
            $session = EntranceExaminationSession::whereKey($command['session_id'])->lockForUpdate()->firstOrFail();
            if ($case->bookings()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['booking' => 'An examination booking already exists. Contact the Registrar for assistance; retakes and rescheduling require an approved policy.']);
            }
            $this->assertOpen($session);
            if ($session->school_year !== $case->school_year || (int) $session->semester !== (int) $case->semester || $session->program_id !== $case->program_id) {
                throw ValidationException::withMessages(['session_id' => 'Select an examination for your admission term and program.']);
            }
            $occupants = $session->bookings()->whereIn('status', EntranceExaminationBooking::CAPACITY_STATUSES)->lockForUpdate()->get(['id']);
            if ($occupants->count() >= $session->capacity) {
                throw ValidationException::withMessages(['session_id' => 'This examination session is full.']);
            }
            $booking = EntranceExaminationBooking::create(['admission_case_id' => $case->id, 'session_id' => $session->id,
                'reference' => 'EXAM-'.Str::upper(Str::random(16)), 'status' => 'pending']);

            return ['booking_id' => $booking->id, 'status' => 'pending', 'version' => 1];
        });

        return EntranceExaminationBooking::findOrFail($result['booking_id']);
    }

    public function transition(int $bookingId, User $actor, string $action, int $version, string $operationKey): EntranceExaminationBooking
    {
        EntranceExaminationCommand::authorize($actor, $action === 'confirm' ? 'entrance-exams.approve-bookings' : 'entrance-exams.record-attendance');
        $snapshot = EntranceExaminationBooking::findOrFail($bookingId);
        $result = app(EntranceExaminationCommand::class)->run($snapshot->admission_case_id, $actor, $action,
            ['booking_id' => $bookingId, 'version' => $version, 'operation_key' => $operationKey], function ($case) use ($snapshot, $bookingId, $action, $version) {
                app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
                $session = EntranceExaminationSession::whereKey($snapshot->session_id)->lockForUpdate()->firstOrFail();
                $booking = EntranceExaminationBooking::whereKey($bookingId)->lockForUpdate()->firstOrFail();
                $transition = ['confirm' => ['pending', 'confirmed'], 'check_in' => ['confirmed', 'checked_in'], 'complete' => ['checked_in', 'completed']][$action] ?? null;
                if (! $transition || $booking->version !== $version || $booking->status !== $transition[0]) {
                    throw ValidationException::withMessages(['booking' => 'The booking changed or this action is unavailable. Refresh before trying again.']);
                }
                if ($action === 'confirm') {
                    $this->assertOpen($session);
                } else {
                    $start = Carbon::parse($session->date.' '.$session->start_time, 'Asia/Manila');
                    $end = Carbon::parse($session->date.' '.$session->end_time, 'Asia/Manila');
                    if (now()->lt($start) || now()->gt($end) || app(AppointmentScheduleService::class)->isClosed($session->date, $session->start_time, $session->end_time, true)) {
                        throw ValidationException::withMessages(['booking' => 'Attendance must be recorded during the scheduled open examination session.']);
                    }
                }
                $before = $booking->only(['id', 'session_id', 'status', 'version']);
                $booking->update(['status' => $transition[1], 'version' => $version + 1]);
                if ($action === 'confirm') {
                    DB::table('admission_deliveries')->insertOrIgnore(['admission_case_id' => $case->id,
                        'intent_key' => 'booking-approved:'.$booking->id.':'.$booking->version, 'kind' => 'booking_approved',
                        'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
                }
                if ($action === 'complete') {
                    EntranceExaminationAttempt::create(['admission_case_id' => $case->id, 'booking_id' => $bookingId, 'attempt_number' => 1]);
                }

                return ['_before' => $before, 'booking_id' => $bookingId, 'status' => $booking->status, 'version' => $booking->version];
            });

        return EntranceExaminationBooking::findOrFail($result['booking_id']);
    }

    private function assertOpen(EntranceExaminationSession $session): void
    {
        if ($session->status !== 'published' || Carbon::parse($session->date.' '.$session->start_time, 'Asia/Manila')->lte(now())
            || app(AppointmentScheduleService::class)->isClosed($session->date, $session->start_time, $session->end_time, true)) {
            throw ValidationException::withMessages(['session_id' => 'This examination session is not available for booking.']);
        }
    }
}
