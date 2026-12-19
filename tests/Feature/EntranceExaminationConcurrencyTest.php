<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\Program;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class EntranceExaminationConcurrencyTest extends TestCase
{
    use SeedsRoles;

    public function test_real_workers_serialize_last_seat_duplicate_booking_release_and_activation(): void
    {
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $actor = $this->makeUserWithRole('registrar', ['status' => 'active']);
        $program = Program::factory()->create();
        $session = EntranceExaminationSession::create(['school_year' => '2026-2027', 'semester' => 2,
            'program_id' => $program->id, 'date' => now()->addDays(2)->toDateString(), 'start_time' => '09:00',
            'end_time' => '10:00', 'venue' => 'Concurrency room', 'capacity' => 1, 'status' => 'published', 'created_by' => $actor->id]);
        $cases = [];
        foreach (range(1, 4) as $number) {
            $application = Application::create(['reference_no' => 'EXAM-CONCURRENT-'.$number,
                'first_name' => 'Concurrent', 'last_name' => 'Applicant', 'email' => 'concurrent'.$number.'@example.test',
                'program_id' => $program->id, 'academic_status' => 'new_student', 'status' => 'under_review']);
            $cases[] = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
                'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student',
                'policy_key' => 'concurrency-test', 'policy_version' => '1', 'policy_snapshot' => ['exam_required' => true], 'status' => 'confirmed']);
        }
        $jobs = array_map(fn ($case) => ['action' => 'book', 'case' => $case->id,
            'command' => ['session_id' => $session->id, 'operation_key' => (string) Str::uuid()]], array_slice($cases, 0, 2));
        $results = $this->race($jobs, fn () => EntranceExaminationSession::whereKey($session->id)->lockForUpdate()->firstOrFail());
        $this->assertSame(1, count(array_filter($results, fn ($r) => $r['outcome'] === 'committed')), json_encode($results));
        $this->assertSame(1, $session->bookings()->count());
        $sessions = [];
        foreach ([1, 2] as $number) {
            $copy = $session->replicate();
            $copy->venue = 'Duplicate test '.$number;
            $copy->save();
            $sessions[] = $copy;
        }
        $jobs = array_map(fn ($slot) => ['action' => 'book', 'case' => $cases[2]->id,
            'command' => ['session_id' => $slot->id, 'operation_key' => (string) Str::uuid()]], $sessions);
        $results = $this->race($jobs, fn () => AdmissionCase::whereKey($cases[2]->id)->lockForUpdate()->firstOrFail());
        $this->assertSame(1, count(array_filter($results, fn ($r) => $r['outcome'] === 'committed')), json_encode($results));
        $this->assertSame(1, $cases[2]->bookings()->count());

        $approvedBooking = $session->bookings()->firstOrFail();
        $approvedCase = $approvedBooking->admissionCase;
        $job = ['action' => 'approve', 'booking' => $approvedBooking->id, 'actor' => $actor->id, 'operation_key' => (string) Str::uuid()];
        $results = $this->race([$job, $job], fn () => AdmissionCase::whereKey($approvedCase->id)->lockForUpdate()->firstOrFail());
        $this->assertSame(['committed', 'committed'], array_column($results, 'outcome'), json_encode($results));
        $this->assertSame(1, DB::table('admission_deliveries')->where('kind', 'booking_approved')->count());
        $deliveryId = DB::table('admission_deliveries')->where('kind', 'booking_approved')->value('id');
        $job = ['action' => 'deliver', 'delivery' => $deliveryId];
        $results = $this->race([$job, $job], fn () => Application::whereKey($approvedCase->application_id)->lockForUpdate()->firstOrFail());
        $this->assertSame(['committed', 'committed'], array_column($results, 'outcome'), json_encode($results));
        $this->assertDatabaseHas('admission_deliveries', ['id' => $deliveryId, 'status' => 'sent', 'attempts' => 1]);
        $job = ['action' => 'recover', 'case' => $approvedCase->id];
        $results = $this->race([$job, $job], fn () => Application::whereKey($approvedCase->application_id)->lockForUpdate()->firstOrFail());
        $this->assertSame(['committed', 'committed'], array_column($results, 'outcome'), json_encode($results));
        $this->assertSame(1, DB::table('admission_deliveries')->where('kind', 'exam_access')->count());

        $booking = EntranceExaminationBooking::create(['admission_case_id' => $cases[3]->id,
            'session_id' => $session->id, 'reference' => 'EXAM-RELEASE-TEST', 'status' => 'completed']);
        $attempt = EntranceExaminationAttempt::create(['admission_case_id' => $cases[3]->id, 'booking_id' => $booking->id,
            'attempt_number' => 1, 'outcome' => 'passed', 'recorded_by' => $actor->id, 'recorded_at' => now(),
            'verified_by' => $actor->id, 'verified_at' => now()]);
        $job = ['action' => 'release', 'attempt' => $attempt->id, 'actor' => $actor->id,
            'command' => ['version' => 1, 'operation_key' => (string) Str::uuid(), 'reason' => 'Official test release']];
        $results = $this->race([$job, $job], fn () => AdmissionCase::whereKey($cases[3]->id)->lockForUpdate()->firstOrFail());
        $this->assertSame(['committed', 'committed'], array_column($results, 'outcome'), json_encode($results));
        $this->assertSame(1, DB::table('admission_deliveries')->where('kind', 'activation')->count());
        $user = $cases[3]->application->fresh()->user;
        $this->assertSame('pending', $user->status);
        $token = Password::broker('users')->createToken($user);
        $job = ['action' => 'activate', 'case' => $cases[3]->id, 'command' => ['email' => $user->email,
            'token' => $token, 'password' => 'Concurrency!Secret985']];
        $results = $this->race([$job, $job], fn () => Application::whereKey($cases[3]->application_id)->lockForUpdate()->firstOrFail());
        $outcomes = array_column($results, 'outcome');
        sort($outcomes);
        $expected = [Password::PASSWORD_RESET, Password::INVALID_USER];
        sort($expected);
        $this->assertSame($expected, $outcomes, json_encode($results));
        $this->assertSame('active', $user->fresh()->status);
        $this->assertDatabaseCount('student_profiles', 0);
    }

    private function race(array $jobs, callable $lock): array
    {
        $directory = storage_path('framework/testing/exam-concurrency-'.bin2hex(random_bytes(6)));
        mkdir($directory, 0777, true);
        $processes = [];
        try {
            DB::beginTransaction();
            $lock();
            foreach ($jobs as $index => $job) {
                file_put_contents($directory.'/'.$index.'.job', json_encode($job));
                $processes[] = proc_open([PHP_BINARY, base_path('tests/Support/entrance-examination-worker.php'),
                    $directory.'/'.$index.'.job', $directory.'/'.$index.'.ready', $directory.'/'.$index.'.result'],
                    [0 => ['pipe', 'r'], 1 => ['file', $directory.'/'.$index.'.out', 'w'], 2 => ['file', $directory.'/'.$index.'.err', 'w']], $pipes, base_path());
                fclose($pipes[0]);
            }
            $waiting = false;
            $deadline = microtime(true) + 30;
            do {
                if (is_file($directory.'/0.ready') && is_file($directory.'/1.ready')) {
                    $ids = [(int) file_get_contents($directory.'/0.ready'), (int) file_get_contents($directory.'/1.ready')];
                    $waiting = (int) DB::selectOne("SELECT COUNT(*) AS total FROM information_schema.innodb_trx WHERE trx_mysql_thread_id IN (?, ?) AND trx_state = 'LOCK WAIT'", $ids)->total === 2;
                }
                if (! $waiting) {
                    usleep(100000);
                }
            } while (! $waiting && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Both independent workers must reach a database lock wait before release.');
            DB::commit();
            foreach ($processes as $process) {
                $deadline = microtime(true) + 30;
                while (proc_get_status($process)['running'] && microtime(true) < $deadline) {
                    usleep(100000);
                }
                $this->assertFalse(proc_get_status($process)['running'], 'Examination worker timed out.');
            }

            return [json_decode(file_get_contents($directory.'/0.result'), true), json_decode(file_get_contents($directory.'/1.result'), true)];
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
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
