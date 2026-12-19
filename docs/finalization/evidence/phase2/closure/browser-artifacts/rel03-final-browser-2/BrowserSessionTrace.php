<?php

namespace Tests\Support;

final class BrowserSessionTrace
{
    public function handle($request, $next)
    {
        $write = function (string $phase, ?int $status = null) use ($request) {
            $session = $request->session();
            $path = preg_replace('~(apply/examination/access/)[^/]+~', '$1[REDACTED]', $request->path());
            file_put_contents(getenv('BROWSER_TRACE_PATH'), json_encode([
                'time' => microtime(true), 'pid' => getmypid(), 'phase' => $phase,
                'method' => $request->method(), 'path' => $path, 'status' => $status,
                'session_hash' => hash('sha256', $session->getId()),
                'flash_new' => $session->get('_flash.new'), 'flash_old' => $session->get('_flash.old'),
                'success_present' => $session->has('success'), 'errors_present' => $session->has('errors'),
                'old_input_present' => $session->has('_old_input'),
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        };
        $write('after-session-read');
        $response = $next($request);
        $write('before-session-save', $response->getStatusCode());

        return $response;
    }
}
