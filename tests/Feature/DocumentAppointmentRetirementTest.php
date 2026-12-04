<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class DocumentAppointmentRetirementTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_old_document_appointment_entry_points_no_longer_expose_the_workflow(): void
    {
        $this->seedRoles();
        foreach (['student', 'alumni'] as $role) {
            $owner = $this->makeUserWithRole($role);
            $appointment = Appointment::factory()->create(['user_id' => $owner->id]);
            $payment = AppointmentPayment::factory()->verified()->create(['appointment_id' => $appointment->id]);
            $this->actingAs($owner);
            $this->get(route('portal.appointments.index'))->assertRedirect(route('portal.documents.index'));
            $this->get(route('portal.appointments.create'))->assertRedirect(route('portal.documents.create'));
            $this->get(route('portal.claiming-appointments.index'))->assertRedirect(route('portal.documents.index'));
            $this->post(route('portal.appointments.store'), [])->assertStatus(410);
            $this->post(route('portal.claiming-appointments.store'), [])->assertStatus(410);
            $this->get(route('portal.appointments.pdf', $appointment))->assertStatus(410);
            $this->assertSame('verified', $payment->fresh()->status);
            $this->assertDatabaseHas('appointments', ['id' => $appointment->id]);
        }
    }

    public function test_registrar_has_only_consultations_and_document_handover_uses_documents(): void
    {
        $this->seedRoles();
        $legacy = Appointment::factory()->create(['purpose' => 'Removed legacy appointment purpose']);
        $this->actingAs($this->makeUserWithRole('registrar'));
        $this->get(route('registrar.appointments.index', ['status' => 'all']))->assertOk()
            ->assertDontSee($legacy->purpose)->assertDontSee('Historical document visits')
            ->assertDontSee('Past claiming visits');
        $this->get(route('registrar.appointments.index', ['kind' => 'historical']))
            ->assertRedirect(route('registrar.documents.index'));
        $this->get(route('registrar.claiming-appointments.index'))
            ->assertRedirect(route('registrar.documents.index'));
        $this->post(route('registrar.claiming-appointments.release', $legacy), [])
            ->assertStatus(410);
        $this->assertSame('pending', $legacy->fresh()->status);
    }
}
