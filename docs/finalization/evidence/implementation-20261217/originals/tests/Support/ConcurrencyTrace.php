<?php

namespace Tests\Support;

final class ConcurrencyTrace
{
    public static function record(string $scenario, string $phase, array $details = []): void
    {
        $path = getenv('DTC_CONCURRENCY_TRACE');
        if (! $path) {
            return;
        }
        $root = realpath(dirname(__DIR__, 2).'/docs/finalization/evidence/phase2/closure');
        $parent = realpath(dirname($path));
        if ($parent !== $root) {
            throw new \RuntimeException('Concurrency traces require the audit evidence directory.');
        }
        $line = json_encode(['scenario' => $scenario, 'phase' => $phase, 'time' => microtime(true),
            'pid' => getmypid(), 'details' => $details], JSON_THROW_ON_ERROR)."\n";
        if (file_put_contents($path, $line, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write concurrency verification evidence.');
        }
    }
}
