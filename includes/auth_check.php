<?php
session_start();

// Define base path
$base_path = dirname(dirname(__FILE__));

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Log login activity
if (!isset($_SESSION['login_logged'])) {
    require_once $base_path . '/config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO login_logs (user_id, ip_address, user_agent) 
              VALUES (:user_id, :ip_address, :user_agent)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
    $stmt->execute();
    
    $_SESSION['login_logged'] = true;
}

$allowed_roles = [];
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'];

// Define allowed roles for each section
if (strpos($_SERVER['REQUEST_URI'], '/dashboard/employee/') !== false) {
    $allowed_roles = ['employee', 'manager', 'admin'];
} elseif (strpos($_SERVER['REQUEST_URI'], '/dashboard/manager/') !== false) {
    $allowed_roles = ['manager', 'admin'];
} elseif (strpos($_SERVER['REQUEST_URI'], '/dashboard/admin/') !== false) {
    $allowed_roles = ['admin'];
}

if (!empty($allowed_roles) && !in_array($user_role, $allowed_roles)) {
    header("Location: ../dashboard/" . $user_role . "/index.php");
    exit();
}
?>