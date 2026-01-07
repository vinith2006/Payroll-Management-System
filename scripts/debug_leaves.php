<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

echo "--- Recent Leaves (10) ---\n";
$stmt = $db->prepare("SELECT l.id, l.user_id, e.first_name, e.last_name, t.name as type_name, l.start_date, l.end_date, l.days, l.status, l.created_at FROM leaves l LEFT JOIN employees e ON l.user_id = e.user_id LEFT JOIN leave_types t ON l.type_id = t.id ORDER BY l.created_at DESC LIMIT 10");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo sprintf("ID:%d User:%d %s %s Type:%s Days:%s Status:%s Created:%s\n", $r['id'], $r['user_id'], $r['first_name'], $r['last_name'], $r['type_name'], $r['days'], $r['status'], $r['created_at']);
}

echo "\n--- Current Balances (for users seen above) ---\n";
$userIds = array_unique(array_map(function($r){return $r['user_id'];}, $rows));
if (count($userIds) === 0) {
    echo "No users with recent leaves found.\n";
} else {
    $in = implode(',', array_map('intval', $userIds));
    $bstmt = $db->query("SELECT lb.user_id, t.name as type_name, lb.balance FROM leave_balances lb LEFT JOIN leave_types t ON lb.type_id = t.id WHERE lb.user_id IN ($in)");
    $brows = $bstmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($brows as $b) {
        echo sprintf("User:%d Type:%s Balance:%s\n", $b['user_id'], $b['type_name'], $b['balance']);
    }
}

echo "\n--- Recent Leave Balance Logs (10) ---\n";
$lstmt = $db->prepare("SELECT l.id, l.user_id, l.type_id, lt.name as type_name, l.old_balance, l.new_balance, l.change_type, l.reference_id, l.changed_by, u.username as changer, l.note, l.created_at FROM leave_balance_logs l LEFT JOIN users u ON l.changed_by = u.id LEFT JOIN leave_types lt ON l.type_id = lt.id ORDER BY l.created_at DESC LIMIT 10");
$lstmt->execute();
$logs = $lstmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($logs as $log) {
    echo sprintf("ID:%d User:%d Type:%s Old:%s New:%s Type:%s Ref:%s By:%s Note:%s Time:%s\n", $log['id'], $log['user_id'], $log['type_name'] ?? $log['type_id'], $log['old_balance'], $log['new_balance'], $log['change_type'], $log['reference_id'], $log['changer'], $log['note'], $log['created_at']);
}

echo "\nDone.\n";
