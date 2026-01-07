<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

try {
    // Pick a user/type with a balance
    $b = $db->query("SELECT user_id, type_id, balance FROM leave_balances LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$b) {
        echo "No leave_balances found to test. Create a balance first.\n";
        exit(1);
    }
    $user_id = $b['user_id'];
    $type_id = $b['type_id'];
    $current_balance = (float)$b['balance'];

    // Create an overdrawn leave (days > balance)
    $days = $current_balance + 1000;
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+'.ceil($days).' days'));
    $reason = 'Auto-test overdraw';

    $ins = $db->prepare("INSERT INTO leaves (user_id, type_id, start_date, end_date, days, reason, created_by) VALUES (:user_id, :type_id, :start, :end, :days, :reason, :created_by)");
    $ins->execute([':user_id'=>$user_id, ':type_id'=>$type_id, ':start'=>$start, ':end'=>$end, ':days'=>$days, ':reason'=>$reason, ':created_by'=>$user_id]);
    $leave_id = $db->lastInsertId();
    echo "Inserted test leave ID: $leave_id for user $user_id type $type_id days $days (balance $current_balance)\n";

    // Find a manager account to act as approver
    $mgr = $db->query("SELECT id, username FROM users WHERE role = 'manager' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$mgr) {
        $mgr = $db->query("SELECT id, username FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    }
    if (!$mgr) {
        echo "No manager or admin user found to act as approver.\n";
        exit(1);
    }
    $approver_id = $mgr['id'];
    echo "Using approver id: $approver_id ({$mgr['username']})\n";

    // Approval logic (replicate manager/leaves.php)
    $l = $db->prepare("SELECT user_id, type_id, days FROM leaves WHERE id = :id");
    $l->execute([':id'=>$leave_id]);
    $row = $l->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo "Leave not found.\n";
        exit(1);
    }
    $bal = $db->prepare("SELECT balance FROM leave_balances WHERE user_id = :user_id AND type_id = :type_id");
    $bal->execute([':user_id'=>$row['user_id'], ':type_id'=>$row['type_id']]);
    $current = 0.0;
    if ($bal->rowCount() > 0) {
        $brow = $bal->fetch(PDO::FETCH_ASSOC);
        $current = (float)$brow['balance'];
    }
    $new = $current - (float)$row['days'];
    if ($new < 0) {
        // Auto-reject
        $note = 'Auto-rejected due to insufficient balance';
        $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
        $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$approver_id, ':action'=>'rejected', ':note'=>$note]);
        $stmt = $db->prepare("UPDATE leaves SET status = 'rejected', decision_by = :decby, decision_at = NOW() WHERE id = :id");
        $stmt->execute([':decby'=>$approver_id, ':id'=>$leave_id]);
        echo "Result: leave auto-rejected due to insufficient balance.\n";
    } else {
        // Approve and deduct
        $stmt = $db->prepare("UPDATE leaves SET status = 'approved', decision_by = :decby, decision_at = NOW() WHERE id = :id");
        $stmt->execute([':decby'=>$approver_id, ':id'=>$leave_id]);
        $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
        $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$approver_id, ':action'=>'approved', ':note'=>null]);
        if ($bal->rowCount() > 0) {
            $upd = $db->prepare("UPDATE leave_balances SET balance = :balance WHERE user_id = :user_id AND type_id = :type_id");
            $upd->execute([':balance'=>$new, ':user_id'=>$row['user_id'], ':type_id'=>$row['type_id']]);
        } else {
            $insb = $db->prepare("INSERT INTO leave_balances (user_id, type_id, balance) VALUES (:user_id, :type_id, :balance)");
            $insb->execute([':user_id'=>$row['user_id'], ':type_id'=>$row['type_id'], ':balance'=>$new]);
        }
        // log
        $log = $db->prepare("INSERT INTO leave_balance_logs (user_id, type_id, old_balance, new_balance, change_type, reference_id, changed_by, note) VALUES (:user_id, :type_id, :old_balance, :new_balance, :change_type, :reference_id, :changed_by, :note)");
        $log->execute([
            ':user_id'=>$row['user_id'],
            ':type_id'=>$row['type_id'],
            ':old_balance'=>$current,
            ':new_balance'=>$new,
            ':change_type'=>'approval_deduction',
            ':reference_id'=>$leave_id,
            ':changed_by'=>$approver_id,
            ':note'=>null
        ]);
        echo "Result: leave approved and balance deducted from $current to $new.\n";
    }

    // Show approval entries and logs for this leave
    $appr = $db->prepare("SELECT * FROM leave_approvals WHERE leave_id = :id");
    $appr->execute([':id'=>$leave_id]);
    $ap = $appr->fetchAll(PDO::FETCH_ASSOC);
    echo "\nLeave Approvals for leave $leave_id:\n";
    foreach ($ap as $a) {
        echo json_encode($a) . "\n";
    }

    $logs = $db->prepare("SELECT * FROM leave_balance_logs WHERE reference_id = :id OR user_id = :user_id ORDER BY created_at DESC LIMIT 5");
    $logs->execute([':id'=>$leave_id, ':user_id'=>$user_id]);
    echo "\nRecent leave_balance_logs for user $user_id / leave $leave_id:\n";
    foreach ($logs->fetchAll(PDO::FETCH_ASSOC) as $l) {
        echo json_encode($l) . "\n";
    }

} catch (PDOException $e) {
    echo "DB error: " . $e->getMessage() . "\n";
}
