<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();

// Create or update rule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && isset($_POST['expression'])) {
    $name = trim($_POST['name']);
    $expr = trim($_POST['expression']);
    $prec = isset($_POST['precedence']) ? (int)$_POST['precedence'] : 100;
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if (!empty($_POST['rule_id'])) {
        // update
        $stmt = $db->prepare("UPDATE rules SET name=:name, description=:desc, expression=:expr, precedence=:prec, enabled=:enabled WHERE id = :id");
        $stmt->execute([':name'=>$name, ':desc'=>$_POST['description'] ?? null, ':expr'=>$expr, ':prec'=>$prec, ':enabled'=>$enabled, ':id'=>(int)$_POST['rule_id']]);
        $msg = 'Rule updated.';
    } else {
        $stmt = $db->prepare("INSERT INTO rules (name, description, expression, precedence, enabled) VALUES (:name, :desc, :expr, :prec, :enabled)");
        $stmt->execute([':name'=>$name, ':desc'=>$_POST['description'] ?? null, ':expr'=>$expr, ':prec'=>$prec, ':enabled'=>$enabled]);
        $msg = 'Rule created.';
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $d = $db->prepare("DELETE FROM rules WHERE id = :id");
    $d->execute([':id'=>$did]);
    header('Location: payroll_rules.php'); exit();
}

$rules = $db->query("SELECT * FROM rules ORDER BY precedence ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
// If editing, load the rule
$edit_rule = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $s = $db->prepare('SELECT * FROM rules WHERE id = :id');
    $s->execute([':id'=>$eid]);
    $edit_rule = $s->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payroll Rules</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Payroll Rules</h1>
        <?php if (isset($msg)) echo '<div class="success">'.htmlspecialchars($msg).'</div>'; ?>
        <section>
            <h2>Create Rule (MVP)</h2>
            <form method="POST">
                <?php if ($edit_rule): ?>
                    <input type="hidden" name="rule_id" value="<?php echo (int)$edit_rule['id']; ?>">
                <?php endif; ?>
                <label>Name</label>
                <input type="text" name="name" required value="<?php echo $edit_rule ? htmlspecialchars($edit_rule['name']) : ''; ?>">
                <label>Description</label>
                <textarea name="description"><?php echo $edit_rule ? htmlspecialchars($edit_rule['description']) : ''; ?></textarea>
                <label>Expression</label>
                <textarea name="expression" placeholder="DSL: use 'dsl:' prefix (e.g. dsl:overtime = max(0, hours - 40) * rate; ) or legacy PHP expression" required><?php echo $edit_rule ? htmlspecialchars($edit_rule['expression']) : ''; ?></textarea>
                <label>Precedence</label>
                <input type="number" name="precedence" value="<?php echo $edit_rule ? (int)$edit_rule['precedence'] : 100; ?>">
                <label><input type="checkbox" name="enabled" <?php echo (!$edit_rule || $edit_rule['enabled']) ? 'checked' : ''; ?>> Enabled</label>
                <button type="submit" class="btn-primary">Create</button>
            </form>
        </section>
        <section>
            <h2>Existing Rules</h2>
            <table class="table">
                <tr><th>ID</th><th>Name</th><th>Expr</th><th>Precedence</th><th>Enabled</th><th>Actions</th></tr>
                <?php foreach ($rules as $r): ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['name']); ?></td>
                        <td><code><?php echo htmlspecialchars($r['expression']); ?></code></td>
                        <td><?php echo $r['precedence']; ?></td>
                        <td><?php echo $r['enabled'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a href="payroll_rules.php?edit=<?php echo $r['id']; ?>" class="btn-link">Edit</a>
                            <a href="payroll_rules.php?delete=<?php echo $r['id']; ?>" class="btn-link" onclick="return confirm('Delete rule?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
</body>
</html>
