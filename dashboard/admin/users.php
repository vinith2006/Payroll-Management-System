<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: ../employee/index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get all users
$query = "SELECT u.*, e.first_name, e.last_name 
          FROM users u 
          LEFT JOIN employees e ON u.id = e.user_id 
          ORDER BY u.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update user role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['role'];
    
    $update_query = "UPDATE users SET role = :role WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':role', $new_role);
    $update_stmt->bindParam(':id', $user_id);
    
    if ($update_stmt->execute()) {
        $success = "User role updated successfully!";
        // Refresh users list
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update user role!";
    }
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    
    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        $delete_query = "DELETE FROM users WHERE id = :id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->bindParam(':id', $user_id);
        
        if ($delete_stmt->execute()) {
            $success = "User deleted successfully!";
            // Refresh users list
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to delete user!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <h1>Manage Users</h1>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (empty($users)): ?>
                <div class="info">No users found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Employee Name</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <strong><?php echo $user['username']; ?></strong>
                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                    <br><small>(You)</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $user['email']; ?></td>
                            <td>
                                <?php if ($user['first_name']): ?>
                                    <?php echo $user['first_name'] . ' ' . $user['last_name']; ?>
                                <?php else: ?>
                                    <span style="color: #999;">No employee record</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" onchange="this.form.submit()" <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                        <option value="employee" <?php echo $user['role'] == 'employee' ? 'selected' : ''; ?>>Employee</option>
                                        <option value="manager" <?php echo $user['role'] == 'manager' ? 'selected' : ''; ?>>Manager</option>
                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <input type="hidden" name="update_role">
                                </form>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php
                                // Get last login
                                $login_query = "SELECT login_time FROM login_logs WHERE user_id = :user_id ORDER BY login_time DESC LIMIT 1";
                                $login_stmt = $db->prepare($login_query);
                                $login_stmt->bindParam(':user_id', $user['id']);
                                $login_stmt->execute();
                                $last_login = $login_stmt->fetch(PDO::FETCH_ASSOC);
                                echo $last_login ? date('M d, Y H:i', strtotime($last_login['login_time'])) : 'Never';
                                ?>
                            </td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn-danger">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #999;">Current User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>