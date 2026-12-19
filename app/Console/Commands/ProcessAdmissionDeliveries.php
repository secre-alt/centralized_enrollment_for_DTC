<?php

namespace App\Console\Commands;

use App\Services\AdmissionDeliveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessAdmissionDeliveries extends Command
{
    protected $signature = 'admissions:deliver';

    protected $description = 'Deliver and retry committed applicant examination and activation messages';

    public function handle(AdmissionDeliveryService $service): int
    {
        DB::table('admission_deliveries')->where(fn ($q) => $q->whereIn('status', ['pending', 'failed'])
            ->orWhere(fn ($expired) => $expired->where('status', 'sending')->where('lease_expires_at', '<', now())))
            ->where(fn ($due) => $due->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')->limit(100)->pluck('id')->each(fn ($id) => $service->send($id));

        return self::SUCCESS;
    }
}
