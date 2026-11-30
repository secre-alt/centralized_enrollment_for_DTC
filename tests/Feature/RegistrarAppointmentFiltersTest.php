<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRoles;
use Tests\TestCase;

class RegistrarAppointmentFiltersTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        $this->travelTo(\Carbon\Carbon::parse('2026-12-02 09:30:00', 'Asia/Manila'));
        $this->actingAs($this->makeUserWithRole('registrar'));
    }

    private function appointment(string $date, array $attributes = [], string $start = '09:00:00', string $end = '10:00:00'): Appointment
    {
        $slot = AppointmentSlot::factory()->create(['date' => $date, 'start_time' => $start, 'end_time' => $end]);

        return Appointment::factory()->create($attributes + [
            'appointment_slot_id' => $slot->id,
            'appointment_service_id' => AppointmentService::where('slug', 'general-registrar-consultation')->value('id'),
            'purpose' => 'Review enrollment',
        ]);
    }

    public function test_combined_filters_scope_queue_counts_and_summary_before_status(): void
    {
        $service = AppointmentService::where('slug', 'general-registrar-consultation')->firstOrFail();
        $service->update(['is_active' => false]);
        $pending = $this->appointment('2026-12-03');
        $this->appointment('2026-12-03', ['status' => 'completed']);
        $this->appointment('2026-12-03', ['status' => 'cancelled']);
        $this->appointment('2026-12-04');
        $this->appointment('2026-12-03', ['purpose' => 'Different topic']);
        $this->appointment('2026-12-03', ['appointment_service_id' => null]);
        $this->appointment('2026-12-03', ['appointment_service_id' => AppointmentService::where('slug', '!=', $service->slug)->value('id')]);

        $filters = ['from' => '2026-12-03', 'to' => '2026-12-03', 'service_id' => $service->id,
            'search' => 'Review enrollment', 'schedule' => 'upcoming', 'sort' => 'latest', 'per_page' => 5];
        $response = $this->get(route('registrar.appointments.index', $filters))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === [$pending->id])
            ->assertViewHas('counts', fn ($counts) => $counts['all'] === 3 && (int) $counts['completed'] === 1 && (int) $counts['pending'] === 1)
            ->assertViewHas('report', fn ($rows) => $rows->sum('total') === 3)
            ->assertSee('(inactive)')->assertSee('Active appointment filters');
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $tab = (new \DOMXPath($document))->query('//a[contains(@class, "rg-appointment-tab")][contains(., "Confirmed")]')->item(0);
        parse_str(parse_url($tab->getAttribute('href'), PHP_URL_QUERY), $query);
        $this->assertEquals($filters + ['status' => 'confirmed', 'kind' => 'consultation'], $query);
    }

    public function test_search_finds_reference_and_service_without_crossing_workspace(): void
    {
        $appointment = $this->appointment('2026-12-03');
        $this->appointment('2026-12-03', ['appointment_service_id' => null, 'purpose' => $appointment->reference_number]);
        foreach ([$appointment->reference_number, $appointment->service->name, $appointment->user->email] as $search) {
            $this->get(route('registrar.appointments.index', ['search' => $search, 'status' => 'all']))->assertOk()
                ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === [$appointment->id])
                ->assertViewHas('counts', fn ($counts) => $counts['all'] === 1);
        }
        $this->get(route('registrar.appointments.index', ['search' => '<script>alert(1)</script>']))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_schedule_uses_slot_end_and_sorts_by_date_time_or_request_creation(): void
    {
        $later = $this->appointment('2026-12-03', ['created_at' => now()->subDays(2)]);
        $ended = $this->appointment('2026-12-02', ['created_at' => now()->subDay()], '09:00:00', '09:30:00');
        $ongoing = $this->appointment('2026-12-02', [], '09:30:00', '10:00:00');
        foreach (['soonest' => [$ended->id, $ongoing->id, $later->id],
            'latest' => [$later->id, $ongoing->id, $ended->id],
            'newest' => [$ongoing->id, $ended->id, $later->id]] as $sort => $ids) {
            $this->get(route('registrar.appointments.index', ['status' => 'all', 'sort' => $sort]))->assertOk()
                ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === $ids);
        }
        $this->get(route('registrar.appointments.index', ['schedule' => 'upcoming']))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === [$ongoing->id, $later->id]);
        $this->get(route('registrar.appointments.index', ['schedule' => 'past']))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === [$ended->id]);
        $this->get(route('registrar.appointments.index', ['to' => '2026-12-02']))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->total() === 2);
    }

    public function test_pagination_keeps_filters_and_historical_workspace_stays_separate(): void
    {
        for ($i = 0; $i < 6; $i++) $this->appointment('2026-12-03');
        $legacy = $this->appointment('2026-12-03', ['appointment_service_id' => null]);
        $filters = ['from' => '2026-12-03', 'to' => '2026-12-03', 'schedule' => 'upcoming', 'sort' => 'newest', 'search' => 'Review', 'per_page' => 5];
        $this->get(route('registrar.appointments.index', $filters))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->total() === 6 && $rows->count() === 5 && str_contains($rows->nextPageUrl(), 'schedule=upcoming'));
        $this->get(route('registrar.appointments.index', $filters + ['kind' => 'historical']))->assertOk()
            ->assertViewHas('appointments', fn ($rows) => $rows->pluck('id')->all() === [$legacy->id])
            ->assertDontSee('id="appointment-service"', false);
    }

    public function test_invalid_filters_are_rejected_and_portal_roles_have_no_staff_access(): void
    {
        foreach ([['from' => 'bad'], ['from' => '2026-12-03', 'to' => '2026-12-02'],
            ['schedule' => 'invalid'], ['sort' => 'status; drop table appointments'], ['service_id' => 999999], ['search' => ['bad']]] as $filters) {
            $this->get(route('registrar.appointments.index', $filters))->assertSessionHasErrors();
        }
        foreach (['student', 'alumni', 'cashier'] as $role) {
            $this->actingAs($this->makeUserWithRole($role))->get(route('registrar.appointments.index'))->assertForbidden();
        }
    }

    public function test_filter_cleanup_groups_dates_and_keeps_sorting_outside_advanced_filters(): void
    {
        $response = $this->get(route('registrar.appointments.index', [
            'from' => '2026-12-03', 'to' => '2026-12-04', 'schedule' => 'past', 'sort' => 'latest',
        ]))->assertOk()->assertSee('Past appointments cannot fall in a future date range.')
            ->assertDontSee('Apply rows');
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(0, $xpath->query('//details[contains(@class, "rg-appointment-report")][@open]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="appointmentFilters"]//select[@name="sort"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="sort"][@form="appointment-search-form"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="appointmentFilters"]//select[@name="per_page"]')->length);
        $this->assertSame(0, $xpath->query('//div[contains(@class, "card-footer")]//select[@name="per_page"]')->length);
        $this->assertSame(1, $xpath->query('//a[normalize-space(.)="Clear filters"]')->length);
        $dateChip = $xpath->query('//a[contains(@aria-label, "Remove Dec 3, 2026")]')->item(0);
        parse_str(parse_url($dateChip->getAttribute('href'), PHP_URL_QUERY), $query);
        $this->assertArrayNotHasKey('from', $query);
        $this->assertArrayNotHasKey('to', $query);
        $this->assertSame('latest', $query['sort']);
        $this->assertSame('2', trim($xpath->query('//span[contains(@class, "dtc-fl-count")]')->item(0)->textContent));
        parse_str(parse_url($xpath->query('//a[normalize-space(.)="Clear filters"]')->item(0)->getAttribute('href'), PHP_URL_QUERY), $clearQuery);
        $this->assertSame('latest', $clearQuery['sort']);

        foreach ([['search' => 'Registrar'], ['sort' => 'latest'], ['search' => 'Registrar', 'sort' => 'newest']] as $filters) {
            $response = $this->get(route('registrar.appointments.index', $filters))->assertOk();
            @$document->loadHTML($response->getContent());
            $xpath = new \DOMXPath($document);
            $this->assertSame(0, $xpath->query('//*[@id="appointmentFilters"][contains(@class, "show")]')->length);
            $this->assertSame(0, $xpath->query('//span[contains(@class, "dtc-fl-count")]')->length);
        }
        $this->get(route('registrar.appointments.index', ['to' => '2026-12-01', 'schedule' => 'upcoming']))->assertOk()
            ->assertSee('Upcoming appointments cannot fall in a past date range.');
    }
}
