<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'DBConnect.php';

$error = '';
$success = '';
$user_id = $_SESSION['user_id'];

// Fetch current user data
$stmt = $conn->prepare("SELECT name, email, role, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Validation
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format!';
    } else {
        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already in use by another account!';
            $stmt->close();
        } else {
            $stmt->close();
            
            // Update basic info
            if (empty($new_password)) {
                // Update without password change
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->bind_param("ssi", $name, $email, $user_id);
                
                if ($stmt->execute()) {
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $user['name'] = $name;
                    $user['email'] = $email;
                    $success = 'Profile updated successfully!';
                } else {
                    $error = 'Failed to update profile!';
                }
                $stmt->close();
            } else {
                // Update with password change
                if (empty($current_password)) {
                    $error = 'Current password is required to change password!';
                } elseif (strlen($new_password) < 6) {
                    $error = 'New password must be at least 6 characters!';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'New passwords do not match!';
                } else {
                    // Verify current password
                    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $pwd_data = $result->fetch_assoc();
                    $stmt->close();
                    
                    if (password_verify($current_password, $pwd_data['password'])) {
                        // Update with new password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?");
                        $stmt->bind_param("sssi", $name, $email, $hashed_password, $user_id);
                        
                        if ($stmt->execute()) {
                            $_SESSION['user_name'] = $name;
                            $_SESSION['user_email'] = $email;
                            $user['name'] = $name;
                            $user['email'] = $email;
                            $success = 'Profile and password updated successfully!';
                        } else {
                            $error = 'Failed to update profile!';
                        }
                        $stmt->close();
                    } else {
                        $error = 'Current password is incorrect!';
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
    <title>Profile - EDU Flow</title>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-container">
        <div class="page-header">
            <h1>My Profile</h1>
            <p>Manage your account information and settings</p>
        </div>
        
        <div class="profile-grid">
            <!-- Profile Info Card -->
            <div class="profile-card profile-info">
                <h3>Account Information</h3>
                
                <div class="info-item">
                    <div class="info-label">User ID</div>
                    <div class="info-value">#<?php echo htmlspecialchars($user_id); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['name']); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Role</div>
                    <div class="info-value">
                        <span class="badge badge-role"><?php echo htmlspecialchars($user['role']); ?></span>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Member Since</div>
                    <div class="info-value"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></div>
                </div>
            </div>
            
            <!-- Edit Profile Card -->
            <div class="profile-card edit-section">
            <!-- Edit Profile Card -->
            <div class="profile-card edit-section">
                <h3>Edit Profile</h3>
                
                <?php if ($error): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($user['name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role</label>
                        <input type="text" id="role" value="<?php echo htmlspecialchars($user['role']); ?>" disabled>
                        <div class="info-text">Role cannot be changed</div>
                    </div>
                    
                    <div class="password-section">
                        <h3>Change Password</h3>
                        <div class="info-text" style="margin-bottom: 15px;">Leave blank if you don't want to change your password</div>
                        
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" 
                                   placeholder="At least 6 characters">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-update">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
