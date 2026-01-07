<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Ensure CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Get employee details
$query = "SELECT e.*, u.username, u.email as user_email 
          FROM employees e 
          JOIN users u ON e.user_id = u.id 
          WHERE e.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request (CSRF).';
    } else {
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $email = $_POST['email'];
    
    $query = "UPDATE employees SET phone = :phone, address = :address, email = :email WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':address', $address);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $success = "Profile updated successfully!";
        // Refresh employee data
        $stmt = $db->prepare("SELECT e.*, u.username, u.email as user_email FROM employees e JOIN users u ON e.user_id = u.id WHERE e.user_id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update profile!";
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Employee Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>My Profile</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="profile-section">
                <div class="profile-info">
                    <h2>Personal Information</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Username:</label>
                            <input type="text" value="<?php echo $employee['username']; ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>First Name:</label>
                            <input type="text" value="<?php echo $employee['first_name']; ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Last Name:</label>
                            <input type="text" value="<?php echo $employee['last_name']; ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Email:</label>
                            <input type="email" name="email" value="<?php echo $employee['email']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone:</label>
                            <input type="text" name="phone" value="<?php echo $employee['phone']; ?>">
                        </div>
                        <div class="form-group">
                            <label>Address:</label>
                            <textarea name="address"><?php echo $employee['address']; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Department:</label>
                            <input type="text" value="<?php echo $employee['department']; ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Position:</label>
                            <input type="text" value="<?php echo $employee['position']; ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Salary:</label>
                            <input type="text" value="$<?php echo number_format($employee['salary'], 2); ?>" disabled>
                        </div>
                        <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>