<?php

if (PHP_SAPI !== 'cli-server' || getenv('APP_ENV') !== 'testing' || getenv('DB_DATABASE') !== 'dtc_testing') {
    http_response_code(503);
    exit('The browser harness requires dtc_testing.');
}
$public = realpath(dirname(__DIR__, 5).'/public');
$file = realpath($public.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) return false;
require_once dirname(__DIR__, 5).'/vendor/autoload.php';

class ClosureSessionProbeMiddleware
{
    public function handle($request, $next)
    {
        $directory = dirname(getenv('BROWSER_SESSION_PATH'));
        $tag = $request->header('X-Closure-Tag');
        $hold = $request->header('X-Closure-Hold');
        $record = function ($phase, $status = null) use ($request, $directory, $tag) {
            if (! $tag || ! preg_match('/^[a-z0-9-]+$/', $tag)) return;
            $session = $request->session();
            file_put_contents($directory.'/session-events.jsonl', json_encode([
                'time' => microtime(true), 'pid' => getmypid(), 'tag' => $tag, 'phase' => $phase,
                'method' => $request->method(), 'path' => preg_replace('~(apply/examination/access/)[^/]+~', '$1[REDACTED]', $request->path()), 'status' => $status,
                'session_hash' => hash('sha256', $session->getId()),
                'driver' => config('session.driver'), 'handler' => get_class($session->getHandler()),
                'flash_new' => $session->get('_flash.new'), 'flash_old' => $session->get('_flash.old'),
                'success_present' => $session->has('success'), 'errors_present' => $session->has('errors'),
                'old_input_present' => $session->has('_old_input'),
                'last_user_activity_at' => $session->get('last_user_activity_at'),
            ])."\n", FILE_APPEND | LOCK_EX);
        };
        $record('after-session-read');
        if ($hold && $request->routeIs('notifications.poll') && preg_match('/^[a-z0-9-]+$/', $hold)) {
            file_put_contents($directory.'/'.$hold.'.ready', 'ready');
            $deadline = microtime(true) + 20;
            while (! is_file($directory.'/'.$hold.'.release')) {
                if (microtime(true) > $deadline) throw new RuntimeException('Audit barrier timed out.');
                usleep(10000);
            }
        }
        $response = $next($request);
        $record('before-session-save', $response->getStatusCode());
        return $response;
    }
}

$app = require dirname(__DIR__, 5).'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
if (Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS name')->name !== 'dtc_testing') {
    http_response_code(503);
    exit('Unsafe browser database configuration.');
}
$app->detectEnvironment(fn () => 'production');
$app['config']->set('app.env', 'production');
$app['config']->set('app.debug', false);
$app['config']->set('session.files', getenv('BROWSER_SESSION_PATH'));
$app['config']->set('filesystems.disks.local.root', getenv('BROWSER_UPLOAD_PATH'));
$kernel->appendMiddlewareToGroup('web', ClosureSessionProbeMiddleware::class);
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
