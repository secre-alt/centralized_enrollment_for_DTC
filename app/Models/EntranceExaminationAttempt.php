<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntranceExaminationAttempt extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['recorded_at' => 'datetime', 'verified_at' => 'datetime', 'released_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function booking()
    {
        return $this->belongsTo(EntranceExaminationBooking::class, 'booking_id');
    }

    public function admissionCase()
    {
        return $this->belongsTo(AdmissionCase::class);
    }
}
