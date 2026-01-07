<?php

// Get current page to set active class
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <ul>
        <?php if ($_SESSION['role'] === 'employee'): ?>
            <li><a href="/auth/change_password.php">Change Password</a></li>
        <?php endif; ?>
        <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="attendance.php" class="<?php echo ($current_page == 'attendance.php') ? 'active' : ''; ?>">Mark Attendance</a></li>
        <li><a href="payroll.php" class="<?php echo ($current_page == 'payroll.php') ? 'active' : ''; ?>">My Payroll</a></li>
        <li><a href="profile.php" class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">My Profile</a></li>
        <li><a href="../../auth/logout.php">Logout</a></li>
    </ul>
</aside>