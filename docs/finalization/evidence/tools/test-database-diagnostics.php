<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=dtc_testing', 'root', '');
assert($pdo->query('SELECT DATABASE()')->fetchColumn() === 'dtc_testing');
$pdo->exec('SET SESSION TRANSACTION READ ONLY');
echo json_encode([
    'connections' => $pdo->query("SELECT ID,COMMAND,TIME,STATE,SUBSTRING_INDEX(INFO,' ',1) AS statement_type FROM information_schema.PROCESSLIST WHERE DB='dtc_testing'")->fetchAll(PDO::FETCH_ASSOC),
    'transactions' => $pdo->query("SELECT trx_state,trx_started,trx_mysql_thread_id,trx_tables_locked,trx_rows_locked FROM information_schema.INNODB_TRX")->fetchAll(PDO::FETCH_ASSOC),
], JSON_PRETTY_PRINT);
