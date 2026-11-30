<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentLifecycleEvent;
use App\Models\AppointmentPayment;
use App\Models\AppointmentSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class AppointmentSlotManagementTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        $this->travelTo(now('Asia/Manila')->setDate(2026, 11, 29)->setTime(9, 15));
        $this->actingAs($this->makeUserWithRole('registrar'));
    }

    private function slot(array $attributes = []): AppointmentSlot
    {
        return AppointmentSlot::factory()->create($attributes + [
            'date' => '2026-11-29', 'start_time' => '10:00:00', 'end_time' => '10:30:00',
            'status' => 'open', 'max_bookings' => 5,
        ]);
    }

    public function test_filters_and_started_actions_use_manila_boundaries(): void
    {
        $past = $this->slot(['start_time' => '08:00:00', 'end_time' => '09:15:00']);
        $ongoing = $this->slot(['start_time' => '09:15:00', 'end_time' => '09:30:00']);
        $future = $this->slot();
        $url = route('registrar.appointments.slots');
        $response = $this->get($url.'?period=all')->assertOk()->assertSee('In progress')
            ->assertDontSee('slot-status-'.$past->id, false)->assertDontSee('slot-status-'.$ongoing->id, false)
            ->assertSee('slot-status-'.$future->id, false);
        $response->assertSee('class="d-flex flex-wrap u-gap-8" role="group" aria-label="Slot period"', false)
            ->assertSee('aria-current="page"', false);
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) mkdir($directory, 0755, true);
        file_put_contents($directory.'/appointment-slot-buttons.html', $response->getContent());
        $this->get($url.'?period=past')->assertOk()->assertSee('Past')
            ->assertDontSee('slot-status-'.$future->id, false);
        $this->get($url.'?period=all')->assertOk()->assertViewHas('slots', fn ($slots) => $slots->total() === 3);
        foreach ([$past, $ongoing] as $slot) {
            foreach (['closed', 'open'] as $status) {
                $this->put(route('registrar.appointments.slots.status', $slot), compact('status'))->assertSessionHasErrors('slot');
            }
            $this->put(route('registrar.appointments.slots.update', $slot), [
                'date' => '2026-12-01', 'start_time' => '10:00', 'end_time' => '10:30', 'max_bookings' => 5,
            ])->assertSessionHasErrors('slot');
            $this->assertSame('2026-11-29', $slot->fresh()->date);
            $this->assertSame('open', $slot->fresh()->status);
        }
    }

    public function test_cleanup_preserves_cancelled_paid_and_rescheduled_history_and_is_repeatable(): void
    {
        $unused = $this->slot(['date' => '2026-11-28']);
        $protected = $this->slot(['date' => '2026-11-28']);
        $movedFrom = $this->slot(['date' => '2026-11-28']);
        $future = $this->slot();
        $appointment = Appointment::factory()->create(['appointment_slot_id' => $protected->id, 'status' => 'cancelled']);
        $payment = AppointmentPayment::create(['appointment_id' => $appointment->id, 'payment_method' => 'walk_in',
            'amount' => 50, 'status' => 'verified', 'receipt_no' => 'SLOT-KEEP']);
        AppointmentLifecycleEvent::create([
            'appointment_id' => $appointment->id, 'actor_id' => auth()->id(), 'operation_key' => (string) Str::uuid(),
            'request_fingerprint' => str_repeat('a', 64), 'action' => 'appointment.rescheduled', 'resulting_version' => 1,
            'document_item_ids' => [], 'before' => ['appointment' => ['appointment_slot_id' => $movedFrom->id]],
            'after' => ['appointment' => ['appointment_slot_id' => $protected->id]], 'outcome' => [], 'created_at' => now(),
        ]);
        $beforePayment = $payment->fresh()->only(['id', 'appointment_id', 'payment_method', 'amount', 'status', 'receipt_no']);
        $data = ['period' => 'past', 'from' => '2026-11-28', 'to' => '2026-11-29', 'preview_cleanup' => 1];
        $preview = $this->get(route('registrar.appointments.slots', $data))->assertOk()
            ->assertViewHas('cleanup', fn ($review) => $review['eligible'] === 1 && $review['protected'] === 2);
        $payload = ['review_token' => $preview->viewData('cleanup')['token'], 'confirmed' => 1];
        $url = route('registrar.appointments.slots.cleanup');
        $this->delete($url, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('appointment_slots', ['id' => $unused->id]);
        foreach ([$protected, $movedFrom, $future] as $slot) {
            $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id]);
        }
        $this->assertEquals($beforePayment, $payment->fresh()->only(array_keys($beforePayment)));
        $this->delete($url, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.slots.cleaned']);
    }

    public function test_cleanup_rechecks_reviewed_slots_and_requires_confirmation_and_staff_role(): void
    {
        $slot = $this->slot(['date' => '2026-11-28']);
        $preview = $this->get(route('registrar.appointments.slots', [
            'period' => 'past', 'from' => '2026-11-28', 'to' => '2026-11-28', 'preview_cleanup' => 1,
        ]))->assertOk();
        $token = $preview->viewData('cleanup')['token'];
        $url = route('registrar.appointments.slots.cleanup');
        $this->delete($url, ['review_token' => $token])->assertSessionHasErrors('confirmed');
        $this->delete($url, ['review_token' => 'forged', 'confirmed' => 1])->assertSessionHasErrors('review_token');
        Appointment::factory()->create(['appointment_slot_id' => $slot->id, 'status' => 'no_show']);
        $unreviewed = $this->slot(['date' => '2026-11-28']);
        $this->delete($url, ['review_token' => $token, 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id]);
        $this->assertDatabaseHas('appointment_slots', ['id' => $unreviewed->id]);
        $otherStaff = $this->makeUserWithRole('admin');
        $this->actingAs($otherStaff)->delete($url, ['review_token' => $token, 'confirmed' => 1])->assertSessionHasErrors('review_token');
        $this->actingAs($this->makeUserWithRole('student'))->delete($url, ['review_token' => $token, 'confirmed' => 1])->assertForbidden();
    }
}
