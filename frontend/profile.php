<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$db = new Database();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } else {
        // Verify current password
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user['user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (password_verify($current_password, $result['password_hash'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_hash, $user['user_id']);
            if ($stmt->execute()) {
                $success = "Password changed successfully!";
            }
        } else {
            $error = "Current password is incorrect";
        }
    }
}

// Get user stats
$enrollments_count = $db->query("SELECT COUNT(*) as count FROM enrollments WHERE user_id = {$user['user_id']}")->fetch_assoc()['count'];
$interactions_count = $db->query("SELECT COUNT(*) as count FROM interactions WHERE user_id = {$user['user_id']}")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="page-header">
                <h1>👤 My Profile</h1>
                <p>Manage your account settings</p>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="profile-container">
                <div class="profile-card">
                    <div class="profile-avatar-large">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="text-muted">Role: <?php echo ucfirst($user['role']); ?></p>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <strong><?php echo $enrollments_count; ?></strong>
                            <span>Courses Enrolled</span>
                        </div>
                        <div class="stat-item">
                            <strong><?php echo $interactions_count; ?></strong>
                            <span>Total Interactions</span>
                        </div>
                    </div>
                </div>
                
                <div class="profile-settings">
                    <h3>Change Password</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>
