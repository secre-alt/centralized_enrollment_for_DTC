<?php

$mode = $argv[1] ?? '';
if (!in_array($mode, ['all', 'e2e'], true)) {
    fwrite(STDERR, "Use npm run qa:all or npm run qa:e2e.\n");
    exit(2);
}
chdir(dirname(__DIR__, 2));
$directory = 'storage/framework/testing';
if (!is_dir($directory)) {
    mkdir($directory, 0777, true);
}
$lock = fopen($directory.'/qa.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another QA run owns dtc_testing. Wait for it to finish.\n");
    exit(2);
}
try {
    $command = $mode === 'all'
        ? ['node', 'tests/e2e/run.cjs']
        : [PHP_BINARY, 'vendor/phpunit/phpunit/phpunit', 'tests/browser/AdmissionEnrollmentBrowserTest.php',
            '--filter', 'playwright', '--no-coverage'];
    passthru(implode(' ', array_map('escapeshellarg', $command)), $status);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
exit($status);
