<?php

namespace Tests\Feature;

use App\Http\Controllers\Registrar\AppointmentController;
use App\Http\Middleware\AppointmentLifecycleCommand;
use App\Models\Appointment;
use App\Models\AppointmentLifecycleEvent;
use App\Models\User;
use App\Services\AppointmentLifecycle;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// These request-boundary checks use in-memory models and a mocked lifecycle; no database fixtures.
class AppointmentFlowRecoveryTest extends TestCase
{
    public function test_consultation_replays_return_to_my_appointments(): void
    {
        foreach (['advising.booked', 'appointment.updated', 'appointment.cancelled'] as $action) {
            $user = new User;
            $user->id = 1;
            $request = Request::create('/portal/advising', 'POST', [
                'operation_key' => (string) Str::uuid(), 'lifecycle_version' => 1,
            ]);
            $request->setUserResolver(fn () => $user);
            $route = (new Route('POST', 'portal/advising', fn () => null))->name('portal.advising.store');
            $route->bind($request);
            if ($action !== 'advising.booked') {
                $route->setParameter('appointment', new Appointment(['user_id' => 1, 'appointment_service_id' => 1]));
            }
            $request->setRouteResolver(fn () => $route);
            $this->mock(AppointmentLifecycle::class, function ($mock) use ($request, $action) {
                $mock->shouldReceive('fingerprint')->once()->with($request, $action)->andReturn('test-fingerprint');
                $mock->shouldReceive('replay')->once()->with($request, $action, 'test-fingerprint')
                    ->andReturn(new AppointmentLifecycleEvent);
            });
            $response = (new AppointmentLifecycleCommand)->handle($request, function () {
                $this->fail('A replay must not execute the operation again.');
            }, $action);
            $this->assertSame(route('portal.advising.index', ['section' => 'appointments']), $response->getTargetUrl());
        }
    }

    public function test_missing_staff_note_is_a_validation_error_before_mutation(): void
    {
        $this->mock(AppointmentLifecycle::class)->shouldNotReceive('run');
        try {
            (new AppointmentController)->saveStaffRemarks(Request::create('/', 'POST'), new Appointment);
            $this->fail('Missing note field must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('staff_remarks', $exception->errors());
        }
    }

    public function test_explicitly_empty_staff_note_still_reaches_the_lifecycle(): void
    {
        $request = Request::create('/', 'POST', ['staff_remarks' => null]);
        $appointment = new Appointment;
        $this->mock(AppointmentLifecycle::class)->shouldReceive('run')->once()
            ->withArgs(fn ($submitted, $action, $target, $slots, $documents, $operation, $payload) =>
                $submitted === $request && $action === 'appointment.remarks_updated'
                && array_key_exists('staff_remarks', $payload) && $payload['staff_remarks'] === null)
            ->andReturn($appointment);
        $response = (new AppointmentController)->saveStaffRemarks($request, $appointment);
        $this->assertSame(302, $response->getStatusCode());
    }
}
