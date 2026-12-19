<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntranceExaminationSession extends Model
{
    protected $guarded = ['id'];

    public function bookings()
    {
        return $this->hasMany(EntranceExaminationBooking::class, 'session_id');
    }
}
