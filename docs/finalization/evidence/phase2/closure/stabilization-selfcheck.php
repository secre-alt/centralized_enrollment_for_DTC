<?php

require dirname(__DIR__, 5).'/tests/Support/ConcurrencyTrace.php';
$previous = getenv('DTC_CONCURRENCY_TRACE');
$output = __DIR__.'/stabilization-selfcheck.jsonl';
if (is_file($output)) throw new RuntimeException('Never overwrite self-check evidence.');
try {
    putenv('DTC_CONCURRENCY_TRACE');
    Tests\Support\ConcurrencyTrace::record('synthetic', 'disabled');
    if (is_file($output)) throw new RuntimeException('Disabled trace wrote a file.');
    putenv('DTC_CONCURRENCY_TRACE='.__DIR__.'/outside/trace.jsonl');
    $rejected = false;
    try {
        Tests\Support\ConcurrencyTrace::record('synthetic', 'unsafe');
    } catch (RuntimeException $exception) {
        $rejected = str_contains($exception->getMessage(), 'audit evidence');
    }
    if (! $rejected) throw new RuntimeException('Trace escaped its allowed directory.');
    putenv('DTC_CONCURRENCY_TRACE='.$output);
    Tests\Support\ConcurrencyTrace::record('synthetic', 'self-check', ['stage' => 1]);
    $event = json_decode(file_get_contents($output), true, 512, JSON_THROW_ON_ERROR);
    if ($event['scenario'] !== 'synthetic' || $event['phase'] !== 'self-check' || $event['details'] !== ['stage' => 1]) {
        throw new RuntimeException('Trace round-trip failed.');
    }
    echo "PASS: disabled trace, containment and event round-trip.\n";
} finally {
    putenv($previous === false ? 'DTC_CONCURRENCY_TRACE' : 'DTC_CONCURRENCY_TRACE='.$previous);
}
