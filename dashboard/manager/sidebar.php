<?php
// Get current page to set active class
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <ul>
        <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="employees.php" class="<?php echo ($current_page == 'employees.php') ? 'active' : ''; ?>">Manage Employees</a></li>
        <li><a href="payroll.php" class="<?php echo ($current_page == 'payroll.php') ? 'active' : ''; ?>">Payroll</a></li>
        <li><a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">Reports</a></li>
        <li><a href="leaves.php" class="<?php echo ($current_page == 'leaves.php') ? 'active' : ''; ?>">Leave Approvals</a></li>
        
        <li><a href="expense_approvals.php" class="<?php echo ($current_page == 'expense_approvals.php') ? 'active' : ''; ?>">Expense Approvals</a></li>
        
        

        <li><a href="../../auth/logout.php">Logout</a></li>
    </ul>
</aside>