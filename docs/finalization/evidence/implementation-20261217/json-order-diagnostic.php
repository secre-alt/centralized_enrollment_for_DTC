<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=dtc_testing', 'root', '');
$before = ['b' => false, 'a' => 1, 'program_ids' => [2, 1]];
$q = $pdo->prepare("SELECT JSON_EXTRACT(?, '$')");
$q->execute([json_encode($before, JSON_THROW_ON_ERROR)]);
$after = json_decode($q->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
$expected = $before; $actual = $after; ksort($expected); ksort($actual);
if ($before === $after || $expected !== $actual || $after['program_ids'] !== [2, 1]) {
    throw new RuntimeException('JSON normalization diagnostic did not preserve the expected strict values and list order.');
}
echo json_encode(['engine' => $pdo->query('SELECT VERSION()')->fetchColumn(), 'before' => $before, 'after' => $after, 'strict_values_and_list_order_preserved' => true, 'object_key_order_changed' => true], JSON_PRETTY_PRINT), PHP_EOL;
