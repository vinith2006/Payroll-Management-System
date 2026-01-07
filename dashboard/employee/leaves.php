<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'employee') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Apply leave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_leave'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } else {
        $type_id = $_POST['type_id'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $days = max(0, (strtotime($end) - strtotime($start)) / 86400 + 1);
    $reason = $_POST['reason'];

    $stmt = $db->prepare("INSERT INTO leaves (user_id, type_id, start_date, end_date, days, reason, created_by) VALUES (:user_id, :type_id, :start, :end, :days, :reason, :created_by)");
    $stmt->execute([':user_id'=>$user_id, ':type_id'=>$type_id, ':start'=>$start, ':end'=>$end, ':days'=>$days, ':reason'=>$reason, ':created_by'=>$user_id]);
    $success = 'Leave request submitted.';
    }
}

// Fetch types
// Load leave types (gracefully handle missing tables)
$setup_needed = false;
$setup_error = '';
try {
    $types = $db->query("SELECT * FROM leave_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $types = [];
    $setup_needed = true;
    $setup_error = $e->getMessage();
}
// Fetch per-user assignments (overrides) if table exists
$assignments = [];
if (!$setup_needed) {
    try {
        $aStmt = $db->prepare("SELECT type_id, accrual_per_month, max_balance FROM leave_assignments WHERE user_id = :user_id");
        $aStmt->execute([':user_id'=>$user_id]);
        foreach ($aStmt->fetchAll(PDO::FETCH_ASSOC) as $as) {
            $assignments[$as['type_id']] = $as;
        }
    } catch (PDOException $e) {
        // leave_assignments may not exist yet; that's fine
    }
}
// Fetch balances
$balances = [];
if (!$setup_needed) {
    $balStmt = $db->prepare("SELECT type_id, balance FROM leave_balances WHERE user_id = :user_id");
    $balStmt->execute([':user_id'=>$user_id]);
    foreach ($balStmt->fetchAll(PDO::FETCH_ASSOC) as $b) $balances[$b['type_id']] = $b['balance'];
}

// Fetch leaves
if (!$setup_needed) {
    $leaves = $db->prepare("SELECT l.*, t.name as type_name FROM leaves l JOIN leave_types t ON l.type_id = t.id WHERE l.user_id = :user_id ORDER BY l.created_at DESC");
    $leaves->execute([':user_id'=>$user_id]);
    $leaveRows = $leaves->fetchAll(PDO::FETCH_ASSOC);
} else {
    $leaveRows = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Leaves</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>My Leaves</h1>
        <?php if (isset($success)) echo '<div class="success">'.htmlspecialchars($success).'</div>'; ?>
        <section>
            <h2>Apply for Leave</h2>
                <?php if (!empty($setup_needed)): ?>
                    <div class="error">Leave module not yet initialized. Run the migration script: <code>php .\scripts\add_leave_tables.php</code> then create leave types in Admin &gt; Leave Types.</div>
                <?php endif; ?>
                <form method="POST" id="leaveForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <label>Type</label>
                    <select name="type_id" required>
                        <?php if (empty($types)): ?>
                            <option value="">-- No leave types configured --</option>
                        <?php else: ?>
                            <option value="">Select Type</option>
                            <?php foreach ($types as $t): ?>
                                    <?php
                                        $balanceDisplay = isset($balances[$t['id']]) ? $balances[$t['id']] : '0';
                                        $accrualDefault = isset($t['accrual_per_month']) ? $t['accrual_per_month'] : 0;
                                        $maxDefault = isset($t['max_balance']) ? $t['max_balance'] : 0;
                                        $accDisplay = $accrualDefault;
                                        $maxDisplay = $maxDefault;
                                        $overrideNote = '';
                                        if (isset($assignments[$t['id']])) {
                                            $as = $assignments[$t['id']];
                                            if ($as['accrual_per_month'] !== null) {
                                                $accDisplay = $as['accrual_per_month'];
                                                $overrideNote = ' (override)';
                                            }
                                            if ($as['max_balance'] !== null) {
                                                $maxDisplay = $as['max_balance'];
                                            }
                                        }
                                    ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?> (Balance: <?php echo $balanceDisplay; ?>) - Accrual: <?php echo $accDisplay; ?>/mo<?php echo $overrideNote; ?>, Max: <?php echo $maxDisplay; ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                <label>Start Date</label>
                <input type="date" name="start_date" required>
                <label>End Date</label>
                <input type="date" name="end_date" required>
                <label>Reason</label>
                <textarea name="reason"></textarea>
                <button type="submit" name="apply_leave" class="btn-primary">Submit</button>
            </form>
        </section>

        <section>
            <h2>My Requests</h2>
            <table class="table">
                <tr><th>ID</th><th>Type</th><th>Start</th><th>End</th><th>Days</th><th>Status</th></tr>
                <?php foreach ($leaveRows as $r): ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['type_name']); ?></td>
                        <td><?php echo $r['start_date']; ?></td>
                        <td><?php echo $r['end_date']; ?></td>
                        <td><?php echo $r['days']; ?></td>
                        <td><?php echo $r['status']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
