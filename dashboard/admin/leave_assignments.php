<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Handle assignment create/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['type_id'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $msg = 'Invalid request (CSRF).';
    } else {
        $user_id = intval($_POST['user_id']);
        $type_id = intval($_POST['type_id']);
    $accrual = isset($_POST['accrual_per_month']) && $_POST['accrual_per_month'] !== '' ? floatval($_POST['accrual_per_month']) : null;
    $max = isset($_POST['max_balance']) && $_POST['max_balance'] !== '' ? floatval($_POST['max_balance']) : null;

    // Upsert
    $stmt = $db->prepare("INSERT INTO leave_assignments (user_id, type_id, accrual_per_month, max_balance)
        VALUES (:user_id, :type_id, :accrual, :max)
        ON DUPLICATE KEY UPDATE accrual_per_month = VALUES(accrual_per_month), max_balance = VALUES(max_balance)");
        $stmt->execute([':user_id'=>$user_id, ':type_id'=>$type_id, ':accrual'=>$accrual, ':max'=>$max]);
        $msg = 'Assignment saved.';
    }
}

// Manual balance adjust
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_user']) && isset($_POST['adjust_type'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $msg = 'Invalid request (CSRF).';
    } else {
        $u = intval($_POST['adjust_user']);
        $t = intval($_POST['adjust_type']);
    $bal = floatval($_POST['balance']);
    $check = $db->prepare("SELECT balance FROM leave_balances WHERE user_id = :user_id AND type_id = :type_id");
    $check->execute([':user_id'=>$u, ':type_id'=>$t]);
    $old_balance = 0.0;
    if ($check->rowCount() > 0) {
        $old_balance = (float)$check->fetch(PDO::FETCH_ASSOC)['balance'];
        $db->prepare("UPDATE leave_balances SET balance = :balance WHERE user_id = :user_id AND type_id = :type_id")->execute([':balance'=>$bal, ':user_id'=>$u, ':type_id'=>$t]);
    } else {
        $old_balance = 0.0;
        $db->prepare("INSERT INTO leave_balances (user_id, type_id, balance) VALUES (:user_id, :type_id, :balance)")->execute([':user_id'=>$u, ':type_id'=>$t, ':balance'=>$bal]);
    }
    // insert audit log with correct old/new values
    $log = $db->prepare("INSERT INTO leave_balance_logs (user_id, type_id, old_balance, new_balance, change_type, reference_id, changed_by, note) VALUES (:user_id, :type_id, :old_balance, :new_balance, :change_type, :reference_id, :changed_by, :note)");
        $log->execute([
        ':user_id'=>$u,
        ':type_id'=>$t,
        ':old_balance'=>$old_balance,
        ':new_balance'=>$bal,
        ':change_type'=>'manual_adjust',
        ':reference_id'=>null,
        ':changed_by'=>$_SESSION['user_id'],
        ':note'=>isset($_POST['note'])?$_POST['note']:null
    ]);
    $msg = 'Balance updated and logged.';
    }
}

$employees = $db->query("SELECT id, user_id, first_name, last_name FROM employees ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_ASSOC);
$types = [];
try {
    $types = $db->query("SELECT * FROM leave_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $types = [];
}

$assignments = $db->query("SELECT la.*, e.first_name, e.last_name, t.name as type_name FROM leave_assignments la JOIN employees e ON la.user_id = e.user_id JOIN leave_types t ON la.type_id = t.id ORDER BY e.first_name, t.name")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leave Assignments</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Leave Assignments (Per-Employee)</h1>
        <?php if (isset($msg)) echo '<div class="success">'.htmlspecialchars($msg).'</div>'; ?>
        <?php if (empty($types)): ?>
            <div class="error">No leave types defined. Add types first in Leave Types.</div>
        <?php else: ?>
        <section>
            <h2>Assign / Override</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <label>Employee</label>
                <select name="user_id" required>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?php echo $emp['user_id']; ?>"><?php echo htmlspecialchars($emp['first_name'].' '.$emp['last_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Type</label>
                <select name="type_id" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Accrual per month (leave empty to use default)</label>
                <input type="number" step="0.01" name="accrual_per_month">
                <label>Max balance (leave empty to use default)</label>
                <input type="number" step="0.01" name="max_balance">
                <button class="btn-primary" type="submit">Save Assignment</button>
            </form>
        </section>

        <section>
            <h2>Manual Balance Adjust</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <label>Employee</label>
                <select name="adjust_user" required>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?php echo $emp['user_id']; ?>"><?php echo htmlspecialchars($emp['first_name'].' '.$emp['last_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Type</label>
                <select name="adjust_type" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Balance</label>
                <input type="number" step="0.01" name="balance" required>
                <button class="btn-primary" type="submit">Update Balance</button>
            </form>
        </section>

        <section>
            <h2>Existing Assignments</h2>
            <table class="table">
                <tr><th>Employee</th><th>Type</th><th>Accrual/month</th><th>Max</th><th>Assigned At</th></tr>
                <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($a['first_name'].' '.$a['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($a['type_name']); ?></td>
                        <td><?php echo $a['accrual_per_month'] !== null ? $a['accrual_per_month'] : '(default)'; ?></td>
                        <td><?php echo $a['max_balance'] !== null ? $a['max_balance'] : '(default)'; ?></td>
                        <td><?php echo $a['created_at']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <?php endif; ?>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
