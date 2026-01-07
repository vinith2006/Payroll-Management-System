<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

// Pick an existing user if available
$uidStmt = $db->query("SELECT id FROM users LIMIT 1");
$row = $uidStmt->fetch(PDO::FETCH_ASSOC);
$user_id = $row ? $row['id'] : 1;

try {
    $db->beginTransaction();
    $ins = $db->prepare("INSERT INTO expenses (user_id, total, currency, status) VALUES (:user_id, :total, :currency, 'pending')");
    $ins->execute([':user_id'=>$user_id, ':total'=>123.45, ':currency'=>'USD']);
    $expense_id = $db->lastInsertId();

    $it = $db->prepare("INSERT INTO expense_items (expense_id, description, amount, category) VALUES (:expense_id, :description, :amount, :category)");
    $it->execute([':expense_id'=>$expense_id, ':description'=>'Test item', ':amount'=>123.45, ':category'=>'Misc']);

    // Insert a fake attachment row that references the upload dir (file not needed for test)
    $a = $db->prepare("INSERT INTO expense_attachments (expense_id, file_path, original_name) VALUES (:expense_id, :file_path, :original_name)");
    $a->execute([':expense_id'=>$expense_id, ':file_path'=>'assets/uploads/expenses/test_receipt.pdf', ':original_name'=>'test_receipt.pdf']);

    $db->commit();
    echo "Inserted test expense id: $expense_id for user: $user_id\n\n";

    // Print rows
    $stmt = $db->prepare("SELECT * FROM expenses WHERE id = :id");
    $stmt->execute([':id'=>$expense_id]);
    $exp = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Expense Row:\n";
    print_r($exp);

    $stmt = $db->prepare("SELECT * FROM expense_items WHERE expense_id = :id");
    $stmt->execute([':id'=>$expense_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nItems:\n";
    print_r($items);

    $stmt = $db->prepare("SELECT * FROM expense_attachments WHERE expense_id = :id");
    $stmt->execute([':id'=>$expense_id]);
    $atts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nAttachments:\n";
    print_r($atts);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "Test insert failed: " . $e->getMessage() . "\n";
}
