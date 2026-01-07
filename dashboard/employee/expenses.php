<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';
// Allow access to this page for employees (and retain access for managers/admins
// who may need to view or act on employee expenses). Authentication and role
// gating are handled in `includes/auth_check.php` so avoid redirecting here.
$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Handle new expense submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_expense'])) {
    // CSRF check
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission (CSRF). Please try again.';
    }
    // Continue only if no CSRF error
    if (!isset($error)) {
    // Basic validation
    $items = isset($_POST['item_desc']) ? $_POST['item_desc'] : [];
    $amounts = isset($_POST['item_amount']) ? $_POST['item_amount'] : [];
    $currency = isset($_POST['currency']) ? $_POST['currency'] : 'USD';

    // compute total
    $total = 0.0;
    $sanitizedItems = [];
    for ($i=0;$i<count($items);$i++) {
        $desc = trim($items[$i]);
        $amt = floatval($amounts[$i]);
        if ($desc !== '' && $amt > 0) {
            $sanitizedItems[] = ['desc'=>$desc,'amt'=>$amt];
            $total += $amt;
        }
    }
    if (count($sanitizedItems) === 0) {
        $error = 'Please add at least one expense item.';
    } else {
        try {
            $db->beginTransaction();
            $ins = $db->prepare("INSERT INTO expenses (user_id, total, currency) VALUES (:user_id, :total, :currency)");
            $ins->execute([':user_id'=>$user_id, ':total'=>$total, ':currency'=>$currency]);
            $expense_id = $db->lastInsertId();
            $it = $db->prepare("INSERT INTO expense_items (expense_id, description, amount, category) VALUES (:expense_id, :description, :amount, :category)");
            foreach ($sanitizedItems as $si) {
                $it->execute([':expense_id'=>$expense_id, ':description'=>$si['desc'], ':amount'=>$si['amt'], ':category'=>null]);
            }
            // Handle uploads with basic validation
            if (!empty($_FILES['receipts']['name'][0])) {
                $uploadDir = realpath(__DIR__ . '/../../assets/uploads/expenses/') . DIRECTORY_SEPARATOR;
                if ($uploadDir === false) {
                    throw new Exception('Upload directory not found.');
                }
                $allowedExt = ['jpg','jpeg','png','gif','pdf'];
                $maxBytes = 5 * 1024 * 1024; // 5 MB per file
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                foreach ($_FILES['receipts']['tmp_name'] as $idx => $tmp) {
                    $orig = $_FILES['receipts']['name'][$idx];
                    $err = $_FILES['receipts']['error'][$idx];
                    $size = $_FILES['receipts']['size'][$idx];
                    if ($err !== UPLOAD_ERR_OK) continue;
                    if ($size > $maxBytes) continue;
                    $mime = $finfo ? finfo_file($finfo, $tmp) : mime_content_type($tmp);
                    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                    // Basic extension and mime check
                    if (!in_array($ext, $allowedExt)) continue;
                    if ($ext === 'pdf' && $mime !== 'application/pdf') continue;
                    if (in_array($ext, ['jpg','jpeg','png','gif']) && strpos($mime, 'image/') !== 0) continue;
                    $safe = uniqid('exp_') . '.' . $ext;
                    if (move_uploaded_file($tmp, $uploadDir . $safe)) {
                        $a = $db->prepare("INSERT INTO expense_attachments (expense_id, file_path, original_name) VALUES (:expense_id, :file_path, :original_name)");
                        $a->execute([':expense_id'=>$expense_id, ':file_path'=>'assets/uploads/expenses/'.$safe, ':original_name'=>$orig]);
                    }
                }
                if ($finfo) finfo_close($finfo);
            }
            $db->commit();
            $success = 'Expense submitted.';
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
    }
}

// Fetch my expenses
$myExpenses = $db->prepare("SELECT e.*, (SELECT COUNT(*) FROM expense_attachments a WHERE a.expense_id = e.id) as attachments_count FROM expenses e WHERE e.user_id = :user_id ORDER BY e.created_at DESC");
$myExpenses->execute([':user_id'=>$user_id]);
$expenses = $myExpenses->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Expenses</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php include '../../includes/header.php'; ?>
<div class="dashboard">
    <?php include 'sidebar.php'; ?>
    <main class="content">
        <h1>Submit Expense Claim</h1>
        <?php if (isset($error)) echo '<div class="error">'.htmlspecialchars($error).'</div>'; ?>
        <?php if (isset($success)) echo '<div class="success">'.htmlspecialchars($success).'</div>'; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <label>Currency</label>
            <input type="text" name="currency" value="USD">
            <div id="items">
                <div class="item-row">
                    <input type="text" name="item_desc[]" placeholder="Description" required>
                    <input type="number" step="0.01" name="item_amount[]" placeholder="Amount" required>
                </div>
            </div>
            <button type="button" onclick="addItem()">Add Item</button>
            <label>Receipts (multiple)</label>
            <input type="file" name="receipts[]" multiple accept="image/*,application/pdf">
            <button type="submit" name="submit_expense" class="btn-primary">Submit Claim</button>
        </form>

        <section>
            <h2>My Claims</h2>
            <table class="table">
                <tr><th>ID</th><th>Total</th><th>Status</th><th>Attachments</th><th>Created</th></tr>
                <?php foreach ($expenses as $ex): ?>
                    <tr>
                        <td><?php echo $ex['id']; ?></td>
                        <td><?php echo $ex['total'] . ' ' . htmlspecialchars($ex['currency']); ?></td>
                        <td><?php echo $ex['status']; ?></td>
                        <td><?php echo $ex['attachments_count']; ?></td>
                        <td><?php echo $ex['created_at']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    </main>
</div>
<?php include '../../includes/footer.php'; ?>
<script>
function addItem(){
    var div = document.createElement('div');
    div.className = 'item-row';
    div.innerHTML = '<input type="text" name="item_desc[]" placeholder="Description" required> <input type="number" step="0.01" name="item_amount[]" placeholder="Amount" required> <button type="button" onclick="this.parentNode.remove()">Remove</button>';
    document.getElementById('items').appendChild(div);
}
</script>
</body>
</html>
