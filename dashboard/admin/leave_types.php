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
// Check if leave_types table exists
$setup_needed = false;
$setup_error = '';
try {
    $check = $db->query("SHOW TABLES LIKE 'leave_types'");
    if ($check->rowCount() == 0) {
        $setup_needed = true;
        $types = [];
    } else {
        $types = $db->query("SELECT * FROM leave_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $setup_needed = true;
    $setup_error = $e->getMessage();
    $types = [];
}

// Create or update (only if table exists)
if (!$setup_needed && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission (CSRF).';
    } else {
        $name = trim($_POST['name']);
    $accrual = floatval($_POST['accrual_per_month']);
    $max = floatval($_POST['max_balance']);
    $requires = isset($_POST['requires_approval']) ? 1 : 0;
    try {
        $stmt = $db->prepare("INSERT INTO leave_types (name, accrual_per_month, max_balance, requires_approval) VALUES (:name, :accrual, :max, :req)");
        $stmt->execute([':name'=>$name, ':accrual'=>$accrual, ':max'=>$max, ':req'=>$requires]);
        $msg = 'Leave type added.';
        // refresh
        $types = $db->query("SELECT * FROM leave_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
    }
} elseif ($setup_needed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = 'Leave module not initialized. Run migration first.';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leave Types</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Leave Types</h1>
        <?php if (isset($msg)) echo '<div class="success">'.htmlspecialchars($msg).'</div>'; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <label>Name</label>
            <input type="text" name="name" required>
            <label>Accrual per month</label>
            <input type="number" name="accrual_per_month" step="0.01" value="0">
            <label>Max balance</label>
            <input type="number" name="max_balance" step="0.01" value="0">
            <label><input type="checkbox" name="requires_approval" checked> Requires approval</label>
            <button class="btn-primary" type="submit">Add Type</button>
        </form>

        <h2>Existing Types</h2>
        <table class="table">
            <tr><th>ID</th><th>Name</th><th>Accrual/month</th><th>Max</th><th>Approval</th></tr>
            <?php foreach ($types as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                    <td><?php echo $t['accrual_per_month']; ?></td>
                    <td><?php echo $t['max_balance']; ?></td>
                    <td><?php echo $t['requires_approval'] ? 'Yes' : 'No'; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
