<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
// Allow manager and admin to view employee history
if (!in_array($_SESSION['role'], ['manager','admin'])) {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}

$db = (new Database())->getConnection();

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    echo "Invalid user id.";
    exit();
}
$user_id = (int)$_GET['user_id'];

// Fetch employee info
$empStmt = $db->prepare("SELECT e.*, u.username FROM employees e LEFT JOIN users u ON e.user_id = u.id WHERE e.user_id = :user_id");
$empStmt->execute([':user_id'=>$user_id]);
$emp = $empStmt->fetch(PDO::FETCH_ASSOC);
if (!$emp) {
    echo "Employee not found.";
    exit();
}

// Fetch balances
$balStmt = $db->prepare("SELECT lb.type_id, t.name AS type_name, lb.balance FROM leave_balances lb LEFT JOIN leave_types t ON lb.type_id = t.id WHERE lb.user_id = :user_id");
$balStmt->execute([':user_id'=>$user_id]);
$balances = $balStmt->fetchAll(PDO::FETCH_ASSOC);

// Filters and pagination
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
$startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build WHERE clause
$where = ['l.user_id = :user_id'];
$params = [':user_id' => $user_id];
if ($statusFilter !== '' && $statusFilter !== 'all') {
    $where[] = 'l.status = :status';
    $params[':status'] = $statusFilter;
}
if ($startDate !== '') {
    $where[] = 'l.created_at >= :start_date';
    $params[':start_date'] = $startDate . ' 00:00:00';
}
if ($endDate !== '') {
    $where[] = 'l.created_at <= :end_date';
    $params[':end_date'] = $endDate . ' 23:59:59';
}
$whereSql = implode(' AND ', $where);

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) as cnt FROM leaves l WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// Fetch leaves with pagination
$leavesSql = "SELECT l.*, t.name as type_name FROM leaves l LEFT JOIN leave_types t ON l.type_id = t.id WHERE $whereSql ORDER BY l.created_at DESC LIMIT :offset, :limit";
$leavesStmt = $db->prepare($leavesSql);
foreach ($params as $k => $v) $leavesStmt->bindValue($k, $v);
$leavesStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$leavesStmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$leavesStmt->execute();
$leaves = $leavesStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch approvals for these leaves and resolve approver usernames
$approvalsMap = [];
$leaveIds = array_column($leaves, 'id');
if (!empty($leaveIds)) {
    $in = implode(',', array_map('intval', $leaveIds));
    $apprSql = "SELECT la.*, u.username FROM leave_approvals la LEFT JOIN users u ON la.approver_id = u.id WHERE la.leave_id IN ($in) ORDER BY la.created_at ASC";
    $apprStmt = $db->query($apprSql);
    foreach ($apprStmt->fetchAll(PDO::FETCH_ASSOC) as $ap) {
        $lid = $ap['leave_id'];
        if (!isset($approvalsMap[$lid])) $approvalsMap[$lid] = [];
        $approvalsMap[$lid][] = [
            'by' => $ap['username'] ? $ap['username'] : $ap['approver_id'],
            'action' => $ap['action'],
            'note' => $ap['note'],
            'at' => $ap['created_at']
        ];
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Employee Leave History - <?php echo htmlspecialchars($emp['first_name'].' '.$emp['last_name']); ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Leave History for <?php echo htmlspecialchars($emp['first_name'].' '.$emp['last_name']); ?> (<?php echo htmlspecialchars($emp['username']); ?>)</h1>

        <nav style="margin-bottom:12px;">
            <a href="leaves.php">&larr; Back to Pending</a> |
            <a href="employee_leaves.php?user_id=<?php echo $user_id; ?>">Refresh</a>
        </nav>

        <section>
            <h2>Balances</h2>
            <?php if (empty($balances)): ?>
                <div>No balances found.</div>
            <?php else: ?>
                <table class="table"><tr><th>Type</th><th>Balance</th></tr>
                <?php foreach ($balances as $b): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['type_name']); ?></td>
                        <td><?php echo $b['balance']; ?></td>
                    </tr>
                <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </section>

        <section>
            <h2>Leaves</h2>
            <form method="GET" style="margin-bottom:10px;">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <label>Status:</label>
                <select name="status">
                    <option value="all">All</option>
                    <option value="pending" <?php echo ($statusFilter=='pending')?'selected':''; ?>>Pending</option>
                    <option value="approved" <?php echo ($statusFilter=='approved')?'selected':''; ?>>Approved</option>
                    <option value="rejected" <?php echo ($statusFilter=='rejected')?'selected':''; ?>>Rejected</option>
                    <option value="cancelled" <?php echo ($statusFilter=='cancelled')?'selected':''; ?>>Cancelled</option>
                </select>
                <label>From:</label>
                <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
                <label>To:</label>
                <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
                <button type="submit" class="btn-primary">Filter</button>
            </form>

            <table class="table">
                <tr><th>ID</th><th>Type</th><th>Start</th><th>End</th><th>Days</th><th>Status</th><th>Approvals</th><th>Note</th><th>Created</th></tr>
                <?php foreach ($leaves as $l): ?>
                    <tr>
                        <td><?php echo $l['id']; ?></td>
                        <td><?php echo htmlspecialchars($l['type_name']); ?></td>
                        <td><?php echo $l['start_date']; ?></td>
                        <td><?php echo $l['end_date']; ?></td>
                        <td><?php echo $l['days']; ?></td>
                        <td><?php echo $l['status']; ?></td>
                        <td>
                            <?php
                                $apprs = isset($approvalsMap[$l['id']]) ? $approvalsMap[$l['id']] : [];
                                if (empty($apprs)) {
                                    echo '-';
                                } else {
                                    foreach ($apprs as $ap) {
                                        echo htmlspecialchars($ap['by']) . ' &mdash; ' . htmlspecialchars($ap['action']) . ' (' . htmlspecialchars($ap['at']) . ')';
                                        if (!empty($ap['note'])) echo '<br><small>' . htmlspecialchars($ap['note']) . '</small>';
                                        echo '<br>';
                                    }
                                }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($l['reason']); ?></td>
                        <td><?php echo $l['created_at']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <?php
                $totalPages = max(1, ceil($total / $perPage));
                if ($totalPages > 1):
            ?>
                <div style="margin-top:10px;">
                    <?php if ($page > 1): ?>
                        <a href="?user_id=<?php echo $user_id; ?>&status=<?php echo urlencode($statusFilter); ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&page=<?php echo $page-1; ?>">&larr; Prev</a>
                    <?php endif; ?>
                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?user_id=<?php echo $user_id; ?>&status=<?php echo urlencode($statusFilter); ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&page=<?php echo $page+1; ?>">Next &rarr;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </section>

    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
