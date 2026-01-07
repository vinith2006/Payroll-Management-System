<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
require_once '../../scripts/rules_helper.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php'); exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

$db = (new Database())->getConnection();
$employees = $db->query("SELECT id, COALESCE(CONCAT(first_name, ' ', last_name), username) as name, salary FROM employees ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$result_output = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } else {
        $eid = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : 0;
        $hours = isset($_POST['hours']) ? floatval($_POST['hours']) : 0;
        $stmt = $db->prepare('SELECT * FROM employees WHERE id = :id');
        $stmt->execute([':id'=>$eid]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) {
            $error = 'Employee not found';
        } else {
            $salary = isset($emp['salary']) ? floatval($emp['salary']) : 0;
            $rate = $salary > 0 ? ($salary / 2080.0) : 0.0;
            $context = [
                'employee_id' => $eid,
                'hours' => $hours,
                'rate' => $rate,
                'salary' => $salary,
            ];
            $result_output = evaluate_rules_for_context($db, $context);
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payroll Rules Sandbox</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Payroll Rules Sandbox</h1>
        <section>
            <form method="POST">
                <label>Employee</label>
                <select name="employee_id">
                    <?php foreach ($employees as $e): ?>
                        <option value="<?php echo (int)$e['id']; ?>" <?php if (isset($eid) && $eid == $e['id']) echo 'selected'; ?>><?php echo htmlspecialchars($e['name']); ?> (ID <?php echo (int)$e['id']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <label>Hours (for this pay period)</label>
                <input type="number" step="0.1" name="hours" value="<?php echo isset($hours) ? htmlspecialchars($hours) : '40'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button type="submit" class="btn-primary">Run Rules</button>
            </form>
        </section>

        <section>
            <h2>Result</h2>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php elseif ($result_output === null): ?>
                <div class="muted">No run yet. Select an employee and run the rules.</div>
            <?php else: ?>
                <table class="table">
                    <tr><th>Rule</th><th>OK</th><th>Error</th><th>Result</th></tr>
                    <?php foreach ($result_output as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['rule']); ?></td>
                            <td><?php echo $r['ok'] ? 'Yes' : 'No'; ?></td>
                            <td><?php echo isset($r['error']) ? htmlspecialchars($r['error']) : ''; ?></td>
                            <td><pre><?php echo isset($r['result']) ? htmlspecialchars(json_encode($r['result'])) : ''; ?></pre></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
require_once '../../scripts/rules_helper.php';
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

$employees = $db->query("SELECT id, first_name, last_name, salary FROM employees")->fetchAll(PDO::FETCH_ASSOC);
$results = null;
$selected = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_id'])) {
    $selected = (int)$_POST['employee_id'];
    $emp = $db->prepare("SELECT id, first_name, last_name, salary FROM employees WHERE id = :id");
    $emp->execute([':id'=>$selected]);
    $e = $emp->fetch(PDO::FETCH_ASSOC);
    if ($e) {
        $context = ['employee'=>$e, 'hours'=>45, 'rate'=> $e['salary']/160, 'base_pay'=>$e['salary']];
        $results = evaluate_rules_for_context($db, $context);
    }
}
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Payroll Rules Sandbox</title><link rel="stylesheet" href="../../assets/css/style.css"></head><body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard"><?php include 'sidebar.php'; ?><main class="content"><h1>Rules Sandbox</h1>
<form method="POST">
    <label>Employee: <select name="employee_id">
        <?php foreach ($employees as $emp): ?>
            <option value="<?php echo $emp['id']; ?>" <?php if($selected==$emp['id']) echo 'selected'; ?>><?php echo htmlspecialchars($emp['first_name'].' '.$emp['last_name']); ?></option>
        <?php endforeach; ?>
    </select></label>
    <button type="submit" class="btn-primary">Run Rules</button>
</form>
<?php if ($results !== null): ?>
    <h2>Results</h2>
    <pre><?php echo htmlspecialchars(json_encode($results, JSON_PRETTY_PRINT)); ?></pre>
<?php endif; ?>
</main></div>
<?php include '../../includes/footer.php'; ?></body></html>
