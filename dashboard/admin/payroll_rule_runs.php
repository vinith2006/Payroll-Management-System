<?php

require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$filter_month = !empty($_GET['month']) ? $_GET['month'] : '';
$filter_pid = !empty($_GET['payroll_id']) ? trim($_GET['payroll_id']) : '';

$params = [];
$where = [];
if ($filter_month !== '') {
    $where[] = 'p.month = :month';
    $params[':month'] = $filter_month;
}
if ($filter_pid !== '') {
    $where[] = 'prr.payroll_id = :pid';
    $params[':pid'] = $filter_pid;
}

$sql = 'SELECT prr.*, p.month as payroll_month, e.first_name, e.last_name FROM payroll_rule_runs prr LEFT JOIN payroll p ON prr.payroll_id = p.id LEFT JOIN employees e ON prr.employee_id = e.id';
if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY prr.run_at DESC LIMIT 500';

$stmt = $db->prepare($sql);
foreach ($params as $k=>$v) { $stmt->bindValue($k,$v); }
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch available months from payroll table to populate selector
$months = $db->query("SELECT DISTINCT month FROM payroll ORDER BY month DESC")->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Rule Runs - Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        pre.json { background:#f6f8fa;padding:0.5rem;border-radius:4px;max-width:680px;overflow:auto; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>Payroll Rule Runs Audit</h1>

            <form method="GET" style="margin-bottom:1rem;display:flex;gap:0.5rem;align-items:center;">
                <label style="margin:0;">Month</label>
                <?php if (!empty($months)): ?>
                    <select name="month">
                        <?php foreach ($months as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>" <?php if($m===$filter_month) echo 'selected'; ?>><?php echo htmlspecialchars(date('F Y', strtotime($m.'-01'))); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input type="month" name="month" value="<?php echo htmlspecialchars($filter_month ?: date('Y-m')); ?>">
                <?php endif; ?>
                <label style="margin:0;">Payroll ID</label>
                <input type="text" name="payroll_id" value="<?php echo htmlspecialchars($filter_pid); ?>" placeholder="optional">
                <button type="submit" class="btn-primary">Filter</button>
                <a href="payroll_rule_runs.php" class="btn-secondary" style="margin-left:0.5rem;">Clear</a>
            </form>

            <?php if (empty($rows)): ?>
                <div class="info">No rule run entries found for the selected filters.
                    <?php if (!empty($months)): ?> Try selecting a different month (e.g. <?php echo htmlspecialchars($months[0]); ?>).
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payroll ID</th>
                            <th>Employee</th>
                            <th>Payroll Month</th>
                            <th>Rule ID</th>
                            <th>Rule Name</th>
                            <th>Result</th>
                            <th>Run By</th>
                            <th>Run At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['payroll_id']); ?></td>
                            <td><?php echo htmlspecialchars(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')); ?></td>
                            <td><?php echo $r['payroll_month'] ? date('F Y', strtotime($r['payroll_month'].'-01')) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($r['rule_id']); ?></td>
                            <td><?php echo htmlspecialchars($r['rule_name']); ?></td>
                            <td style="max-width:700px;">
                                <?php $decoded = json_decode($r['result_json'], true); ?>
                                <?php if (json_last_error() === JSON_ERROR_NONE): ?>
                                    <pre class="json"><?php echo htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT)); ?></pre>
                                <?php else: ?>
                                    <pre class="json"><?php echo htmlspecialchars($r['result_json']); ?></pre>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($r['run_by']); ?></td>
                            <td><?php echo htmlspecialchars($r['run_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

        </main>
    </div>
    <?php include '../../includes/footer.php'; ?>
</body>
</html>
