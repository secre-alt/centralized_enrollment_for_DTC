<?php

use App\Http\Controllers\Student\AppointmentController;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || DB::selectOne('SELECT DATABASE() AS name')->name !== 'dtc_testing') {
    throw new RuntimeException('Consultation workers require dtc_testing.');
}

[$script, $jobFile, $ready, $result] = $argv;
$job = json_decode(file_get_contents($jobFile), true, 512, JSON_THROW_ON_ERROR);
Carbon\Carbon::setTestNow(Carbon\Carbon::parse($job['now'], config('app.timezone')));
$user = User::findOrFail($job['user']);
Auth::login($user);
$data = $job['data'] ?? [];
$data += ['operation_key' => (string) Str::uuid(), 'lifecycle_version' => $job['version'] ?? 0];
$request = Request::create($job['path'], 'POST', $data);
$route = (new Route('POST', $job['path'], []))->name($job['route']);
$request->setRouteResolver(fn () => $route);
$request->setUserResolver(fn () => $user);
$request->setLaravelSession($app['session']->driver());
$app->instance('request', $request);

try {
    // Start an older repeatable-read snapshot before waiting, as a real multi-query request may do.
    DB::beginTransaction();
    AppointmentSlot::count();
    $appointment = isset($job['appointment']) ? Appointment::findOrFail($job['appointment']) : null;
    file_put_contents($ready, (string) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
    $portal = app(AppointmentController::class);
    $staff = app(App\Http\Controllers\Registrar\AppointmentController::class);
    match ($job['action']) {
        'book' => $portal->bookAdvising($request),
        'reschedule' => $portal->update($request, $appointment),
        'cancel' => $portal->cancel($appointment),
        'check_in' => $staff->checkIn($request, $appointment),
        'slot_update' => $staff->updateSlot($request, AppointmentSlot::findOrFail($job['slot'])),
        default => throw new RuntimeException('Unknown consultation test action.'),
    };
    $outcome = $request->session()->has('errors') || $request->session()->has('error') ? 'blocked' : 'ok';
    DB::commit();
    file_put_contents($result, $outcome);
} catch (Throwable $exception) {
    while (DB::transactionLevel()) {
        DB::rollBack();
    }
    file_put_contents($result, json_encode(['exception' => get_class($exception), 'message' => $exception->getMessage()]));
}
