<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

// Ensure CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Filters (GET)
$where = [];
$params = [];
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$userq = '';
$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';
if ($status !== '' && $status !== 'all') { $where[] = "e.status = :status"; $params[':status'] = $status; }
if ($from !== '') { $where[] = "e.created_at >= :from"; $params[':from'] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = "e.created_at <= :to"; $params[':to'] = $to . ' 23:59:59'; }
$sql = "SELECT e.*, u.username FROM expenses e LEFT JOIN users u ON e.user_id = u.id";
if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY e.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CSV export
if (isset($_GET['export']) && $_GET['export'] == '1') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="expenses_export.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','user_id','username','total','currency','status','created_at']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'],$r['user_id'],$r['username'],$r['total'],$r['currency'],$r['status'],$r['created_at']]);
    }
    fclose($out);
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>All Expenses (Admin)</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>All Expense Claims</h1>

        <form method="GET" style="margin-bottom:1rem;">
            <label>Status: <select name="status"><option value="all">All</option><option value="pending" <?php if($status=='pending') echo 'selected';?>>Pending</option><option value="approved" <?php if($status=='approved') echo 'selected';?>>Approved</option><option value="rejected" <?php if($status=='rejected') echo 'selected';?>>Rejected</option></select></label>
            <label>From: <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>"></label>
            <label>To: <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>"></label>
            <button type="submit" class="btn-primary">Filter</button>
            <button type="submit" name="export" value="1" class="btn-secondary">Export CSV</button>
        </form>

        <table class="table">
            <tr><th>ID</th><th>User</th><th>Total</th><th>Status</th><th>Created</th><th>Actions</th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><?php echo htmlspecialchars($r['username'] ?? 'N/A'); ?></td>
                    <td><?php echo $r['total'] . ' ' . htmlspecialchars($r['currency']); ?></td>
                    <td><?php echo $r['status']; ?></td>
                    <td><?php echo $r['created_at']; ?></td>
                    <td>
                        <a href="../manager/view_expense.php?id=<?php echo $r['id']; ?>" class="btn-link">View</a>
                        <?php if ($r['status'] === 'pending'): ?>
                            <form method="POST" action="../manager/expense_approvals.php" style="display:inline-block; margin-left:6px;">
                                <input type="hidden" name="expense_id" value="<?php echo $r['id']; ?>">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <button type="submit" class="btn-primary">Approve</button>
                            </form>
                            <form method="POST" action="../manager/expense_approvals.php" style="display:inline-block; margin-left:6px;">
                                <input type="hidden" name="expense_id" value="<?php echo $r['id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <button type="submit" class="btn-secondary">Reject</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
