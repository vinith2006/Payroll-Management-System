<?php
// Get current page to set active class
$current_page = basename($_SERVER['PHP_SELF']);

// small helper: show pending expenses badge for admin/manager
$pending_count = 0;
try {
    require_once __DIR__ . '/../../config/database.php';
    $db = (new Database())->getConnection();
    $p = $db->query("SELECT COUNT(*) as pending FROM expenses WHERE status = 'pending'")->fetch(PDO::FETCH_ASSOC);
    $pending_count = $p ? (int)$p['pending'] : 0;
} catch (Exception $e) {
    // ignore DB errors in sidebar
}
?>

<aside class="sidebar">
    <ul>
        <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="employees.php" class="<?php echo ($current_page == 'employees.php') ? 'active' : ''; ?>">Manage Employees</a></li>
        <li><a href="register_employee.php" class="<?php echo ($current_page == 'register_employee.php') ? 'active' : ''; ?>">Register Employee</a></li>
        <li><a href="payroll.php" class="<?php echo ($current_page == 'payroll.php') ? 'active' : ''; ?>">Payroll Management</a></li>
        <li><a href="users.php" class="<?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">Manage Users</a></li>
        <li><a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">System Reports</a></li>
        <li><a href="leave_types.php" class="<?php echo ($current_page == 'leave_types.php') ? 'active' : ''; ?>">Leave Types</a></li>
        <li><a href="leave_assignments.php" class="<?php echo ($current_page == 'leave_assignments.php') ? 'active' : ''; ?>">Leave Assignments</a></li>
        <li><a href="leave_balance_logs.php" class="<?php echo ($current_page == 'leave_balance_logs.php') ? 'active' : ''; ?>">Leave Balance Logs</a></li>
        <li><a href="expenses.php" class="<?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>">Expenses<?php if ($pending_count > 0) echo ' <span class="badge">'.htmlspecialchars($pending_count).'</span>'; ?></a></li>
        <li><a href="payroll_rules.php" class="<?php echo ($current_page == 'payroll_rules.php') ? 'active' : ''; ?>">Payroll Rules</a></li>

        <li><a href="../../auth/logout.php">Logout</a></li>
    </ul>
</aside>