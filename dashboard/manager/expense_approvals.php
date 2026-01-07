<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if (!in_array($_SESSION['role'], ['manager','admin'])) {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

// Ensure CSRF token for manager actions
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Approve/reject with CSRF and pending-state check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['expense_id'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $msg = 'Invalid request (CSRF).';
    } else {
        $action = $_POST['action'];
        $expense_id = (int)$_POST['expense_id'];
        $note = isset($_POST['note']) ? trim($_POST['note']) : null;
        if (in_array($action, ['approve','reject'])) {
            $status = $action === 'approve' ? 'approved' : 'rejected';
            // Ensure expense is still pending
            $cur = $db->prepare("SELECT status FROM expenses WHERE id = :id");
            $cur->execute([':id'=>$expense_id]);
            $row = $cur->fetch(PDO::FETCH_ASSOC);
            if ($row && $row['status'] === 'pending') {
                $stmt = $db->prepare("UPDATE expenses SET status = :status WHERE id = :id");
                $stmt->execute([':status'=>$status, ':id'=>$expense_id]);
                $stmt2 = $db->prepare("INSERT INTO expense_approvals (expense_id, approver_id, action, note) VALUES (:expense_id, :approver_id, :action, :note)");
                $stmt2->execute([':expense_id'=>$expense_id, ':approver_id'=>$_SESSION['user_id'], ':action'=>$status, ':note'=>$note]);
                $msg = 'Action recorded.';
            } else {
                $msg = 'Expense is no longer pending.';
            }
        }
    }
}

// Fetch pending expenses
$rows = $db->query("SELECT e.*, u.username, (SELECT COUNT(*) FROM expense_attachments a WHERE a.expense_id = e.id) as attachments_count FROM expenses e JOIN users u ON e.user_id = u.id WHERE e.status = 'pending' ORDER BY e.created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Expense Approvals</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Pending Expense Claims</h1>
        <?php if (isset($msg)) echo '<div class="success">'.htmlspecialchars($msg).'</div>'; ?>
        <table class="table">
            <tr><th>ID</th><th>Employee</th><th>Total</th><th>Attachments</th><th>Created</th><th>Actions</th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td><?php echo $r['total'] . ' ' . htmlspecialchars($r['currency']); ?></td>
                    <td><?php echo $r['attachments_count']; ?></td>
                    <td><?php echo $r['created_at']; ?></td>
                    <td>
                        <a href="view_expense.php?id=<?php echo $r['id']; ?>" class="btn-link">View</a>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="expense_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" class="btn-primary">Approve</button>
                        </form>
                        <form method="POST" style="display:inline-block">
                            <input type="hidden" name="expense_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" class="btn-secondary">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
