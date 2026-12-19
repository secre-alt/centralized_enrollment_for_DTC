<?php

namespace Tests\Browser;

use App\Models\Application;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\SeedsRoles;
use Tests\TestCase;

class SharedAccessibilityBrowserTest extends TestCase
{
    use SeedsRoles;

    public function test_shared_accessibility_in_six_authenticated_role_shells(): void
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
        \App\Models\Setting::set('current_school_year', '2026-2027');
        \App\Models\Setting::set('current_semester', '1st');
        $password = bin2hex(random_bytes(12)).'Aa1!';
        $accounts = [];
        foreach (['admin','registrar','cashier','student','alumni','new_applicant'] as $role) {
            $accounts[$role] = $this->makeUserWithRole($role, [
                'name' => 'Synthetic '.ucwords(str_replace('_', ' ', $role)),
                'email' => 'accessibility-'.$role.'@example.test', 'password' => Hash::make($password), 'status' => 'active',
            ]);
        }
        $subject = CourseSubject::factory()->create(['year_level' => 1, 'semester' => 1]);
        $section = ClassSchedule::create(['course_subject_id' => $subject->id, 'section_code' => 'ACCESSIBILITY 1A',
            'hosting_program_id' => $subject->program_id, 'school_year' => '2026-2027', 'semester' => 1,
            'capacity' => 5, 'is_active' => true, 'requires_irregular' => false,
            'day_pattern' => 'MWF', 'time_start' => '08:00', 'time_end' => '09:00', 'room' => '1T']);
        $enrollment = Enrollment::factory()->pending()->create(['user_id' => $accounts['student']->id,
            'program_id' => $subject->program_id, 'subject_ids' => [$subject->id], 'year_level' => 1,
            'school_year' => '2026-2027', 'semester' => 1, 'is_paid' => false, 'requires_section_assignment' => false]);
        $enrollment->subjectOfferings()->create(['curriculum_subject_id' => $subject->id, 'class_schedule_id' => $section->id]);
        Application::create(['reference_no' => 'APP-ACCESSIBILITY', 'user_id' => $accounts['new_applicant']->id,
            'program_id' => $subject->program_id, 'first_name' => 'Synthetic', 'last_name' => 'Applicant',
            'email' => $accounts['new_applicant']->email, 'academic_status' => 'new_student', 'status' => 'approved', 'reviewed_at' => now()]);
        $before = $enrollment->fresh()->getRawOriginal();
        $directory = storage_path('framework/testing/shared-accessibility-'.bin2hex(random_bytes(6)));
        mkdir($directory.'/sessions', 0777, true);
        mkdir($directory.'/uploads', 0777, true);
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($listener, false);
        fclose($listener);
        $environment = array_merge(getenv(), [
            'APP_ENV' => 'testing', 'DB_DATABASE' => 'dtc_testing', 'SESSION_DRIVER' => 'file',
            'SESSION_SECURE_COOKIE' => 'false', 'MAIL_MAILER' => 'array', 'CACHE_DRIVER' => 'array',
            'APP_URL' => 'http://'.$address, 'BROWSER_BASE_URL' => 'http://'.$address,
            'BROWSER_SESSION_PATH' => $directory.'/sessions', 'BROWSER_UPLOAD_PATH' => $directory.'/uploads',
            'BROWSER_OUTPUT' => $directory, 'BROWSER_PASSWORD' => $password,
        ]);
        $server = proc_open([PHP_BINARY, '-d', 'max_execution_time=60', '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')],
            [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server.out', 'w'], 2 => ['file', $directory.'/server.err', 'w']], $pipes, base_path(), $environment);
        $this->assertIsResource($server);
        fclose($pipes[0]);
        $browser = null;
        try {
            $browser = proc_open(['node', base_path('tests/browser/shared-accessibility.cjs')],
                [0 => ['pipe', 'r'], 1 => ['file', $directory.'/browser.out', 'w'], 2 => ['file', $directory.'/browser.err', 'w']], $pipes, base_path(), $environment);
            $this->assertIsResource($browser);
            fclose($pipes[0]);
            $deadline = microtime(true) + 1200;
            do {
                $status = proc_get_status($browser);
                if (! $status['running']) {
                    break;
                }
                usleep(100000);
            } while (microtime(true) < $deadline);
            $this->assertFalse($status['running'], 'Shared accessibility browser timed out: '.$directory);
            $this->assertSame(0, $status['exitcode'], file_get_contents($directory.'/browser.out')."\n".file_get_contents($directory.'/browser.err')."\nArtifacts: ".$directory);
            $results = json_decode(file_get_contents($directory.'/results.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertCount(240, $results['states']);
            $this->assertSame([], $results['defects']);
            $this->assertSame($before, $enrollment->fresh()->getRawOriginal());
            $this->assertDatabaseCount('payments', 0);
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
