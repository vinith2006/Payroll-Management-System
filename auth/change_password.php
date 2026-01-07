<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$message = '';

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $message = 'Invalid request (CSRF).';
    } else {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];

    // Get current password hash
    $stmt = $db->prepare("SELECT password FROM users WHERE id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && password_verify($old_password, $row['password'])) {
        // Update to new password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
        $update->bindParam(':password', $new_hash);
        $update->bindParam(':id', $user_id);
        if ($update->execute()) {
            $message = "Password changed successfully!";
        } else {
            $message = "Failed to change password.";
        }
    } else {
        $message = "Old password is incorrect.";
    }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="dashboard">
        <main class="content">
            <h2>Change Password</h2>
            <?php if ($message): ?>
                <div class="info"><?php echo $message; ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Old Password</label>
                <input type="password" name="old_password" required>
                <label>New Password</label>
                <input type="password" name="new_password" required>
                <button type="submit" class="btn-primary">Change Password</button>
            </form>
        </main>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>