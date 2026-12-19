<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\AppointmentService;
use App\Models\AppointmentSlot;
use App\Models\OfficeClosure;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\SeedsRoles;
use Tests\TestCase;

class ConsultationIntegrityTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', config('app.timezone')));
        Mail::fake();
    }

    private function slot(array $attributes = []): AppointmentSlot
    {
        return AppointmentSlot::factory()->create($attributes + [
            'date' => today()->toDateString(), 'start_time' => '14:00:00', 'end_time' => '14:30:00',
            'max_bookings' => 1, 'status' => 'open',
        ]);
    }

    private function appointment(array $attributes = []): Appointment
    {
        return Appointment::factory()->create($attributes + [
            'user_id' => $attributes['user_id'] ?? $this->makeUserWithRole('student')->id,
            'appointment_service_id' => AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail()->id,
            'appointment_slot_id' => $attributes['appointment_slot_id'] ?? $this->slot()->id, 'visit_type' => 'consultation',
            'document_type' => 'consultation', 'status' => 'confirmed',
        ]);
    }

    public function test_pickers_hide_owned_active_bookings_but_keep_the_current_slot(): void
    {
        foreach (['pending', 'confirmed', 'checked_in', 'completed'] as $status) {
            $booked = $this->appointment(['status' => $status, 'appointment_slot_id' => $this->slot(['max_bookings' => 3])->id]);
            $current = $this->appointment(['user_id' => $booked->user_id]);
            $free = $this->slot();
            $this->actingAs($booked->user)->get(route('portal.advising.index'))
                ->assertOk()->assertViewHas('slots', fn ($slots) => !$slots->contains('id', $booked->appointment_slot_id)
                    && !$slots->contains('id', $current->appointment_slot_id) && $slots->contains('id', $free->id));
            $this->get(route('portal.appointments.edit', $current))
                ->assertOk()->assertViewHas('slots', fn ($slots) => !$slots->contains('id', $booked->appointment_slot_id)
                    && $slots->contains('id', $current->appointment_slot_id) && $slots->contains('id', $free->id));
            $booked->update(['status' => 'cancelled']);
            $this->get(route('portal.advising.index'))->assertOk()
                ->assertViewHas('slots', fn ($slots) => $slots->contains('id', $booked->appointment_slot_id));
        }
    }

    public function test_checked_in_and_completed_visits_keep_capacity_and_block_bookings(): void
    {
        foreach (['checked_in', 'completed'] as $status) {
            $appointment = $this->appointment(['status' => $status]);
            $slot = $appointment->slot;
            $this->assertSame(0, $slot->availableSlots());
            $this->assertFalse($slot->isAvailable());
            $this->actingAs($this->makeUserWithRole('student'))->post(route('portal.advising.store'), [
                'appointment_service_id' => $appointment->appointment_service_id,
                'appointment_slot_id' => $slot->id,
            ])->assertSessionHasErrors('appointment_slot_id');
            $this->assertSame(1, $slot->appointments()->count());
            $this->actingAs($this->makeUserWithRole('registrar'))->get(route('registrar.appointments.slots'))->assertOk();
        }
    }

    public function test_duplicate_checked_in_or_completed_bookings_are_rejected_even_with_spare_seats(): void
    {
        foreach (['checked_in', 'completed'] as $status) {
            $appointment = $this->appointment(['status' => $status, 'appointment_slot_id' => $this->slot(['max_bookings' => 3])->id]);
            $this->actingAs($appointment->user)->post(route('portal.advising.store'), [
                'appointment_service_id' => $appointment->appointment_service_id,
                'appointment_slot_id' => $appointment->appointment_slot_id,
            ])->assertSessionHasErrors('appointment_slot_id');
            $this->assertSame(1, $appointment->slot->appointments()->count());
        }
    }

    public function test_capacity_reduction_and_confirmation_include_consumed_seats(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        foreach (['checked_in', 'completed'] as $offset => $status) {
            $slot = $this->slot(['max_bookings' => 2, 'date' => today()->addDays($offset + 1)->toDateString()]);
            $this->appointment(['status' => $status, 'appointment_slot_id' => $slot->id]);
            $this->appointment(['status' => $status, 'appointment_slot_id' => $slot->id]);
            $this->actingAs($registrar)->put(route('registrar.appointments.slots.update', $slot), [
                'date' => $slot->date, 'start_time' => '14:00', 'end_time' => '14:30', 'max_bookings' => 1,
            ])->assertSessionHasErrors('max_bookings');
            $this->assertSame(2, $slot->fresh()->max_bookings);
            $pending = $this->appointment(['status' => 'pending', 'appointment_slot_id' => $slot->id]);
            $this->post(route('registrar.appointments.confirm', $pending))->assertSessionHas('error');
            $this->assertSame('pending', $pending->fresh()->status);
        }
    }

    public function test_all_appointment_history_prevents_slot_movement_and_deletion(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        foreach (['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'rejected', 'no_show'] as $status) {
            $appointment = $this->appointment(['status' => $status]);
            $slot = $appointment->slot;
            $before = $slot->getAttributes();
            $this->actingAs($registrar)->put(route('registrar.appointments.slots.update', $slot), [
                'date' => today()->addDay()->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 1,
            ])->assertSessionHasErrors('date');
            $this->delete(route('registrar.appointments.slots.delete', $slot))->assertSessionHasErrors('slot');
            $this->assertEquals($before, $slot->fresh()->getAttributes());
            $this->assertSame($status, $appointment->fresh()->status);
        }
    }

    public function test_legacy_slot_protection_preserves_verified_payment_records(): void
    {
        $appointment = $this->appointment(['appointment_service_id' => null, 'visit_type' => 'submission', 'status' => 'completed']);
        $payment = AppointmentPayment::create(['appointment_id' => $appointment->id, 'payment_method' => 'walk_in',
            'amount' => 50, 'status' => 'verified', 'receipt_no' => 'KEEP-HISTORY']);
        $before = $payment->fresh()->getAttributes();
        $this->actingAs($this->makeUserWithRole('admin'))->put(route('registrar.appointments.slots.update', $appointment->slot), [
            'date' => today()->addDay()->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 1,
        ])->assertSessionHasErrors('date');
        $this->delete(route('registrar.appointments.slots.delete', $appointment->slot))->assertSessionHasErrors('slot');
        $this->assertEquals($before, $payment->fresh()->getAttributes());
        $this->post(route('registrar.appointments.slots.store'), [
            'date' => today()->addDay()->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 1,
        ])->assertSessionHasNoErrors();
    }

    public function test_rescheduling_preserves_the_empty_original_slots_recorded_schedule(): void
    {
        $appointment = $this->appointment();
        $original = $appointment->slot;
        $target = $this->slot(['date' => today()->addDay()->toDateString()]);
        $this->actingAs($appointment->user)->put(route('portal.appointments.update', $appointment), [
            'appointment_slot_id' => $target->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, $original->appointments()->count());
        $this->actingAs($this->makeUserWithRole('registrar'))->put(route('registrar.appointments.slots.update', $original), [
            'date' => today()->addDays(2)->toDateString(), 'start_time' => '15:00', 'end_time' => '15:30', 'max_bookings' => 1,
        ])->assertSessionHasErrors('date');
        $this->delete(route('registrar.appointments.slots.delete', $original))->assertSessionHasErrors('slot');
        $this->assertSame(today()->toDateString(), $original->fresh()->date);
        $this->assertSame(1, $original->fresh()->availableSlots());
        $this->assertSame($target->id, $appointment->fresh()->appointment_slot_id);
    }

    public function test_disabled_or_ineligible_services_cannot_be_rescheduled_even_in_the_same_slot(): void
    {
        foreach (['disabled', 'ineligible'] as $case) {
            $appointment = $this->appointment();
            $service = $appointment->service;
            $service->update($case === 'disabled' ? ['is_active' => false] : ['is_active' => true, 'eligible_roles' => ['alumni']]);
            $before = $appointment->fresh()->getAttributes();
            foreach ([$appointment->appointment_slot_id, $this->slot(['date' => today()->addDay()->toDateString()])->id] as $target) {
                $this->actingAs($appointment->user)->put(route('portal.appointments.update', $appointment), [
                    'appointment_slot_id' => $target, 'purpose' => 'Changed',
                ])->assertSessionHasErrors('appointment_service_id');
                $this->assertEquals($before, $appointment->fresh()->getAttributes());
                $this->assertSame(0, $appointment->slot->availableSlots());
                $this->assertSame(0, $appointment->lifecycleEvents()->count());
            }
            $appointment->update(['status' => 'pending']);
            $this->assertFalse($appointment->fresh()->canBeConfirmed());
            $this->actingAs($this->makeUserWithRole('registrar'))->post(route('registrar.appointments.confirm', $appointment))
                ->assertSessionHasErrors('appointment_service_id');
            $this->assertSame('pending', $appointment->fresh()->status);
            $service->update(['is_active' => true, 'eligible_roles' => ['student', 'alumni']]);
        }
    }

    public function test_failed_target_checks_preserve_the_original_reservation(): void
    {
        $appointment = $this->appointment();
        $before = $appointment->fresh()->getAttributes();
        foreach (['closed', 'closure', 'full', 'duplicate', 'past'] as $case) {
            $slot = $this->slot(['date' => today()->addDays(2)->toDateString(), 'max_bookings' => 3]);
            if ($case === 'closed') {
                $slot->update(['status' => 'closed']);
            }
            if ($case === 'closure') {
                OfficeClosure::create(['start_date' => $slot->date, 'end_date' => $slot->date,
                    'title' => 'Closed', 'type' => 'office_closure', 'is_confirmed' => true, 'is_active' => true]);
            }
            if ($case === 'past') {
                $slot->update(['date' => today()->subDay()->toDateString()]);
            }
            if (in_array($case, ['full', 'duplicate'], true)) {
                $slot->update(['max_bookings' => $case === 'full' ? 1 : 3]);
                $this->appointment(['appointment_slot_id' => $slot->id, 'status' => 'checked_in',
                    'user_id' => $case === 'duplicate' ? $appointment->user_id : $this->makeUserWithRole('student')->id]);
            }
            $this->actingAs($appointment->user)->put(route('portal.appointments.update', $appointment), [
                'appointment_slot_id' => $slot->id,
            ])->assertSessionHasErrors('appointment_slot_id');
            $this->assertEquals($before, $appointment->fresh()->getAttributes());
            $this->assertSame(0, $appointment->slot->availableSlots());
            OfficeClosure::query()->update(['is_active' => false]);
        }
    }

    public function test_rescheduling_enforces_ownership_status_and_current_approval_requirements(): void
    {
        $appointment = $this->appointment();
        $target = $this->slot(['date' => today()->addDay()->toDateString()]);
        $this->actingAs($this->makeUserWithRole('student'))->put(route('portal.appointments.update', $appointment), [
            'appointment_slot_id' => $target->id,
        ])->assertForbidden();
        foreach (['checked_in', 'completed', 'no_show', 'rejected', 'cancelled'] as $status) {
            $appointment->update(['status' => $status]);
            $this->actingAs($appointment->user)->put(route('portal.appointments.update', $appointment), [
                'appointment_slot_id' => $target->id,
            ])->assertSessionHasErrors('appointment');
        }
        $appointment->update(['status' => 'confirmed', 'confirmed_at' => now()]);
        $this->put(route('portal.appointments.update', $appointment), ['appointment_slot_id' => $target->id])->assertSessionHasNoErrors();
        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertNull($appointment->fresh()->confirmed_at);
        $appointment->service->update(['requires_approval' => false]);
        $this->put(route('portal.appointments.update', $appointment->fresh()), [
            'appointment_slot_id' => $this->slot(['date' => today()->addDays(2)->toDateString()])->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertSame(1, $target->fresh()->availableSlots());
    }

    public function test_closure_destinations_are_accessible_to_all_eligible_roles_and_preserve_legacy_history(): void
    {
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $service->update(['eligible_roles' => ['student', 'alumni', 'new_applicant']]);
        $appointments = [];
        foreach (['student', 'alumni', 'new_applicant'] as $role) {
            $appointments[] = $this->appointment(['user_id' => $this->makeUserWithRole($role)->id]);
            $appointments[] = $this->appointment(['user_id' => $this->makeUserWithRole($role)->id, 'appointment_service_id' => null, 'visit_type' => 'submission']);
        }
        $dates = ['start_date' => today()->toDateString(), 'end_date' => today()->toDateString()];
        $this->actingAs($this->makeUserWithRole('registrar'));
        $token = $this->getJson(route('registrar.appointments.closures.impact', $dates))->assertOk()->json('impact_token');
        $this->post(route('registrar.appointments.closures.store'), $dates + [
            'title' => 'Closure', 'type' => 'office_closure', 'confirmed' => 1, 'confirm_impact' => 1, 'impact_token' => $token,
        ])->assertSessionHasNoErrors();
        foreach ($appointments as $appointment) {
            $notice = UserNotification::where('user_id', $appointment->user_id)->where('title', 'Appointment Schedule Notice')->sole();
            $expected = $appointment->appointment_service_id ? route('portal.advising.index', ['section' => 'appointments'])
                : route($appointment->user->hasRole('new_applicant') ? 'portal.dashboard' : 'portal.appointments.index');
            $this->assertSame($expected, $notice->link);
            $response = $this->actingAs($appointment->user)->get($notice->link);
            if (! $appointment->appointment_service_id && ! $appointment->user->hasRole('new_applicant')) {
                $response->assertRedirect(route('portal.documents.index'));
                $this->get(route('portal.documents.index'))->assertOk();
            } else {
                $response->assertOk();
            }
            if ($appointment->appointment_service_id) {
                $response->assertSee($appointment->reference_number);
            }
            $this->assertSame('confirmed', $appointment->fresh()->status);
        }
    }

    public function test_requester_cancellation_is_blocked_at_and_after_the_end_and_for_attendance_states(): void
    {
        foreach (['14:30:00', '14:30:01'] as $time) {
            $appointment = $this->appointment();
            $this->travelTo(Carbon::parse('2026-12-01 '.$time, config('app.timezone')));
            $this->actingAs($appointment->user)->post(route('portal.appointments.cancel', $appointment))->assertSessionHasErrors('error');
            $this->assertSame('confirmed', $appointment->fresh()->status);
            $this->assertSame(0, $appointment->lifecycleEvents()->count());
            $this->get(route('portal.advising.index', ['section' => 'appointments']))
                ->assertSee('This appointment has reached its scheduled end')
                ->assertDontSee('id="advising-cancel-'.$appointment->id.'"', false);
        }
        foreach (['checked_in', 'completed', 'no_show'] as $status) {
            $appointment = $this->appointment(['status' => $status]);
            $this->actingAs($appointment->user)->post(route('portal.appointments.cancel', $appointment))->assertSessionHasErrors('error');
            $this->assertSame($status, $appointment->fresh()->status);
        }
    }

    public function test_staff_can_cancel_overdue_pending_visits_but_staff_portal_roles_cannot_bypass_the_cutoff(): void
    {
        $appointment = $this->appointment();
        $owner = $appointment->user;
        $owner->assignRole('registrar');
        $this->travelTo(Carbon::parse('2026-12-01 14:30:00', config('app.timezone')));
        $this->actingAs($owner)->post(route('portal.appointments.cancel', $appointment))->assertSessionHasErrors('error');
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->post(route('registrar.appointments.cancel', $appointment), ['remarks' => 'Administrative correction.'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('Administrative correction.', $appointment->fresh()->cancellation_reason);
        $this->assertSame(1, $appointment->lifecycleEvents()->count());
    }
}
