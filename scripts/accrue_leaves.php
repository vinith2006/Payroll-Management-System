<?php
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();

try {
    // For each leave type with accrual_per_month, add accrual to balances
    $types = $db->query("SELECT id, accrual_per_month, max_balance FROM leave_types WHERE accrual_per_month <> 0")->fetchAll(PDO::FETCH_ASSOC);
    $db->beginTransaction();
    foreach ($types as $t) {
        $type_id = $t['id'];
        $default_accrual = (float)$t['accrual_per_month'];
        $default_max = (float)$t['max_balance'];

        // For all users, insert or update balances
        $users = $db->query("SELECT id, user_id FROM employees")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as $u) {
            $user_id = $u['user_id'];

            // Check for per-user assignment override
            $assign = $db->prepare("SELECT accrual_per_month, max_balance FROM leave_assignments WHERE user_id = :user_id AND type_id = :type_id");
            $assign->execute([':user_id' => $user_id, ':type_id' => $type_id]);
            $accrual = $default_accrual;
            $max = $default_max;
            if ($assign->rowCount() > 0) {
                $a = $assign->fetch(PDO::FETCH_ASSOC);
                if ($a['accrual_per_month'] !== null) $accrual = (float)$a['accrual_per_month'];
                if ($a['max_balance'] !== null) $max = (float)$a['max_balance'];
            }

            // Only proceed if accrual is non-zero (or we still want to initialise balances with 0)
            $stmt = $db->prepare("SELECT balance FROM leave_balances WHERE user_id = :user_id AND type_id = :type_id");
            $stmt->execute([':user_id' => $user_id, ':type_id' => $type_id]);
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $new = $row['balance'] + $accrual;
                if ($max > 0 && $new > $max) $new = $max;
                $up = $db->prepare("UPDATE leave_balances SET balance = :balance WHERE user_id = :user_id AND type_id = :type_id");
                $up->execute([':balance' => $new, ':user_id' => $user_id, ':type_id' => $type_id]);
            } else {
                $init = $accrual;
                if ($max > 0 && $init > $max) $init = $max;
                $ins = $db->prepare("INSERT INTO leave_balances (user_id, type_id, balance) VALUES (:user_id, :type_id, :balance)");
                $ins->execute([':user_id' => $user_id, ':type_id' => $type_id, ':balance' => $init]);
            }
        }
    }
    $db->commit();
    echo "Accruals applied successfully.\n";
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "Accrual error: " . $e->getMessage() . "\n";
}
