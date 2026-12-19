<?php

$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=dtc_testing', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5,
]);
$identity = $pdo->query('SELECT DATABASE() AS name, @@port AS port, @@version AS version, @@datadir AS data_directory')->fetch(PDO::FETCH_ASSOC);
if ($identity['name'] !== 'dtc_testing' || (int) $identity['port'] !== 3307
    || realpath($identity['data_directory']) !== realpath(dirname(__DIR__, 4).'/tmp/finalization-mysql-20261217/data')) {
    throw new RuntimeException('Unexpected isolated test runtime.');
}
$record = [
    'utc' => gmdate('c'), 'identity' => $identity,
    'connections' => $pdo->query("SELECT ID, DB, COMMAND, TIME, STATE FROM information_schema.PROCESSLIST WHERE DB = 'dtc_testing'")->fetchAll(PDO::FETCH_ASSOC),
    'pending_metadata_locks' => $pdo->query("SELECT OBJECT_TYPE, OBJECT_SCHEMA, OBJECT_NAME, LOCK_TYPE, LOCK_STATUS, OWNER_THREAD_ID FROM performance_schema.metadata_locks WHERE OBJECT_SCHEMA = 'dtc_testing' AND LOCK_STATUS = 'PENDING'")->fetchAll(PDO::FETCH_ASSOC),
    'transactions' => $pdo->query('SELECT trx_id, trx_state, trx_started, trx_mysql_thread_id FROM information_schema.INNODB_TRX')->fetchAll(PDO::FETCH_ASSOC),
    'limitation' => 'Read-only point observation; SQL text and credentials excluded. Does not establish a universal cause for startup delays.',
];
$destination = __DIR__.'/roles-mysql-progress-observation.json';
if (file_exists($destination)) {
    throw new RuntimeException('Never overwrite evidence.');
}
file_put_contents($destination, json_encode($record, JSON_PRETTY_PRINT).PHP_EOL);
echo json_encode($record, JSON_PRETTY_PRINT), PHP_EOL;
