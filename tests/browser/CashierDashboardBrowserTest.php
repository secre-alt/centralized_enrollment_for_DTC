<?php

namespace Tests\Browser;

use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\SeedsRoles;
use Tests\TestCase;

class CashierDashboardBrowserTest extends TestCase
{
    use SeedsRoles;

    public function test_unverified_payment_rows_in_the_actual_cashier_shell(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertFalse(app()->configurationIsCached());
        $this->assertSame('dtc_testing', DB::connection()->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $this->seedRoles();
        $password = bin2hex(random_bytes(12)).'Aa1!';
        $cashier = $this->makeUserWithRole('cashier', [
            'email' => 'cashier-state-browser@example.test', 'password' => Hash::make($password), 'status' => 'active',
        ]);
        foreach ([
            ['Pending Unknown', 'pending', null],
            ['Pending Legacy', 'pending', '2026-12-17 09:00:00'],
            ['Rejected Legacy', 'rejected', '2026-12-17 09:00:00'],
        ] as [$name, $status, $date]) {
            $user = $this->makeUserWithRole('student', ['name' => $name, 'status' => 'active']);
            $enrollment = Enrollment::factory()->pending()->create(['user_id' => $user->id, 'is_paid' => false]);
            Payment::factory()->gcashPending()->create([
                'enrollment_id' => $enrollment->id, 'receipt_no' => null, 'status' => $status, 'paid_at' => $date,
            ]);
        }
        $before = Payment::orderBy('id')->get()->map->getRawOriginal()->all();
        $directory = storage_path('framework/testing/cashier-dashboard-'.bin2hex(random_bytes(6)));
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
            'BROWSER_OUTPUT' => $directory, 'BROWSER_CASHIER_EMAIL' => $cashier->email, 'BROWSER_PASSWORD' => $password,
        ]);
        $server = proc_open([PHP_BINARY, '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')],
            [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server.out', 'w'], 2 => ['file', $directory.'/server.err', 'w']], $pipes, base_path(), $environment);
        $this->assertIsResource($server);
        fclose($pipes[0]);
        $browser = null;
        try {
            $browser = proc_open(['node', base_path('tests/browser/cashier-dashboard.cjs')],
                [0 => ['pipe', 'r'], 1 => ['file', $directory.'/browser.out', 'w'], 2 => ['file', $directory.'/browser.err', 'w']], $pipes, base_path(), $environment);
            $this->assertIsResource($browser);
            fclose($pipes[0]);
            $deadline = microtime(true) + 240;
            do {
                $status = proc_get_status($browser);
                if (! $status['running']) {
                    break;
                }
                usleep(100000);
            } while (microtime(true) < $deadline);
            $this->assertFalse($status['running'], 'Cashier browser timed out: '.$directory);
            $this->assertSame(0, $status['exitcode'], file_get_contents($directory.'/browser.out')."\n".file_get_contents($directory.'/browser.err')."\nArtifacts: ".$directory);
            $this->assertSame($before, Payment::orderBy('id')->get()->map->getRawOriginal()->all());
            $this->assertSame(0, Enrollment::where('is_paid', true)->count());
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
