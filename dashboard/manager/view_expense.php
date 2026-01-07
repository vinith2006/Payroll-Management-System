<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
if (!in_array($_SESSION['role'], ['manager','admin'])) {
    header('Location: ../' . $_SESSION['role'] . '/index.php');
    exit();
}
$db = (new Database())->getConnection();
// Ensure CSRF token available for manager actions
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // friendly message and link back
    include '../../includes/header.php';
    $back = in_array($_SESSION['role'], ['admin']) ? '../admin/expenses.php' : 'expense_approvals.php';
    echo '<div class="dashboard">';
    include 'sidebar.php';
    echo '<main class="content"><h1>Invalid expense</h1><p>The requested expense id is missing or invalid.</p><p><a href="'.htmlspecialchars($back).'">Back to list</a></p></main></div>';
    include '../../includes/footer.php';
    exit();
}
$id = (int)$_GET['id'];
$exp = $db->prepare("SELECT e.*, u.username FROM expenses e JOIN users u ON e.user_id = u.id WHERE e.id = :id");
$exp->execute([':id'=>$id]);
$ex = $exp->fetch(PDO::FETCH_ASSOC);
if (!$ex) {
    include '../../includes/header.php';
    $back = in_array($_SESSION['role'], ['admin']) ? '../admin/expenses.php' : 'expense_approvals.php';
    echo '<div class="dashboard">';
    include 'sidebar.php';
    echo '<main class="content"><h1>Expense not found</h1><p>The requested expense was not found in the system.</p><p><a href="'.htmlspecialchars($back).'">Back to list</a></p></main></div>';
    include '../../includes/footer.php';
    exit();
}
$items = $db->prepare("SELECT * FROM expense_items WHERE expense_id = :id"); $items->execute([':id'=>$id]);
$atts = $db->prepare("SELECT * FROM expense_attachments WHERE expense_id = :id"); $atts->execute([':id'=>$id]);
$apprs = $db->prepare("SELECT ea.*, u.username FROM expense_approvals ea LEFT JOIN users u ON ea.approver_id = u.id WHERE ea.expense_id = :id ORDER BY ea.created_at ASC"); $apprs->execute([':id'=>$id]);
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>View Expense</title><link rel="stylesheet" href="../../assets/css/style.css"></head><body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard"><?php include 'sidebar.php'; ?><main class="content"><h1>Expense #<?php echo $ex['id']; ?> by <?php echo htmlspecialchars($ex['username']); ?></h1>
<section><h2>Items</h2><table class="table"><tr><th>Description</th><th>Amount</th></tr><?php foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it){ echo '<tr><td>'.htmlspecialchars($it['description']).'</td><td>'.$it['amount'].'</td></tr>'; } ?></table></section>
<section><h2>Attachments</h2><?php foreach ($atts->fetchAll(PDO::FETCH_ASSOC) as $a){ echo '<div><a href="../attachments/download.php?id='.urlencode($a['id']).'" target="_blank">'.htmlspecialchars($a['original_name']).'</a></div>'; } ?></section>
<section><h2>Approvals</h2><?php foreach ($apprs->fetchAll(PDO::FETCH_ASSOC) as $ap){ echo '<div>'.htmlspecialchars($ap['username']).' - '.htmlspecialchars($ap['action']).' ('.htmlspecialchars($ap['created_at']).')<br>'.htmlspecialchars($ap['note']).'</div>'; } ?></section>
<?php if ($ex['status'] === 'pending'): ?>
    <section><h2>Actions</h2>
        <form method="POST" action="expense_approvals.php">
            <input type="hidden" name="expense_id" value="<?php echo $ex['id']; ?>">
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <button type="submit" class="btn-primary">Approve</button>
        </form>
        <form method="POST" action="expense_approvals.php">
            <input type="hidden" name="expense_id" value="<?php echo $ex['id']; ?>">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <button type="submit" class="btn-secondary">Reject</button>
        </form>
    </section>
<?php endif; ?>
</main></div>
<?php include '../../includes/footer.php'; ?></body></html>
