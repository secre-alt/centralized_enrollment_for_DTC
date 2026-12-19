<?php
// Read only metadata and configuration; never emit credentials or student records.
$root = dirname(__DIR__, 4);
if (in_array('--testing', $argv, true)) {
    foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306', 'DB_DATABASE' => 'dtc_testing', 'DB_USERNAME' => 'root',
        'DB_PASSWORD' => '', 'DB_SOCKET' => '', 'DATABASE_URL' => '',
        'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'CACHE_DRIVER' => 'array'] as $key => $value) {
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$result = [
    'php' => PHP_VERSION, 'laravel' => $app->version(), 'environment' => $app->environment(),
    'configuration_cached' => $app->configurationIsCached(),
    'config' => [
        'debug' => config('app.debug'), 'timezone' => config('app.timezone'), 'locale' => config('app.locale'),
        'session_driver' => config('session.driver'), 'session_secure' => config('session.secure'),
        'session_http_only' => config('session.http_only'), 'session_same_site' => config('session.same_site'),
        'cache_driver' => config('cache.default'), 'queue' => config('queue.default'), 'mail' => config('mail.default'),
        'database_driver' => config('database.default'),
        'key_present' => (bool) config('app.key'),
    ],
];
try {
    $db = Illuminate\Support\Facades\DB::connection();
    $pdo = $db->getPdo();
    $pdo->exec('SET SESSION TRANSACTION READ ONLY');
    $result['database'] = $pdo->query('SELECT DATABASE() AS name, VERSION() AS version, @@sql_mode AS sql_mode')->fetch(PDO::FETCH_ASSOC);
    $result['tables'] = $pdo->query("SELECT TABLE_NAME, ENGINE, TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $result['columns'] = $pdo->query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
    $result['indexes'] = $pdo->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,COLUMN_NAME,SEQ_IN_INDEX FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
    $result['foreign_keys'] = $pdo->query("SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,COLUMN_NAME")->fetchAll(PDO::FETCH_ASSOC);
    $result['applied_migrations'] = $pdo->query('SELECT migration,batch FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $result['database_error'] = get_class($e).': metadata connection failed (details withheld).';
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
