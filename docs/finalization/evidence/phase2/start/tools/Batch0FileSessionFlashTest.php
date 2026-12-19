<?php

namespace Tests\Browser;

use App\Models\Program;
use App\Models\Setting;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class Batch0FileSessionFlashTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private function freshFileStore(): void
    {
        $this->app->forgetInstance('session.store');
        $this->app['session']->forgetDrivers();
        $store = $this->app['session']->driver();
        $this->app->instance('session.store', $store);
        // Kernel tests reuse Redirector; its cached store must follow the fresh file store.
        $this->app['redirect']->setSession($store);
    }

    public function test_characterize_file_session_poll_interleaving_with_a_stable_cookie(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $directory = storage_path('framework/testing/file-flash-'.bin2hex(random_bytes(6)));
        mkdir($directory, 0777, true);
        config(['session.driver' => 'file', 'session.files' => $directory]);
        $this->freshFileStore();
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $program = Program::factory()->create();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        Setting::set('admission_examination', json_encode(['enabled' => false, 'policies' => [[
            'key' => 'audit-file-fixture', 'version' => '1', 'school_year' => '2026-2027',
            'semester' => 2, 'program_ids' => [$program->id], 'exam_required' => true,
        ]]], JSON_THROW_ON_ERROR));
        $this->actingAs($this->makeUserWithRole('registrar'))->withCredentials();
        $observations = [];
        foreach ([false, true] as $poll) {
            $this->freshFileStore();
            $store = app('session')->driver();
            $this->assertInstanceOf(FileSessionHandler::class, $store->getHandler());
            $this->withCookie($store->getName(), $store->getId());
            $response = $this->post(route('staff.examinations.sessions.store'), [
                'school_year' => '2026-2027', 'semester' => 2, 'program_id' => $program->id,
                'date' => now('Asia/Manila')->addDays(5)->toDateString(),
                'start_time' => '13:00', 'end_time' => '14:00', 'venue' => 'Synthetic file flash probe',
                'capacity' => 25, 'status' => 'published', 'operation_key' => (string) Str::uuid(),
            ]);
            file_put_contents(__DIR__.'/../file-flash-store-debug.json', json_encode([
                'status' => $response->getStatusCode(),
                'redirect_path' => parse_url($response->headers->get('Location'), PHP_URL_PATH),
                'saved_sessions' => DB::table('entrance_examination_sessions')->count(),
                'manager_store_object' => spl_object_id(app('session')->driver()),
                'app_store_object' => spl_object_id(app('session.store')),
                'manager_handler' => get_class(app('session')->driver()->getHandler()),
                'app_handler' => get_class(app('session.store')->getHandler()),
                'manager_success' => app('session')->driver()->get('success'),
                'app_success' => app('session.store')->get('success'),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $response->assertRedirect()->assertSessionHas('success', 'Examination session saved.');
            $store = app('session')->driver();
            $id = $store->getId();
            $this->withCookie($store->getName(), $id);
            $this->assertFileExists($directory.'/'.$id);
            $before = hash_file('sha256', $directory.'/'.$id);
            if ($poll) {
                $this->freshFileStore();
                $this->getJson(route('notifications.poll'))->assertOk();
                $this->assertSame($id, app('session')->driver()->getId());
            }
            $after = hash_file('sha256', $directory.'/'.$id);
            $this->freshFileStore();
            $page = $this->get(route('staff.examinations.index'))->assertOk();
            $this->assertSame($id, app('session')->driver()->getId());
            $observations[] = ['interleaved_poll' => $poll,
                'success_in_rendered_response' => str_contains($page->getContent(), 'Examination session saved.'),
                'same_cookie_id_asserted' => true, 'file_exists_asserted' => true,
                'session_file_changed_during_poll' => $before !== $after];
        }
        $this->assertDatabaseCount('entrance_examination_sessions', 2);
        $this->assertDatabaseCount('entrance_examination_events', 2);
        file_put_contents(__DIR__.'/../file-session-flash-proof.json', json_encode([
            'observations' => $observations, 'saved_sessions' => 2, 'creation_events' => 2,
            'handler' => FileSessionHandler::class,
            'redirector_rebound_to_each_fresh_store' => true,
            'scope' => 'In-process HTTP kernel, actingAs Registrar, actual file handler, stable encrypted test cookie with JSON credentials and a freshly resolved store per request. Not live HTTP, a trace of the timed-out browser, or simultaneous writes.',
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        // Characterizes the observed defect; this is not desired-behavior regression acceptance.
        $this->assertTrue($observations[0]['success_in_rendered_response']);
        $this->assertFalse($observations[1]['success_in_rendered_response']);
    }
}
