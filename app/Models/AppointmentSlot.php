<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentSlot extends Model
{
    use HasFactory;
    protected $fillable = ['date', 'start_time', 'end_time', 'max_bookings', 'source', 'status'];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function hasStarted(): bool
    {
        $now = now('Asia/Manila');

        return $this->date < $now->toDateString()
            || ($this->date === $now->toDateString() && $this->start_time <= $now->format('H:i:s'));
    }

    public function scopePast($query, bool $past = true)
    {
        $now = now('Asia/Manila');

        return $query->where(fn ($dates) => $dates->where('date', $past ? '<' : '>', $now->toDateString())
            ->orWhere(fn ($today) => $today->where('date', $now->toDateString())
                ->where('end_time', $past ? '<=' : '>', $now->format('H:i:s'))));
    }

    public function scopeNotStarted($query)
    {
        $now = now('Asia/Manila');

        return $query->where(fn ($dates) => $dates->where('date', '>', $now->toDateString())
            ->orWhere(fn ($today) => $today->where('date', $now->toDateString())
                ->where('start_time', '>', $now->format('H:i:s'))));
    }

    public function scopeWithHistoryProtection($query)
    {
        return $query->withCount(['appointments as history_count'])->addSelect([
            'lifecycle_history_id' => AppointmentLifecycleEvent::select('id')->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(`before`, '$.appointment.appointment_slot_id')) = appointment_slots.id OR JSON_UNQUOTE(JSON_EXTRACT(`after`, '$.appointment.appointment_slot_id')) = appointment_slots.id"
            )->limit(1),
        ]);
    }

    public function availableSlots(): int
    {
        return $this->max_bookings - $this->appointments()
            ->occupyingCapacity()
            ->count();
    }

    public function hasLifecycleHistory(): bool
    {
        return AppointmentLifecycleEvent::where('before->appointment->appointment_slot_id', $this->id)
            ->orWhere('after->appointment->appointment_slot_id', $this->id)->lockForUpdate()->exists();
    }

    public function isAvailable(): bool
    {
        return ($this->status ?? 'open') === 'open' && $this->availableSlots() > 0;
    }
}
