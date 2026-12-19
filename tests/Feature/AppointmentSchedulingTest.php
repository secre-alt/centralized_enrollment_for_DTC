<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\DocumentRequest;
use App\Models\OfficeClosure;
use App\Models\Setting;
use App\Services\AppointmentScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class AppointmentSchedulingTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Carbon::setTestNow(Carbon::parse('2026-10-19 07:00:00', 'Asia/Manila'));
        Setting::set('appointment_schedule', json_encode([
            'weekdays' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
            'opens_at' => '08:00', 'closes_at' => '10:00', 'break_start' => null, 'break_end' => null,
            'duration' => 60, 'capacity' => 3, 'window' => 7,
        ]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_generation_is_weekday_only_and_idempotent(): void
    {
        $service = app(AppointmentScheduleService::class);
        $this->assertSame(10, $service->generate());
        $this->assertSame(0, $service->generate());
        $this->assertSame(10, AppointmentSlot::where('source', 'automatic')->count());
        $this->assertSame(3, AppointmentSlot::first()->max_bookings);
        $this->assertSame('2026-10-19', AppointmentSlot::orderBy('date')->first()->date);
    }

    public function test_confirmed_office_closure_excludes_generated_slots_but_class_suspensions_are_not_consulted(): void
    {
        OfficeClosure::create(['start_date' => '2026-10-19', 'end_date' => '2026-10-19', 'title' => 'Local holiday', 'type' => 'local_holiday', 'is_confirmed' => true, 'is_active' => true]);
        app(AppointmentScheduleService::class)->generate();
        $this->assertSame(0, AppointmentSlot::whereDate('date', '2026-10-19')->count());
        $this->assertSame(8, AppointmentSlot::where('source', 'automatic')->count());
    }

    public function test_manual_slots_survive_generation_and_booked_slots_cannot_be_deleted(): void
    {
        $slot = AppointmentSlot::create(['date' => '2026-10-19', 'start_time' => '07:00:00', 'end_time' => '07:30:00', 'max_bookings' => 2, 'source' => 'manual', 'status' => 'open']);
        app(AppointmentScheduleService::class)->generate();
        $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id, 'source' => 'manual']);

        $registrar = $this->makeUserWithRole('registrar');
        Appointment::factory()->create(['appointment_slot_id' => $slot->id]);
        $this->actingAs($registrar)->delete(route('registrar.appointments.slots.delete', $slot))->assertSessionHasErrors('slot');
        $this->assertDatabaseHas('appointment_slots', ['id' => $slot->id]);
    }

    public function test_class_suspension_data_does_not_control_appointments_and_break_time_is_not_generated(): void
    {
        Setting::set('class_suspension', '1');
        Setting::set('appointment_schedule', json_encode([
            'weekdays' => ['monday'], 'opens_at' => '08:00', 'closes_at' => '10:00',
            'break_start' => '08:45', 'break_end' => '09:15', 'duration' => 30, 'capacity' => 2, 'window' => 1,
        ]));
        app(AppointmentScheduleService::class)->generate();
        $this->assertSame(['08:00:00', '09:15:00'], AppointmentSlot::orderBy('start_time')->pluck('start_time')->all());
    }

    public function test_booking_endpoint_rejects_slot_inside_confirmed_office_closure(): void
    {
        $student = $this->makeUserWithRole('student');
        $slot = AppointmentSlot::factory()->create(['date' => '2026-10-19', 'start_time' => '08:00:00', 'end_time' => '09:00:00', 'max_bookings' => 5]);
        OfficeClosure::create(['start_date' => '2026-10-19', 'end_date' => '2026-10-19', 'title' => 'Office closure', 'type' => 'office_closure', 'is_confirmed' => true, 'is_active' => true]);

        $document = DocumentRequest::create(['user_id' => $student->id, 'document_type' => 'tor', 'status' => 'ready', 'fee' => 0]);
        $this->actingAs($student)->post(route('portal.advising.store'), [
            'appointment_slot_id' => $slot->id,
            'appointment_service_id' => \App\Models\AppointmentService::where('slug', 'general-registrar-consultation')->sole()->id,
        ])->assertSessionHasErrors('appointment_slot_id');
        $this->assertDatabaseMissing('appointments', ['appointment_slot_id' => $slot->id, 'user_id' => $student->id]);
    }

    public function test_registrar_can_open_schedule_and_slot_management_pages(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $schedulePage = $this->actingAs($registrar)->get(route('registrar.appointments.schedule'))->assertOk()
            ->assertSee('Recurring schedule')->assertSee('Office hours')->assertSee('Review and confirm')
            ->assertSee('data-table-rows-options', false)->assertDontSee('data-fixed-placement="true"', false);
        $this->get(route('registrar.appointments.schedule', ['per_page' => 20]))->assertOk()
            ->assertViewHas('closures', fn ($closures) => $closures->perPage() === 20);
        $page = $this->actingAs($registrar)->get(route('registrar.appointments.slots'))->assertOk()
            ->assertSee('Manage Appointment Slots')->assertSee('No slots yet.')
            ->assertSee('dtc-slot-add-form', false)->assertDontSee('addSlotModal');
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) mkdir($directory, 0755, true);
        file_put_contents($directory.'/registrar-office-schedule.html', $schedulePage->getContent());
        file_put_contents($directory.'/registrar-slots-empty.html', $page->getContent());
    }

    public function test_slot_table_and_inline_validation_preserve_the_existing_actions(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $open = AppointmentSlot::factory()->create(['date' => '2026-10-20', 'start_time' => '08:00', 'end_time' => '09:00', 'max_bookings' => 5, 'status' => 'open']);
        $full = AppointmentSlot::factory()->create(['date' => '2026-10-21', 'start_time' => '08:00', 'end_time' => '09:00', 'max_bookings' => 1, 'status' => 'open']);
        Appointment::factory()->create(['appointment_slot_id' => $full->id, 'status' => 'pending']);
        AppointmentSlot::factory()->create(['date' => '2026-10-22', 'start_time' => '08:00', 'end_time' => '09:00', 'max_bookings' => 5, 'status' => 'closed']);
        $url = route('registrar.appointments.slots');
        $page = $this->get($url)->assertOk()->assertSee('Booked / Max')->assertSee('Full')->assertSee('Closed')
            ->assertSee('slot-status-'.$open->id, false)->assertSee('del-slot-'.$open->id, false)
            ->assertSee('data-dtc-confirm', false)->assertSee('dtc-slot-edit-btn', false);
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) mkdir($directory, 0755, true);
        file_put_contents($directory.'/registrar-slots-populated.html', $page->getContent());

        $this->from($url)->post(route('registrar.appointments.slots.store'), [
            'date' => '', 'start_time' => '09:00', 'end_time' => '08:00', 'max_bookings' => 0,
        ])->assertSessionHasErrors(['date', 'end_time', 'max_bookings']);
        $page = $this->get($url)->assertOk()->assertSee('The slot action could not be completed.')->assertDontSee('addSlotModal');
        file_put_contents($directory.'/registrar-slots-add-errors.html', $page->getContent());
        $this->assertDatabaseCount('appointment_slots', 3);

        $this->from($url)->put(route('registrar.appointments.slots.update', $open), [
            'date' => '2026-10-20', 'start_time' => '09:00', 'end_time' => '08:00', 'max_bookings' => 4,
        ])->assertSessionHasErrors('end_time');
        $page = $this->get($url)->assertOk()->assertDontSee('The slot action could not be completed.');
        file_put_contents($directory.'/registrar-slots-edit-errors.html', $page->getContent());
        $this->assertSame('08:00:00', $open->fresh()->start_time);
    }

    public function test_overlapping_slots_are_rejected_but_adjacent_slots_are_allowed(): void
    {
        $staff = $this->makeUserWithRole('registrar');
        AppointmentSlot::factory()->create(['date' => '2026-10-20', 'start_time' => '08:00:00', 'end_time' => '09:00:00']);
        $this->actingAs($staff)->post(route('registrar.appointments.slots.store'), ['date' => '2026-10-20', 'start_time' => '08:30', 'end_time' => '09:30', 'max_bookings' => 3])->assertSessionHasErrors('start_time');
        $this->actingAs($staff)->post(route('registrar.appointments.slots.store'), ['date' => '2026-10-20', 'start_time' => '09:00', 'end_time' => '10:00', 'max_bookings' => 3])->assertSessionHasNoErrors();
    }

    public function test_closure_preview_rejects_incomplete_times_and_partial_date_ranges(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $url = route('registrar.appointments.closures.impact');
        $this->getJson($url.'?start_date=2026-10-20&end_date=2026-10-20&end_time=10:00')->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->getJson($url.'?start_date=2026-10-20&end_date=2026-10-21&start_time=09:00&end_time=10:00')->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    public function test_closure_requires_current_review_and_preserves_existing_bookings(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $data = ['start_date' => '2026-10-20', 'end_date' => '2026-10-20', 'title' => 'Office closed', 'type' => 'office_closure', 'confirmed' => 1, 'confirm_impact' => 1];
        $url = route('registrar.appointments.closures.store');
        $this->post($url, $data)->assertSessionHasErrors('impact_token');
        $preview = $this->getJson(route('registrar.appointments.closures.impact', $data))->assertOk();
        $token = $preview->json('impact_token');
        $this->assertNotEmpty($token);
        $this->post($url, $data + ['impact_token' => 'invalid'])->assertSessionHasErrors('impact_token');
        $changed = array_merge($data, ['end_date' => '2026-10-21', 'impact_token' => $token]);
        $this->post($url, $changed)->assertSessionHasErrors('impact_token');
        $registrar = auth()->user();
        $this->actingAs($this->makeUserWithRole('registrar'))->post($url, $data + ['impact_token' => $token])->assertSessionHasErrors('impact_token');
        $this->actingAs($registrar);
        $slot = AppointmentSlot::factory()->create(['date' => '2026-10-20', 'start_time' => '08:00:00', 'end_time' => '09:00:00']);
        $appointment = Appointment::factory()->create(['appointment_slot_id' => $slot->id, 'status' => 'pending']);
        $this->post($url, $data + ['impact_token' => $token])->assertSessionHasErrors('confirm_impact');
        $this->assertDatabaseCount('office_closures', 0);
        $token = $this->getJson(route('registrar.appointments.closures.impact', $data))->json('impact_token');
        $this->post($url, $data + ['impact_token' => $token])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('office_closures', ['title' => 'Office closed', 'is_confirmed' => 1]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'pending', 'appointment_slot_id' => $slot->id]);
    }

    public function test_failed_closure_does_not_blank_the_saved_schedule(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'))->withSession(['_old_input' => ['title' => 'Holiday', 'type' => 'weather']])
            ->get(route('registrar.appointments.schedule'))->assertOk()
            ->assertSee('value="08:00"', false)->assertSee('Back to appointments')
            ->assertSee('value="weather" selected', false);
    }
}
