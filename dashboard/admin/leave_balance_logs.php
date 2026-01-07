<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}

$db = (new Database())->getConnection();

// Fetch logs (most recent first)
$logs = [];
try {
    $stmt = $db->query("SELECT l.*, u.username as changed_by_name, t.name as type_name, e.username as employee_name
        FROM leave_balance_logs l
        LEFT JOIN users u ON l.changed_by = u.id
        LEFT JOIN leave_types t ON l.type_id = t.id
        LEFT JOIN users e ON l.user_id = e.id
        ORDER BY l.created_at DESC LIMIT 200");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $logs = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leave Balance Logs</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Leave Balance Logs</h1>
        <?php if (isset($error)) echo '<div class="error">'.htmlspecialchars($error).'</div>'; ?>
        <table class="table">
            <tr>
                <th>ID</th>
                <th>Employee</th>
                <th>Type</th>
                <th>Old Balance</th>
                <th>New Balance</th>
                <th>Change Type</th>
                <th>Reference</th>
                <th>Changed By</th>
                <th>Note</th>
                <th>Timestamp</th>
            </tr>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td><?php echo htmlspecialchars($log['employee_name'] ?? $log['user_id']); ?></td>
                    <td><?php echo htmlspecialchars($log['type_name'] ?? $log['type_id']); ?></td>
                    <td><?php echo $log['old_balance']; ?></td>
                    <td><?php echo $log['new_balance']; ?></td>
                    <td><?php echo htmlspecialchars($log['change_type']); ?></td>
                    <td><?php echo $log['reference_id']; ?></td>
                    <td><?php echo htmlspecialchars($log['changed_by_name'] ?? $log['changed_by']); ?></td>
                    <td><?php echo htmlspecialchars($log['note']); ?></td>
                    <td><?php echo $log['created_at']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php if (empty($logs)): ?>
            <div>No log entries found.</div>
        <?php endif; ?>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
