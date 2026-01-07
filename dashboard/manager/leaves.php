<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'manager') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['leave_id'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $msg = 'Invalid request (CSRF).';
    } else {
        $action = $_POST['action'];
        $leave_id = (int)$_POST['leave_id'];
    if (in_array($action, ['approve','reject'])) {
        $status = $action === 'approve' ? 'approved' : 'rejected';

        // If approving, ensure sufficient balance (prevent negative)
        if ($status === 'approved') {
            $l = $db->prepare("SELECT user_id, type_id, days FROM leaves WHERE id = :id");
            $l->execute([':id'=>$leave_id]);
            $row = $l->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $bal = $db->prepare("SELECT balance FROM leave_balances WHERE user_id = :user_id AND type_id = :type_id");
                $bal->execute([':user_id'=>$row['user_id'], ':type_id'=>$row['type_id']]);
                $current = 0;
                if ($bal->rowCount() > 0) {
                    $b = $bal->fetch(PDO::FETCH_ASSOC);
                    $current = (float)$b['balance'];
                }
                $new = $current - (float)$row['days'];
                if ($new < 0) {
                    $msg = 'Cannot approve: insufficient balance for this leave type.';
                    // don't proceed with approval
                    $insNote = isset($_POST['note']) ? $_POST['note'] : null;
                    $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
                    $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$_SESSION['user_id'], ':action'=>'rejected', ':note'=>'Auto-rejected due to insufficient balance'.($insNote?': '.$insNote:'')]);
                    // set leave status to rejected
                    $stmt = $db->prepare("UPDATE leaves SET status = 'rejected', decision_by = :decby, decision_at = NOW() WHERE id = :id");
                    $stmt->execute([':decby'=>$_SESSION['user_id'], ':id'=>$leave_id]);
                        // Log the auto-rejection for audit
                        try {
                            $log = $db->prepare("INSERT INTO leave_balance_logs (user_id, type_id, old_balance, new_balance, change_type, reference_id, changed_by, note) VALUES (:user_id, :type_id, :old_balance, :new_balance, :change_type, :reference_id, :changed_by, :note)");
                            $log->execute([
                                ':user_id'=>$row['user_id'],
                                ':type_id'=>$row['type_id'],
                                ':old_balance'=>$current,
                                ':new_balance'=>$current,
                                ':change_type'=>'auto_reject',
                                ':reference_id'=>$leave_id,
                                ':changed_by'=>$_SESSION['user_id'],
                                ':note'=>'Auto-rejected due to insufficient balance'.($insNote?': '.$insNote:'')
                            ]);
                        } catch (PDOException $e) {
                            // logging failure should not block the flow
                        }
                    // stop here
                    // refresh pendingRows later
                } else {
                    // sufficient balance: perform approval and deduct, and log change
                    $stmt = $db->prepare("UPDATE leaves SET status = :status, decision_by = :decby, decision_at = NOW() WHERE id = :id");
                    $stmt->execute([':status'=>$status, ':decby'=>$_SESSION['user_id'], ':id'=>$leave_id]);
                    $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
                    $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$_SESSION['user_id'], ':action'=>$status, ':note'=>isset($_POST['note'])?$_POST['note']:null]);

                    // deduct balance
                    if ($bal->rowCount() > 0) {
                        $upd = $db->prepare("UPDATE leave_balances SET balance = :balance WHERE user_id = :user_id AND type_id = :type_id");
                        $upd->execute([':balance'=>$new, ':user_id'=>$row['user_id'], ':type_id'=>$row['type_id']]);
                    } else {
                        // insert balance record with new value
                        $ins = $db->prepare("INSERT INTO leave_balances (user_id, type_id, balance) VALUES (:user_id, :type_id, :balance)");
                        $ins->execute([':user_id'=>$row['user_id'], ':type_id'=>$row['type_id'], ':balance'=>$new]);
                    }

                    // Insert into leave_balance_logs
                    $log = $db->prepare("INSERT INTO leave_balance_logs (user_id, type_id, old_balance, new_balance, change_type, reference_id, changed_by, note) VALUES (:user_id, :type_id, :old_balance, :new_balance, :change_type, :reference_id, :changed_by, :note)");
                    $log->execute([
                        ':user_id'=>$row['user_id'],
                        ':type_id'=>$row['type_id'],
                        ':old_balance'=>$current,
                        ':new_balance'=>$new,
                        ':change_type'=>'approval_deduction',
                        ':reference_id'=>$leave_id,
                        ':changed_by'=>$_SESSION['user_id'],
                        ':note'=>isset($_POST['note'])?$_POST['note']:null
                    ]);

                    $msg = 'Action recorded.';
                }
            } else {
                $msg = 'Leave record not found.';
            }
        } else {
            // rejection path
            $stmt = $db->prepare("UPDATE leaves SET status = :status, decision_by = :decby, decision_at = NOW() WHERE id = :id");
            $stmt->execute([':status'=>$status, ':decby'=>$_SESSION['user_id'], ':id'=>$leave_id]);
            $stmt2 = $db->prepare("INSERT INTO leave_approvals (leave_id, approver_id, action, note) VALUES (:leave_id, :approver_id, :action, :note)");
            $stmt2->execute([':leave_id'=>$leave_id, ':approver_id'=>$_SESSION['user_id'], ':action'=>$status, ':note'=>isset($_POST['note'])?$_POST['note']:null]);
            $msg = 'Action recorded.';
        }
    }
    }
}

// Fetch pending leaves (handle missing tables)
$pendingRows = [];
try {
    $pending = $db->query("SELECT l.*, t.name as type_name, e.first_name, e.last_name FROM leaves l JOIN leave_types t ON l.type_id=t.id JOIN employees e ON l.user_id = e.user_id WHERE l.status = 'pending' ORDER BY l.created_at ASC");
    $pendingRows = $pending->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pendingRows = [];
    $setup_error = $e->getMessage();
    $setup_needed = true;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leave Approvals</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Pending Leave Requests</h1>
        <?php if (isset($msg)) echo '<div class="success">'.htmlspecialchars($msg).'</div>'; ?>
        <table class="table">
            <tr><th>ID</th><th>Employee</th><th>Type</th><th>Range</th><th>Days</th><th>Reason</th><th>Actions</th></tr>
            <?php foreach ($pendingRows as $r): ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['type_name']); ?></td>
                    <td><?php echo $r['start_date'] . ' - ' . $r['end_date']; ?></td>
                    <td><?php echo $r['days']; ?></td>
                    <td><?php echo htmlspecialchars($r['reason']); ?></td>
                    <td>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="leave_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn-primary">Approve</button>
                        </form>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="leave_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn-secondary">Reject</button>
                        </form>
                        <a href="employee_leaves.php?user_id=<?php echo $r['user_id']; ?>" class="btn-link" style="margin-left:8px;">View History</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
