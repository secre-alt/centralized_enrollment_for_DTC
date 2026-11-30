<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory;

    // Attendance consumes the reserved seat, even when recorded before the scheduled start.
    public const CAPACITY_STATUSES = ['pending', 'confirmed', 'checked_in', 'completed'];

    public function scopeOccupyingCapacity($query)
    {
        return $query->whereIn($this->qualifyColumn('status'), self::CAPACITY_STATUSES);
    }

    protected $fillable = [
        'user_id', 'appointment_service_id', 'appointment_slot_id', 'document_type', 'purpose', 'status', 'remarks',
        'visit_type', 'reference_number', 'confirmed_by', 'confirmed_at', 'checked_in_by', 'checked_in_at',
        'completed_at', 'completed_by', 'cancellation_reason', 'rejection_reason', 'staff_remarks',
    ];

    protected $casts = ['confirmed_at' => 'datetime', 'checked_in_at' => 'datetime', 'completed_at' => 'datetime', 'lifecycle_version' => 'integer'];

    protected static function booted(): void
    {
        static::creating(function (self $appointment) {
            if ($appointment->appointment_service_id && ! $appointment->reference_number) {
                $appointment->reference_number = 'DTC-APT-'.Str::upper((string) Str::uuid());
            }
        });
    }

    public function service()
    {
        return $this->belongsTo(AppointmentService::class, 'appointment_service_id');
    }

    public function lifecycleEvents()
    {
        return $this->hasMany(AppointmentLifecycleEvent::class);
    }

    public function previousAppointment()
    {
        return $this->belongsTo(self::class, 'previous_appointment_id');
    }

    public function successorAppointment()
    {
        return $this->hasOne(self::class, 'previous_appointment_id');
    }

    public function documentItems()
    {
        return $this->hasMany(AppointmentDocumentItem::class);
    }

    public function disruptions()
    {
        return $this->hasMany(AppointmentDisruption::class);
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function slot()
    {
        return $this->belongsTo(AppointmentSlot::class, 'appointment_slot_id');
    }

    public function payments()
    {
        return $this->hasMany(\App\Models\AppointmentPayment::class);
    }

    public function latestPayment()
    {
        return $this->hasOne(\App\Models\AppointmentPayment::class)->latestOfMany();
    }

    public function documentRequest()
    {
        return $this->hasOne(DocumentRequest::class);
    }

    public function documentRequests()
    {
        return $this->hasMany(DocumentRequest::class);
    }

    public function paymentDocuments()
    {
        return DocumentRequest::forPaymentAppointment($this->id);
    }

    public function getDocumentLabelsAttribute(): Collection
    {
        $labels = $this->documentRequests
            ->pluck('document_label')
            ->filter()
            ->unique()
            ->values();

        if ($labels->isNotEmpty()) {
            return $labels;
        }

        $legacyLabel = match ($this->document_type) {
            'transcript', 'tor' => 'Transcript of Records',
            'diploma' => 'Diploma',
            'certification' => 'Certification',
            'true_copy' => 'True Copy of Records',
            default => ucfirst(str_replace('_', ' ', (string) $this->document_type)),
        };

        return collect([$legacyLabel])->filter()->values();
    }

    public function isPaid(): bool
    {
        return $this->payments()->where('status', 'verified')->exists();
    }

    public function scheduleHasPassed(): bool
    {
        if (! in_array($this->status, ['pending', 'confirmed'], true) || ! $this->slot) {
            return false;
        }

        return \Carbon\Carbon::parse($this->slot->date.' '.$this->slot->end_time, config('app.timezone'))->lte(now());
    }

    public function paymentNotRequired(): bool
    {
        $documents = $this->documentRequests;
        return $documents->isNotEmpty() && $documents->every(fn ($document) => $document->paymentNotRequired());
    }

    public function canBeConfirmed(): bool
    {
        if ($this->visit_type === 'claiming') {
            return false;
        }
        if ($this->status !== 'pending') {
            return false;
        }

        $slot = $this->relationLoaded('slot') ? $this->getRelation('slot') : $this->slot()->first();
        if (! $slot) {
            return false;
        }

        $isPast = $slot->date < today()->toDateString()
            || ($slot->date === today()->toDateString() && $slot->start_time <= now()->format('H:i:s'));
        $activeBookings = $slot->appointments()->occupyingCapacity()->count();
        $schedule = app(\App\Services\AppointmentScheduleService::class);

        $slotIsAvailable = ($slot->status ?? 'open') === 'open'
            && ! $isPast
            && ! $schedule->isClosed($slot->date, $slot->start_time, $slot->end_time)
            && $activeBookings <= $slot->max_bookings;

        if (! $slotIsAvailable) {
            return false;
        }

        if ($this->appointment_service_id) {
            return $this->service?->is_active
                && collect($this->service->eligible_roles)->intersect($this->user->getRoleNames())->isNotEmpty();
        }

        $documentRequests = $this->relationLoaded('documentRequests')
            ? $this->getRelation('documentRequests')
            : $this->documentRequests()->get();
        if ($documentRequests->isEmpty()) {
            return true;
        }

        $user = $this->relationLoaded('user') ? $this->getRelation('user') : $this->user()->first();
        $studentBooking = $this->visit_type === 'submission' || ($user?->hasRole(['student', 'new_applicant']) ?? false);

        return $documentRequests->every(function ($documentRequest) use ($studentBooking) {
            if ($studentBooking && in_array($documentRequest->status, ['submitted', 'processing'], true)) {
                return true;
            }

            return $documentRequest->status === 'ready' && $documentRequest->paymentSatisfied();
        });
    }
}
