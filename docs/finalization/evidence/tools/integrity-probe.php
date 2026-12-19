<?php
// Aggregate checks only. No row identities, proof paths, or secret values are emitted.
$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$pdo->exec('SET SESSION TRANSACTION READ ONLY');
$pdo->beginTransaction();
$queries = [
    'orphan_enrollment_users' => 'SELECT COUNT(*) FROM enrollments e LEFT JOIN users u ON u.id=e.user_id WHERE u.id IS NULL',
    'orphan_payment_enrollments' => 'SELECT COUNT(*) FROM payments p LEFT JOIN enrollments e ON e.id=p.enrollment_id WHERE e.id IS NULL',
    'orphan_offering_assignments' => 'SELECT COUNT(*) FROM enrollment_subject_offerings a LEFT JOIN class_schedules s ON s.id=a.class_schedule_id LEFT JOIN enrollments e ON e.id=a.enrollment_id WHERE s.id IS NULL OR e.id IS NULL',
    'verified_collections_without_verification_date' => "SELECT COUNT(*) FROM payments WHERE status='verified' AND amount>0 AND verified_at IS NULL",
    'confirmed_refunds_missing_audit_fields' => "SELECT COUNT(*) FROM payments WHERE refund_status='refunded' AND (refunded_at IS NULL OR refunded_by IS NULL OR refund_reference IS NULL OR refund_reference='')",
    'confirmed_refunds_exceeding_original_collection' => "SELECT COUNT(*) FROM payments WHERE refund_status='refunded' AND refund_amount>amount",
    'assigned_offerings_exceeding_capacity' => "SELECT COUNT(*) FROM (SELECT s.id FROM class_schedules s JOIN enrollment_subject_offerings a ON a.class_schedule_id=s.id JOIN enrollments e ON e.id=a.enrollment_id AND e.status IN ('pending','approved') WHERE s.capacity>0 GROUP BY s.id,s.capacity HAVING COUNT(*)>s.capacity) x",
    'assigned_offerings_with_unknown_capacity' => "SELECT COUNT(DISTINCT s.id) FROM class_schedules s JOIN enrollment_subject_offerings a ON a.class_schedule_id=s.id JOIN enrollments e ON e.id=a.enrollment_id AND e.status IN ('pending','approved') WHERE s.capacity IS NULL OR s.capacity=0",
    'active_enrollments_with_no_assignments' => "SELECT COUNT(*) FROM enrollments e WHERE e.status IN ('pending','approved') AND NOT EXISTS (SELECT 1 FROM enrollment_subject_offerings a WHERE a.enrollment_id=e.id)",
];
$results = ['database' => $pdo->query('SELECT DATABASE()')->fetchColumn(), 'checks' => []];
foreach ($queries as $name => $sql) {
    $start = microtime(true);
    try {
        $results['checks'][$name] = ['count' => (int) $pdo->query($sql)->fetchColumn(), 'ms' => round((microtime(true) - $start) * 1000, 2)];
    } catch (Throwable $e) {
        $results['checks'][$name] = ['error' => get_class($e)];
    }
}
$results['unassigned_active_groups'] = $pdo->query("SELECT status,is_paid,requires_section_assignment,COUNT(*) AS count FROM enrollments e WHERE status IN ('pending','approved') AND NOT EXISTS (SELECT 1 FROM enrollment_subject_offerings a WHERE a.enrollment_id=e.id) GROUP BY status,is_paid,requires_section_assignment")->fetchAll(PDO::FETCH_ASSOC);
$results['unassigned_by_term'] = $pdo->query("SELECT school_year,semester,status,COUNT(*) AS count,SUM(CASE WHEN JSON_LENGTH(subject_ids)>0 THEN 1 ELSE 0 END) AS with_curriculum_subjects FROM enrollments e WHERE status IN ('pending','approved') AND NOT EXISTS (SELECT 1 FROM enrollment_subject_offerings a WHERE a.enrollment_id=e.id) GROUP BY school_year,semester,status ORDER BY school_year,semester,status")->fetchAll(PDO::FETCH_ASSOC);
$results['configured_academic_term'] = $pdo->query("SELECT `key`,`value` FROM settings WHERE `key` IN ('current_school_year','current_semester')")->fetchAll(PDO::FETCH_ASSOC);
try {
    $pdo->query('SELECT next_attempt_at FROM admission_deliveries LIMIT 0');
    $results['admission_retry_column'] = 'present';
} catch (PDOException $e) {
    $results['admission_retry_column'] = ['sqlstate' => $e->errorInfo[0], 'driver_code' => $e->errorInfo[1]];
}
$results['security_settings'] = $pdo->query("SELECT `key`,`value` FROM settings WHERE `key` IN ('min_password_length','require_special_chars','session_timeout','max_login_attempts')")->fetchAll(PDO::FETCH_ASSOC);
$pdo->rollBack();
echo json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
