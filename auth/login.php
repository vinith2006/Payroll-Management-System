<?php
session_start();
require_once '../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/" . $_SESSION['role'] . "/index.php");
    exit();
}

// Ensure CSRF token for the login form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // validate CSRF token
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid form submission.';
    } else {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    
    try {
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Accept both plain-text and hashed passwords
            $stored = $user['password'];
            $isHash = (strlen($stored) > 30 && strpos($stored, '$2y$') === 0);
            $passwordOk = false;
            if ($isHash && password_verify($password, $stored)) {
                $passwordOk = true;
            } elseif ($password === $stored) {
                $passwordOk = true;
            }
            if ($passwordOk) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                // Redirect based on role
                header("Location: ../dashboard/" . $user['role'] . "/index.php");
                exit();
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "User not found!";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Payroll Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Background for login page using the provided image */
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-image: url('https://www.techfunnel.com/wp-content/uploads/2019/06/5-Benefits-of-Using-Payroll-Management-Software-in-SMBs-1.jpg');
            background-size: cover;
            background-position: center;
            position: relative;
        }
        /* dark overlay so the form remains readable */
        .login-container::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 0;
        }
        .login-form {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,0.96);
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
            width: 380px;
        }
        @media (max-width: 480px) {
            .login-form { width: 92%; padding: 1.25rem; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-form">
            <h2>Payroll Management System</h2>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-primary">Login</button>
            </form>

            
        </div>
    </div>
</body>
</html>