<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = $pdo->query('SELECT @@version AS version, @@port AS port, @@datadir AS data_directory, @@server_uuid AS server_uuid')->fetch(PDO::FETCH_ASSOC);
$expected = realpath(__DIR__.'/../../../../tmp/finalization-mysql-20261217/data');
$actual = realpath($identity['data_directory']);
if (! $expected || $expected !== $actual || (int) $identity['port'] !== 3307 || ! str_starts_with($identity['version'], '8.4.')) {
    throw new RuntimeException('Refusing to initialize a database outside the isolated workspace MySQL 8.4 instance.');
}
$pdo->exec('CREATE DATABASE IF NOT EXISTS dtc_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE dtc_testing');
$identity['database'] = $pdo->query('SELECT DATABASE()')->fetchColumn();
$identity['tables_before_tests'] = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($identity, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES), PHP_EOL;
