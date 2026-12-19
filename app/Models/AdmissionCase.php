<?php

namespace App\Models;

use App\Services\AppointmentScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AdmissionCase extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['access_hash', 'access_email'];

    protected $casts = ['policy_snapshot' => 'array', 'confirmed_at' => 'datetime', 'access_expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (self $case) {
            if ($case->isDirty(['application_id', 'program_id', 'school_year', 'semester', 'classification', 'policy_key', 'policy_version', 'policy_snapshot'])) {
                throw new \LogicException('Admission scope and policy are immutable.');
            }
        });
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function bookings()
    {
        return $this->hasMany(EntranceExaminationBooking::class);
    }

    public function attempts()
    {
        return $this->hasMany(EntranceExaminationAttempt::class);
    }

    public function tracking(): array
    {
        $booking = $this->bookings()->with('session')->latest('id')->first();
        $result = $this->attempts()->whereNotNull('released_at')->latest('id')->first();
        $closed = $booking && app(AppointmentScheduleService::class)->isClosed($booking->session->date, $booking->session->start_time, $booking->session->end_time);
        $past = $booking && Carbon::parse($booking->session->date.' '.$booking->session->end_time, 'Asia/Manila')->isPast();
        [$status, $label, $message] = match (true) {
            in_array($this->application->status, ['rejected', 'cancelled', 'revision_required'], true) => [$this->application->status, ucwords(str_replace('_', ' ', $this->application->status)), 'Review the application decision and Registrar remarks before proceeding.'],
            in_array($this->qualification, ['revoked', 'reconciliation_required'], true) || $result?->revoked_at !== null => ['warning', 'Clearance under review', 'Contact the Registrar for review. Examination access and new enrollment cannot proceed until your clearance is resolved.'],
            $this->status !== 'confirmed' => ['under_review', 'Admission under review', 'Wait for the Registrar to confirm your admission documents and classification.'],
            $result?->outcome === 'passed' => ['approved', 'Passing result released', $this->application->user?->email_verified_at ? 'Your passing result is released. Sign in to your portal to continue with enrollment.' : 'Your passing result is released. Check your registered email for account activation instructions.'],
            $result?->outcome === 'failed' => ['rejected', 'Examination result released', 'View your released result using your private examination access. Contact the Registrar for guidance; retakes are not available online.'],
            $booking?->status === 'completed' => ['completed', 'Examination attended', 'Your attendance is recorded. Wait for your verified result to be released.'],
            $closed => ['warning', 'Schedule affected by closure', 'An office closure affects this appointment. Contact the Registrar before attending. Online schedule changes are unavailable.'],
            $booking?->status === 'checked_in' && ! $past => ['checked_in', 'Checked in', 'Your check-in is recorded. Follow the examination staff instructions.'],
            $past => ['warning', 'Session has ended', 'This examination session has ended. Contact the Registrar to review your booking or attendance.'],
            $booking?->status === 'confirmed' => ['confirmed', 'Appointment confirmed', 'Your appointment is confirmed. Attend at the scheduled time and follow the venue instructions.'],
            $booking?->status === 'pending' => ['pending', 'Awaiting Admin / Registrar approval', 'Your selected schedule is awaiting approval. Wait for confirmation before attending.'],
            $booking !== null => [$booking->status, ucwords(str_replace('_', ' ', $booking->status)), 'Contact the Registrar to review this booking. Online schedule changes are unavailable.'],
            default => ['info', 'Ready to book', 'Use your private examination access to choose an available session. Your booking requires Admin or Registrar approval.'],
        };

        return compact('status', 'label', 'message', 'booking', 'result', 'closed', 'past');
    }
}
