<?php

// Apply the same forced configuration as PHPUnit before any application boot.
$root = dirname(__DIR__, 2);
$startedAt = microtime(true);
$migrate = ($argv[1] ?? '') === 'migrate';
if ($migrate) {
    // Leave a failed gate marker unless every verification step completes.
    file_put_contents(__DIR__.'/logs/fresh-migrations.exit', "1\n");
}
$config = simplexml_load_file($root.'/phpunit.xml');
foreach ($config->php->env as $variable) {
    $name = (string) $variable['name'];
    $value = (string) $variable['value'];
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
if (getenv('DB_DATABASE') !== 'dtc_testing' || is_file($root.'/bootstrap/cache/config.php')) {
    throw new RuntimeException('Requires uncached dtc_testing configuration.');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
set_exception_handler(function (Throwable $exception) use ($migrate) {
    if ($migrate) {
        file_put_contents(__DIR__.'/logs/fresh-migrations.exit', "1\n");
    }
    fwrite(STDERR, get_class($exception).': schema verification failed; no record values printed.'.PHP_EOL);
    exit(1);
});
$db = Illuminate\Support\Facades\DB::connection();
$identity = $db->selectOne('SELECT DATABASE() AS name, @@datadir AS data_directory, VERSION() AS version');
if ($identity->name !== 'dtc_testing' || ! app()->environment('testing')) {
    throw new RuntimeException('Resolved database must be dtc_testing.');
}
if ($migrate) {
    $code = $kernel->call('migrate:fresh', ['--force' => true, '--no-interaction' => true]);
    file_put_contents(__DIR__.'/logs/fresh-migrations.log', $kernel->output());
    if ($code !== 0) {
        file_put_contents(__DIR__.'/logs/fresh-migrations.exit', $code."\n");
        exit($code);
    }
}
$schema = [
    'database' => $identity,
    'server_settings' => $db->selectOne('SELECT @@sql_mode AS sql_mode, @@innodb_flush_log_at_trx_commit AS innodb_flush_log_at_trx_commit, @@sync_binlog AS sync_binlog, @@log_bin AS log_bin, @@innodb_buffer_pool_size AS innodb_buffer_pool_size, @@innodb_redo_log_capacity AS innodb_redo_log_capacity, @@max_connections AS max_connections'),
    'tables' => $db->select("SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"),
    'columns' => $db->select('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, COLUMN_KEY, EXTRA, IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION'),
    'indexes' => $db->select('SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX'),
    'foreign_keys' => $db->select('SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION'),
    'referential_rules' => $db->select('SELECT TABLE_NAME, CONSTRAINT_NAME, UPDATE_RULE, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() ORDER BY TABLE_NAME, CONSTRAINT_NAME'),
    'migrations' => $db->table('migrations')->orderBy('id')->pluck('migration')->all(),
];
file_put_contents(__DIR__.'/schema.json', json_encode($schema, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL);
if ($migrate) {
    file_put_contents(__DIR__.'/logs/fresh-migrations.exit', "0\n");
}
echo json_encode(['database' => $identity, 'tables' => count($schema['tables']), 'columns' => count($schema['columns']), 'foreign_keys' => count($schema['foreign_keys']), 'migrations' => count($schema['migrations']), 'elapsed_seconds' => microtime(true) - $startedAt], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
