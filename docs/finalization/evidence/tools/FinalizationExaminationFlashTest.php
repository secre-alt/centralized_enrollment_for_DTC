<?php

namespace Tests\Browser;

use App\Models\Program;
use App\Models\Setting;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class FinalizationExaminationFlashTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_characterize_notification_poll_between_save_and_redirect(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $program = Program::factory()->create();
        Setting::set('admission_examination', json_encode(['enabled' => false, 'policies' => [[
            'key' => 'audit-fixture', 'version' => '1', 'school_year' => '2026-2027',
            'semester' => 2, 'program_ids' => [$program->id], 'exam_required' => true,
        ]]], JSON_THROW_ON_ERROR));
        $this->actingAs($this->makeUserWithRole('registrar'));
        $observations = [];
        foreach ([false, true] as $poll) {
            $this->post(route('staff.examinations.sessions.store'), [
                'school_year' => '2026-2027', 'semester' => 2, 'program_id' => $program->id,
                'date' => now('Asia/Manila')->addDays(5)->toDateString(),
                'start_time' => '13:00', 'end_time' => '14:00', 'venue' => 'Synthetic flash probe',
                'capacity' => 25, 'status' => 'published', 'operation_key' => (string) Str::uuid(),
            ])->assertRedirect()->assertSessionHas('success', 'Examination session saved.');
            if ($poll) {
                $this->getJson(route('notifications.poll'))->assertOk();
            }
            $page = $this->get(route('staff.examinations.index'))->assertOk();
            $observations[] = ['interleaved_poll' => $poll,
                'success_in_rendered_response' => str_contains($page->getContent(), 'Examination session saved.')];
        }
        $this->assertDatabaseCount('entrance_examination_sessions', 2);
        $this->assertDatabaseCount('entrance_examination_events', 2);
        file_put_contents(dirname(__DIR__).'/examination-flash-interleaving.json', json_encode([
            'observations' => $observations, 'saved_sessions' => 2, 'creation_events' => 2,
            'scope' => 'Application HTTP kernel with PHPUnit array session. Explicit interleaving, not a trace of the earlier browser failure; file-driver browser reproduction remains separate.',
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        // This asserts the observed defect for characterization, not desired behavior.
        $this->assertTrue($observations[0]['success_in_rendered_response']);
        $this->assertFalse($observations[1]['success_in_rendered_response']);
    }
}
