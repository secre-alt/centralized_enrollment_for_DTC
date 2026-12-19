<?php

use App\Models\AdmissionCase;
use App\Models\User;
use App\Services\AdmissionDeliveryService;
use App\Services\ApplicantActivationService;
use App\Services\EntranceExaminationBookingService;
use App\Services\EntranceExaminationResultService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || DB::selectOne('SELECT DATABASE() AS name')->name !== 'dtc_testing') {
    throw new RuntimeException('Examination workers require dtc_testing.');
}
[$script, $jobFile, $ready, $result] = $argv;
$job = json_decode(file_get_contents($jobFile), true, 512, JSON_THROW_ON_ERROR);
file_put_contents($ready, (string) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
try {
    $outcome = 'committed';
    if ($job['action'] === 'book') {
        app(EntranceExaminationBookingService::class)->book($job['case'], $job['command']);
    } elseif ($job['action'] === 'release') {
        app(EntranceExaminationResultService::class)->command($job['attempt'], User::findOrFail($job['actor']), 'release', $job['command']);
    } elseif ($job['action'] === 'activate') {
        $outcome = app(ApplicantActivationService::class)->activate(AdmissionCase::findOrFail($job['case']), $job['command']);
    } elseif ($job['action'] === 'approve') {
        app(EntranceExaminationBookingService::class)->transition($job['booking'], User::findOrFail($job['actor']), 'confirm', 1, $job['operation_key']);
    } elseif ($job['action'] === 'recover') {
        app(AdmissionDeliveryService::class)->requestAccess(AdmissionCase::findOrFail($job['case']));
    } elseif ($job['action'] === 'deliver') {
        app(AdmissionDeliveryService::class)->send($job['delivery']);
    } else {
        throw new RuntimeException('Unknown examination test command.');
    }
    file_put_contents($result, json_encode(['outcome' => $outcome]));
} catch (ValidationException $exception) {
    file_put_contents($result, json_encode(['outcome' => 'validation', 'errors' => $exception->errors()]));
} catch (Throwable $exception) {
    file_put_contents($result, json_encode(['outcome' => 'exception', 'class' => get_class($exception), 'message' => $exception->getMessage()]));
    exit(1);
}
