<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentSlot;
use App\Models\OfficeClosure;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRoles;
use Tests\TestCase;

class ConsultationConcurrencyTest extends TestCase
{
    use SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $this->seedRoles();
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', config('app.timezone')));
    }

    private function slot(array $attributes = []): AppointmentSlot
    {
        return AppointmentSlot::factory()->create($attributes + ['date' => today()->toDateString(),
            'start_time' => '14:00:00', 'end_time' => '14:30:00', 'status' => 'open', 'max_bookings' => 1]);
    }

    private function service(): AppointmentService
    {
        return AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
    }

    private function appointment(AppointmentSlot $slot): Appointment
    {
        return Appointment::factory()->create(['user_id' => $this->makeUserWithRole('student')->id,
            'appointment_service_id' => $this->service()->id, 'appointment_slot_id' => $slot->id,
            'visit_type' => 'consultation', 'document_type' => 'consultation', 'status' => 'confirmed']);
    }

    private function bookingJob(AppointmentSlot $slot): array
    {
        return ['action' => 'book', 'user' => $this->makeUserWithRole('student')->id,
            'path' => '/portal/advising', 'route' => 'portal.advising.store',
            'data' => ['appointment_service_id' => $this->service()->id, 'appointment_slot_id' => $slot->id]];
    }

    private function appointmentJob(string $action, Appointment $appointment, array $data = []): array
    {
        $staff = $action === 'check_in';

        return ['action' => $action, 'user' => $staff ? $this->makeUserWithRole('registrar')->id : $appointment->user_id,
            'path' => ($staff ? '/registrar' : '/portal').'/appointments/'.$appointment->id,
            'route' => $staff ? 'registrar.appointments.check-in' : 'portal.appointments.'.($action === 'cancel' ? 'cancel' : 'update'),
            'appointment' => $appointment->id, 'version' => $appointment->lifecycle_version, 'data' => $data];
    }

    public function test_two_consultation_bookings_wait_on_the_same_slot_and_only_one_gets_the_last_seat(): void
    {
        $slot = $this->slot();
        $results = $this->race([$this->bookingJob($slot), $this->bookingJob($slot)], [$slot->id]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result === 'ok')), json_encode($results));
        $this->assertStringContainsString('ValidationException', implode(' ', $results));
        $this->assertSame(1, $slot->appointments()->occupyingCapacity()->count());
        $this->assertDatabaseCount('document_requests', 0);
        $this->assertDatabaseCount('appointment_payments', 0);
    }

    public function test_two_reschedules_competing_for_the_last_seat_preserve_the_losing_reservation(): void
    {
        $first = $this->appointment($this->slot(['date' => today()->addDay()->toDateString()]));
        $second = $this->appointment($this->slot(['date' => today()->addDays(2)->toDateString()]));
        $target = $this->slot(['date' => today()->addDays(3)->toDateString()]);
        $originals = [$first->id => $first->appointment_slot_id, $second->id => $second->appointment_slot_id];
        $results = $this->race([
            $this->appointmentJob('reschedule', $first, ['appointment_slot_id' => $target->id]),
            $this->appointmentJob('reschedule', $second, ['appointment_slot_id' => $target->id]),
        ], array_values($originals) + [2 => $target->id]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result === 'ok')), json_encode($results));
        $this->assertStringContainsString('ValidationException', implode(' ', $results));
        $this->assertSame(1, $target->appointments()->occupyingCapacity()->count());
        $loser = Appointment::whereIn('id', [$first->id, $second->id])->where('appointment_slot_id', '!=', $target->id)->sole();
        $this->assertSame($originals[$loser->id], $loser->appointment_slot_id);
        $this->assertSame(0, $loser->slot->availableSlots());
        $this->assertSame(0, $loser->lifecycle_version);
    }

    public function test_booking_and_rescheduling_share_the_last_consultation_seat(): void
    {
        $appointment = $this->appointment($this->slot());
        $original = $appointment->slot;
        $target = $this->slot(['date' => today()->addDay()->toDateString()]);
        $results = $this->race([$this->bookingJob($target),
            $this->appointmentJob('reschedule', $appointment, ['appointment_slot_id' => $target->id]),
        ], [$appointment->appointment_slot_id, $target->id]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result === 'ok')), json_encode($results));
        $this->assertStringContainsString('ValidationException', implode(' ', $results));
        $this->assertSame(1, $target->appointments()->occupyingCapacity()->count());
        $this->assertSame($appointment->fresh()->appointment_slot_id === $target->id ? 1 : 0, $original->availableSlots());
    }

    public function test_check_in_and_requester_cancellation_cannot_both_commit(): void
    {
        $appointment = $this->appointment($this->slot());
        $results = $this->race([$this->appointmentJob('check_in', $appointment), $this->appointmentJob('cancel', $appointment)], [$appointment->appointment_slot_id]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result === 'ok')), json_encode($results));
        $this->assertStringContainsString('ValidationException', implode(' ', $results));
        $appointment->refresh();
        $this->assertContains($appointment->status, ['checked_in', 'cancelled']);
        $this->assertSame(1, $appointment->lifecycle_version);
        $this->assertSame(1, $appointment->lifecycleEvents()->count());
        $this->assertSame($appointment->status === 'checked_in', $appointment->checked_in_at !== null);
        $this->assertSame($appointment->status === 'cancelled' ? 1 : 0, $appointment->slot->availableSlots());
    }

    public function test_slot_move_and_booking_cannot_change_an_existing_reservation_schedule(): void
    {
        $slot = $this->slot(['max_bookings' => 2]);
        $existing = $this->appointment($slot);
        $move = ['action' => 'slot_update', 'user' => $this->makeUserWithRole('registrar')->id,
            'slot' => $slot->id, 'path' => '/registrar/appointments/slots/'.$slot->id, 'route' => 'registrar.appointments.slots.update',
            'data' => ['date' => today()->addDay()->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 2]];
        $results = $this->race([$move, $this->bookingJob($slot)], [$slot->id]);
        $this->assertStringContainsString('ValidationException', $results[0]);
        $this->assertSame('ok', $results[1]);
        $this->assertSame(today()->toDateString(), $existing->fresh()->slot->date);
        $this->assertSame('14:00:00', $slot->fresh()->start_time);
        $this->assertSame(2, $slot->appointments()->occupyingCapacity()->count());
    }

    public function test_waiting_booking_reads_committed_capacity_reduction(): void
    {
        $slot = $this->slot(['max_bookings' => 2]);
        $this->appointment($slot);
        $results = $this->race([$this->bookingJob($slot)], [$slot->id], function () use ($slot) {
            $slot->update(['max_bookings' => 1]);
        });
        $this->assertStringContainsString('ValidationException', $results[0]);
        $this->assertSame(1, $slot->appointments()->count());
    }

    public function test_waiting_reschedule_reads_service_deactivation_and_keeps_its_original_slot(): void
    {
        $appointment = $this->appointment($this->slot());
        $target = $this->slot(['date' => today()->addDay()->toDateString()]);
        $service = $this->service();
        $results = $this->race([$this->appointmentJob('reschedule', $appointment, ['appointment_slot_id' => $target->id])], [],
            fn () => $service->update(['is_active' => false]), $service);
        $this->assertStringContainsString('ValidationException', $results[0]);
        $this->assertSame(0, $appointment->fresh()->slot->availableSlots());
        $this->assertSame(1, $target->availableSlots());
        $this->assertSame(0, $appointment->fresh()->lifecycle_version);
    }

    public function test_waiting_bookings_and_reschedules_see_committed_closures(): void
    {
        foreach (['book', 'reschedule'] as $offset => $action) {
            $target = $this->slot(['date' => today()->addDays($offset + 1)->toDateString()]);
            $original = $action === 'reschedule' ? $this->appointment($this->slot()) : null;
            $job = $original ? $this->appointmentJob('reschedule', $original, ['appointment_slot_id' => $target->id]) : $this->bookingJob($target);
            $locks = $original ? [$original->appointment_slot_id, $target->id] : [$target->id];
            $results = $this->race([$job], $locks, function () use ($target) {
                OfficeClosure::create(['start_date' => $target->date, 'end_date' => $target->date,
                    'title' => 'Committed closure', 'type' => 'office_closure', 'is_confirmed' => true, 'is_active' => true]);
            });
            $this->assertStringContainsString('ValidationException', $results[0]);
            $this->assertSame(0, $target->appointments()->count());
            if ($original) {
                $this->assertSame(0, $original->fresh()->slot->availableSlots());
                $this->assertSame(0, $original->fresh()->lifecycle_version);
            }
        }
    }

    /** Hold real MySQL locks until every independent worker is observed waiting on a lock. */
    private function race(array $jobs, array $slotIds, ?callable $change = null, ?AppointmentService $service = null): array
    {
        $directory = storage_path('framework/testing/consultation-race-'.bin2hex(random_bytes(6)));
        mkdir($directory, 0777, true);
        $processes = [];
        try {
            DB::beginTransaction();
            AppointmentSlot::whereIn('id', $slotIds)->orderBy('id')->lockForUpdate()->get();
            if ($service) {
                AppointmentService::whereKey($service->id)->lockForUpdate()->firstOrFail();
            }
            foreach ($jobs as $index => $job) {
                $job['now'] = now()->toDateTimeString();
                file_put_contents($directory.'/'.$index.'.job', json_encode($job, JSON_THROW_ON_ERROR));
                $processes[$index] = proc_open([PHP_BINARY, base_path('tests/Support/consultation-workflow-worker.php'),
                    $directory.'/'.$index.'.job', $directory.'/'.$index.'.ready', $directory.'/'.$index.'.result',
                ], [0 => ['pipe', 'r'], 1 => ['file', $directory.'/'.$index.'.out', 'w'], 2 => ['file', $directory.'/'.$index.'.err', 'w']], $pipes, base_path());
                $this->assertIsResource($processes[$index]);
                fclose($pipes[0]);
            }
            $waiting = false;
            $deadline = microtime(true) + 20;
            do {
                $ids = [];
                foreach (array_keys($jobs) as $index) {
                    if (is_file($directory.'/'.$index.'.ready')) {
                        $ids[] = (int) file_get_contents($directory.'/'.$index.'.ready');
                    }
                }
                if (count($ids) === count($jobs)) {
                    $waiting = DB::table('information_schema.innodb_trx')->whereIn('trx_mysql_thread_id', $ids)->where('trx_state', 'LOCK WAIT')->count() === count($jobs);
                }
                if (! $waiting) {
                    usleep(100000);
                }
            } while (! $waiting && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Every consultation worker must wait on the held MySQL lock.');
            if ($change) {
                $change();
            }
            DB::commit();
            $results = [];
            foreach ($processes as $index => $process) {
                $deadline = microtime(true) + 30;
                while (proc_get_status($process)['running'] && microtime(true) < $deadline) {
                    usleep(100000);
                }
                $this->assertFalse(proc_get_status($process)['running'], 'Consultation worker timed out.');
                $this->assertFileExists($directory.'/'.$index.'.result', (string) file_get_contents($directory.'/'.$index.'.err'));
                $results[] = file_get_contents($directory.'/'.$index.'.result');
            }

            return $results;
        } finally {
            while (DB::transactionLevel()) {
                DB::rollBack();
            }
            foreach ($processes as $process) {
                if (is_resource($process)) {
                    if (proc_get_status($process)['running']) {
                        proc_terminate($process);
                    }
                    proc_close($process);
                }
            }
            foreach (glob($directory.'/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
