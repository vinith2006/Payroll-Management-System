<?php
// Get current page to set active class
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <ul>
        <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="attendance.php" class="<?php echo ($current_page == 'attendance.php') ? 'active' : ''; ?>">Mark Attendance</a></li>
        <li><a href="payroll.php" class="<?php echo ($current_page == 'payroll.php') ? 'active' : ''; ?>">My Payroll</a></li>
        <li><a href="payslips.php" class="<?php echo ($current_page == 'payslips.php') ? 'active' : ''; ?>">My Payslips</a></li>
        <li><a href="leaves.php" class="<?php echo ($current_page == 'leaves.php') ? 'active' : ''; ?>">My Leaves</a></li>
        <li><a href="profile.php" class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">My Profile</a></li>
        <li><a href="tax_calculator.php" class="<?php echo ($current_page == 'tax_calculator.php') ? 'active' : ''; ?>">Tax Calculator</a></li>
        <li><a href="expenses.php" class="<?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>">My Expenses</a></li>
        <li><a href="../../auth/logout.php">Logout</a></li>
    </ul>
</aside>