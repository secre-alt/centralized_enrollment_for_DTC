<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\SeedsRoles;
use Tests\TestCase;

class PublicFeedbackBrowserTest extends TestCase
{
    use SeedsRoles;

    public function test_public_feedback_contrast_and_keyboard_focus_in_the_live_shell(): void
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
        $password = bin2hex(random_bytes(12)).'Aa1!';
        $account = $this->makeUserWithRole('student', [
            'email' => 'public-feedback-browser@example.test', 'password' => Hash::make($password), 'status' => 'active',
        ]);
        $directory = storage_path('framework/testing/public-feedback-'.bin2hex(random_bytes(6)));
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
            'BROWSER_OUTPUT' => $directory, 'BROWSER_STUDENT_EMAIL' => $account->email, 'BROWSER_PASSWORD' => $password,
        ]);
        $server = proc_open([PHP_BINARY, '-d', 'max_execution_time=60', '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')],
            [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server.out', 'w'], 2 => ['file', $directory.'/server.err', 'w']], $pipes, base_path(), $environment);
        $this->assertIsResource($server);
        fclose($pipes[0]);
        $browser = null;
        try {
            $browser = proc_open(['node', base_path('tests/browser/public-feedback.cjs')],
                [0 => ['pipe', 'r'], 1 => ['file', $directory.'/browser.out', 'w'], 2 => ['file', $directory.'/browser.err', 'w']], $pipes, base_path(), $environment);
            $this->assertIsResource($browser);
            fclose($pipes[0]);
            $deadline = microtime(true) + 420;
            do {
                $status = proc_get_status($browser);
                if (! $status['running']) {
                    break;
                }
                usleep(100000);
            } while (microtime(true) < $deadline);
            $this->assertFalse($status['running'], 'Public feedback browser timed out: '.$directory);
            $this->assertSame(0, $status['exitcode'], file_get_contents($directory.'/browser.out')."\n".file_get_contents($directory.'/browser.err')."\nArtifacts: ".$directory);
            $results = json_decode(file_get_contents($directory.'/results.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertCount(24, $results['keyboard']);
            $this->assertCount(36, $results['feedback']);
            $this->assertTrue($results['authentication_completed']);
            $this->assertSame('active', $account->fresh()->status);
            $this->assertDatabaseCount('payments', 0);
            $this->assertDatabaseCount('applications', 0);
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
