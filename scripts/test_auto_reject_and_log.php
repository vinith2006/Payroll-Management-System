<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

// Find a user and type with a balance
$b = $db->query("SELECT user_id, type_id, balance FROM leave_balances LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$b) {
    echo "No leave_balances found to test.\n";
    exit(1);
}
$user_id = $b['user_id'];
$type_id = $b['type_id'];
$current_balance = (float)$b['balance'];

// Insert an overdrawn leave
$days = $current_balance + 5000;
$start = date('Y-m-d');
$end = date('Y-m-d', strtotime('+'.ceil($days).' days'));
$ins = $db->prepare("INSERT INTO leaves (user_id, type_id, start_date, end_date, days, reason, created_by) VALUES (:user_id, :type_id, :start, :end, :days, :reason, :created_by)");
$ins->execute([':user_id'=>$user_id, ':type_id'=>$type_id, ':start'=>$start, ':end'=>$end, ':days'=>$days, ':reason'=>'test auto-reject logging', ':created_by'=>$user_id]);
$leave_id = $db->lastInsertId();

// Choose manager
$mgr = $db->query("SELECT id FROM users WHERE role='manager' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$mgr) $mgr = $db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$approver_id = $mgr ? $mgr['id'] : 1;

// Simulate manager approval attempt and log auto-reject
$l = $db->prepare("SELECT user_id, type_id, days FROM leaves WHERE id = :id");
$l->execute([':id'=>$leave_id]);
$row = $l->fetch(PDO::FETCH_ASSOC);
$bal = $db->prepare("SELECT balance FROM leave_balances WHERE user_id = :user_id AND type_id = :type_id");
$bal->execute([':user_id'=>$row['user_id'], ':type_id'=>$row['type_id']]);
$current = 0.0;
if ($bal->rowCount() > 0) {
    $current = (float)$bal->fetch(PDO::FETCH_ASSOC)['balance'];
}
$new = $current - (float)$row['days'];
if ($new < 0) {
    $note = 'Auto-rejected due to insufficient balance';
    $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
    $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$approver_id, ':action'=>'rejected', ':note'=>$note]);
    $stmt = $db->prepare("UPDATE leaves SET status = 'rejected', decision_by = :decby, decision_at = NOW() WHERE id = :id");
    $stmt->execute([':decby'=>$approver_id, ':id'=>$leave_id]);
    // insert into leave_balance_logs to match manager behavior
    $log = $db->prepare("INSERT INTO leave_balance_logs (user_id, type_id, old_balance, new_balance, change_type, reference_id, changed_by, note) VALUES (:user_id, :type_id, :old_balance, :new_balance, :change_type, :reference_id, :changed_by, :note)");
    $log->execute([
        ':user_id'=>$row['user_id'],
        ':type_id'=>$row['type_id'],
        ':old_balance'=>$current,
        ':new_balance'=>$current,
        ':change_type'=>'auto_reject',
        ':reference_id'=>$leave_id,
        ':changed_by'=>$approver_id,
        ':note'=>$note
    ]);
    echo "Auto-rejected leave $leave_id and logged auto_reject.\n";
} else {
    echo "Unexpected: test leave not overdrawn.\n";
}

// Show latest logs for this leave
$logs = $db->prepare("SELECT * FROM leave_balance_logs WHERE reference_id = :ref OR user_id = :uid ORDER BY created_at DESC LIMIT 5");
$logs->execute([':ref'=>$leave_id, ':uid'=>$user_id]);
foreach ($logs->fetchAll(PDO::FETCH_ASSOC) as $l) {
    echo json_encode($l) . "\n";
}
