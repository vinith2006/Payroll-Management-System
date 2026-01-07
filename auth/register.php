<?php
session_start();
require_once '../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/" . $_SESSION['role'] . "/index.php");
    exit();
}

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Invalid form submission.';
    }
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);

    if (empty($username) || empty($email) || empty($password) || empty($confirm) || empty($first_name)) {
        $errors[] = 'Please fill required fields.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    // No password length or complexity restrictions

    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();
        try {
            // Check username/email uniqueness
            $check = $db->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
            $check->bindParam(':username', $username);
            $check->bindParam(':email', $email);
            $check->execute();
            if ($check->rowCount() > 0) {
                $errors[] = 'Username or email already exists.';
            } else {
                $db->beginTransaction();
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $role = 'employee';
                // Insert into users (basic fields)
                $uquery = "INSERT INTO users (username, password, role, email) VALUES (:username, :password, :role, :email)";
                $ustmt = $db->prepare($uquery);
                $ustmt->bindParam(':username', $username);
                $ustmt->bindParam(':password', $hashed);
                $ustmt->bindParam(':role', $role);
                $ustmt->bindParam(':email', $email);
                $ustmt->execute();
                $user_id = $db->lastInsertId();

                // create minimal employee record
                $equery = "INSERT INTO employees (user_id, first_name, last_name, email) VALUES (:user_id, :first_name, :last_name, :email)";
                $estmt = $db->prepare($equery);
                $estmt->bindParam(':user_id', $user_id);
                $estmt->bindParam(':first_name', $first_name);
                $estmt->bindParam(':last_name', $last_name);
                $estmt->bindParam(':email', $email);
                $estmt->execute();

                $db->commit();
                header('Location: login.php?registered=1');
                exit();
            }
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Payroll Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-form">
            <h2>Create Employee Account</h2>
            <?php if (!empty($errors)): ?>
                <div class="error"><?php echo implode('<br>', $errors); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn-primary">Register</button>
            </form>
            <p style="margin-top:0.75rem;">Already have an account? <a href="login.php">Login</a></p>
        </div>
    </div>
</body>
</html>