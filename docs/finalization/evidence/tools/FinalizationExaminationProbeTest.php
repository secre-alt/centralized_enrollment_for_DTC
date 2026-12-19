<?php

namespace Tests\Browser;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\Program;
use App\Models\Setting;
use App\Services\ApplicantExaminationAccessService;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\SeedsRoles;
use Tests\TestCase;

class FinalizationExaminationProbeTest extends TestCase
{
    use SeedsRoles;

    public function test_public_booking_staff_approval_and_responsive_shells(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertFalse(app()->configurationIsCached());
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $password = bin2hex(random_bytes(12)).'Aa1!';
        $staff = $this->makeUserWithRole('admin', ['email' => 'exam-browser-admin@example.test',
            'password' => Hash::make($password), 'status' => 'active']);
        $registrar = $this->makeUserWithRole('registrar', ['email' => 'exam-browser-registrar@example.test',
            'password' => Hash::make($password), 'status' => 'active']);
        $program = Program::factory()->create(['name' => 'BS Criminology']);
        foreach (['BS Information Systems', 'BS Tourism Management', 'BTVTEd major in Food Service Management'] as $name) {
            Program::factory()->create(['name' => $name]);
        }
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        $application = Application::create(['reference_no' => 'EXAM-BROWSER-APPLICATION', 'program_id' => $program->id,
            'first_name' => 'Browser', 'last_name' => 'Applicant', 'email' => 'exam-browser-applicant@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review']);
        $case = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student', 'policy_key' => 'browser-test',
            'policy_version' => '1', 'status' => 'confirmed', 'confirmed_at' => now(),
            'policy_snapshot' => ['exam_required' => true, 'access_minutes' => 60, 'session_minutes' => 60]]);
        $slot = EntranceExaminationSession::create(['school_year' => '2026-2027', 'semester' => 2, 'program_id' => $program->id,
            'date' => now()->addDay()->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00', 'venue' => 'Examination room A',
            'instructions' => 'Bring your application reference and identification.', 'capacity' => 10, 'status' => 'published', 'created_by' => $staff->id]);
        foreach ([now('Asia/Manila')->addDays(2), now('Asia/Manila')->addMonthNoOverflow()->startOfMonth()->addDays(3)] as $date) {
            $otherSession = $slot->replicate();
            $otherSession->date = $date->toDateString();
            $otherSession->venue = 'Examination room B with a longer venue description';
            $otherSession->save();
        }
        $resultApplication = $application->replicate();
        $resultApplication->reference_no = 'EXAM-BROWSER-RESULT';
        $resultApplication->email = 'exam-browser-result@example.test';
        $resultApplication->save();
        $resultCase = $case->replicate();
        $resultCase->application_id = $resultApplication->id;
        $resultCase->save();
        $completed = EntranceExaminationBooking::create(['admission_case_id' => $resultCase->id,
            'session_id' => $slot->id, 'reference' => 'EXAM-BROWSER-COMPLETED', 'status' => 'completed']);
        EntranceExaminationAttempt::create(['admission_case_id' => $resultCase->id,
            'booking_id' => $completed->id, 'attempt_number' => 1]);
        $token = DB::transaction(fn () => app(ApplicantExaminationAccessService::class)->issue($case));
        $directory = storage_path('framework/testing/exam-browser-probe-'.bin2hex(random_bytes(6)));
        mkdir($directory.'/sessions', 0777, true);
        mkdir($directory.'/uploads', 0777, true);
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($listener, false);
        fclose($listener);
        URL::forceRootUrl('http://'.$address);
        $statusUrl = URL::temporarySignedRoute('public.application.status.email', now()->addHour(), [
            'application' => $application->id,
            'email_hash' => hash_hmac('sha256', strtolower(trim($application->email)), (string) config('app.key')),
        ]);
        URL::forceRootUrl(null);
        $environment = array_merge(getenv(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'dtc_testing',
            'SESSION_DRIVER' => 'file', 'SESSION_SECURE_COOKIE' => 'false', 'MAIL_MAILER' => 'array', 'CACHE_DRIVER' => 'array',
            'APP_URL' => 'http://'.$address, 'BROWSER_BASE_URL' => 'http://'.$address, 'BROWSER_SESSION_PATH' => $directory.'/sessions',
            'BROWSER_UPLOAD_PATH' => $directory.'/uploads', 'BROWSER_OUTPUT' => $directory, 'BROWSER_PASSWORD' => $password,
            'BROWSER_STAFF_EMAIL' => $staff->email, 'BROWSER_REGISTRAR_EMAIL' => $registrar->email,
            'BROWSER_EXAM_TOKEN' => $token, 'BROWSER_EXAM_SESSION' => (string) $slot->id,
            'BROWSER_EXAM_NEW_DATE' => now('Asia/Manila')->addDays(5)->toDateString(),
            'BROWSER_STATUS_URL' => $statusUrl, 'BROWSER_APPLICANT_EMAIL' => $application->email,
            'BROWSER_APPLICANT_REFERENCE' => $application->reference_no]);
        $server = proc_open([PHP_BINARY, '-d', 'max_execution_time=120', '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')],
            [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server.out', 'w'], 2 => ['file', $directory.'/server.err', 'w']], $pipes, base_path(), $environment);
        fclose($pipes[0]);
        $browser = null;
        try {
            $browser = proc_open(['node', base_path('docs/finalization/evidence/tools/examination-probe.cjs')],
                [0 => ['pipe', 'r'], 1 => ['file', $directory.'/browser.out', 'w'], 2 => ['file', $directory.'/browser.err', 'w']], $pipes, base_path(), $environment);
            fclose($pipes[0]);
            $deadline = microtime(true) + 420;
            do {
                $status = proc_get_status($browser);
                if (! $status['running']) {
                    break;
                }
                usleep(100000);
            } while (microtime(true) < $deadline);
            $this->assertFalse($status['running'], 'Browser timed out: '.$directory);
            file_put_contents($directory.'/database-proof.json', json_encode([
                'actual_database' => DB::selectOne('SELECT DATABASE() AS name')->name,
                'saved_session_count' => EntranceExaminationSession::where('venue', 'Registrar browser room')->where('capacity', 25)->count(),
                'session_created_events' => DB::table('entrance_examination_events')->where('action', 'session-created')->count(),
                'confirmed_booking_count' => EntranceExaminationBooking::where('admission_case_id', $case->id)->where('status', 'confirmed')->count(),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $this->assertSame(0, $status['exitcode'], file_get_contents($directory.'/browser.out')."\n".file_get_contents($directory.'/browser.err')."\nArtifacts: ".$directory);
            $this->assertDatabaseHas('entrance_examination_bookings', ['admission_case_id' => $case->id, 'status' => 'confirmed']);
            $this->assertNull($application->fresh()->user_id);
            $this->assertDatabaseCount('student_profiles', 0);
            $this->assertDatabaseHas('entrance_examination_sessions', ['venue' => 'Registrar browser room', 'capacity' => 25, 'status' => 'published']);
        } finally {
            foreach ([$browser, $server] as $process) {
                if (is_resource($process)) {
                    if (proc_get_status($process)['running']) {
                        proc_terminate($process);
                    }
                    proc_close($process);
                }
            }
        }
    }
}
