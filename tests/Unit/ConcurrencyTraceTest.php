<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConcurrencyTrace;

class ConcurrencyTraceTest extends TestCase
{
    public function test_trace_accepts_a_new_directory_inside_audit_evidence(): void
    {
        $directory = dirname(__DIR__, 2).'/docs/finalization/evidence/trace-test-'.bin2hex(random_bytes(8));
        mkdir($directory, 0777, true);
        $path = $directory.'/events.jsonl';
        $previous = getenv('DTC_CONCURRENCY_TRACE');
        putenv('DTC_CONCURRENCY_TRACE='.$path);

        try {
            ConcurrencyTrace::record('synthetic', 'parent-start', ['ids' => [1, 2]]);
            ConcurrencyTrace::record('synthetic', 'both-workers-lock-wait');
            $lines = array_map(fn ($line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR), file($path));
            $this->assertCount(2, $lines);
            $this->assertSame('synthetic', $lines[0]['scenario']);
            $this->assertSame('parent-start', $lines[0]['phase']);
            $this->assertSame(['ids' => [1, 2]], $lines[0]['details']);
            $this->assertSame('both-workers-lock-wait', $lines[1]['phase']);
            $this->assertSame(getmypid(), $lines[0]['pid']);
        } finally {
            putenv($previous === false ? 'DTC_CONCURRENCY_TRACE' : 'DTC_CONCURRENCY_TRACE='.$previous);
            if (is_file($path)) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    public function test_trace_rejects_an_existing_directory_outside_audit_evidence(): void
    {
        $path = dirname(__DIR__, 2).'/trace-must-not-be-written-'.bin2hex(random_bytes(8)).'.jsonl';
        $previous = getenv('DTC_CONCURRENCY_TRACE');
        putenv('DTC_CONCURRENCY_TRACE='.$path);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Concurrency traces require the audit evidence directory.');
            ConcurrencyTrace::record('synthetic', 'parent-start');
        } finally {
            putenv($previous === false ? 'DTC_CONCURRENCY_TRACE' : 'DTC_CONCURRENCY_TRACE='.$previous);
            $written = is_file($path);
            if ($written) {
                unlink($path);
            }
            $this->assertFalse($written, 'Rejected trace destinations must not receive a file.');
        }
    }
}
