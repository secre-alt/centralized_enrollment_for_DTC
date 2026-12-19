<?php

// Register before PHPUnit's terminating shutdown handler so the original error survives.
$auditReserve = str_repeat('x', 1024 * 1024);
register_shutdown_function(function () use (&$auditReserve) {
    $auditReserve = null;
    $error = error_get_last();
    file_put_contents(dirname(__DIR__).'/large-pdf-shutdown.json', json_encode([
        'last_error' => $error,
        'peak_allocated_bytes' => memory_get_peak_usage(true),
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'scope' => 'Early shutdown diagnostic for isolated synthetic PDF characterization only.',
    ], JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
});
