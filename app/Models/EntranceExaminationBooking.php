<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntranceExaminationBooking extends Model
{
    public const CAPACITY_STATUSES = ['pending', 'confirmed', 'checked_in', 'completed'];

    protected $guarded = ['id', 'active_case_id'];

    public function admissionCase()
    {
        return $this->belongsTo(AdmissionCase::class);
    }

    public function session()
    {
        return $this->belongsTo(EntranceExaminationSession::class, 'session_id');
    }

    public function attempt()
    {
        return $this->hasOne(EntranceExaminationAttempt::class, 'booking_id');
    }
}
