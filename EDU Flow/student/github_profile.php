<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch existing GitHub profile
$profile_url = '';
$stmt = $conn->prepare("SELECT github_url FROM github_profiles WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $profile_url = $row['github_url'];
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_profile'])) {
        $github_url = trim($_POST['github_url']);
        
        // Basic validation
        if (empty($github_url)) {
            $error = "GitHub profile URL cannot be empty";
        } elseif (!filter_var($github_url, FILTER_VALIDATE_URL)) {
            $error = "Please enter a valid URL";
        } elseif (strpos($github_url, 'github.com') === false) {
            $error = "Please enter a valid GitHub profile URL (must contain github.com)";
        } else {
            // Check if profile exists
            $check_stmt = $conn->prepare("SELECT id FROM github_profiles WHERE user_id = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("i", $user_id);
                $check_stmt->execute();
                $exists = $check_stmt->get_result()->num_rows > 0;
                $check_stmt->close();
                
                if ($exists) {
                    // Update existing profile
                    $update_stmt = $conn->prepare("UPDATE github_profiles SET github_url = ? WHERE user_id = ?");
                    if ($update_stmt) {
                        $update_stmt->bind_param("si", $github_url, $user_id);
                        if ($update_stmt->execute()) {
                            $success = "GitHub profile updated successfully!";
                            $profile_url = $github_url;
                        } else {
                            $error = "Failed to update profile";
                        }
                        $update_stmt->close();
                    }
                } else {
                    // Insert new profile
                    $insert_stmt = $conn->prepare("INSERT INTO github_profiles (user_id, github_url) VALUES (?, ?)");
                    if ($insert_stmt) {
                        $insert_stmt->bind_param("is", $user_id, $github_url);
                        if ($insert_stmt->execute()) {
                            $success = "GitHub profile added successfully!";
                            $profile_url = $github_url;
                        } else {
                            $error = "Failed to add profile";
                        }
                        $insert_stmt->close();
                    }
                }
            }
        }
    } elseif (isset($_POST['delete_profile'])) {
        $delete_stmt = $conn->prepare("DELETE FROM github_profiles WHERE user_id = ?");
        if ($delete_stmt) {
            $delete_stmt->bind_param("i", $user_id);
            if ($delete_stmt->execute()) {
                $success = "GitHub profile removed successfully!";
                $profile_url = '';
            } else {
                $error = "Failed to remove profile";
            }
            $delete_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GitHub Profile - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="github-header">
            <h1>
                <svg height="32" width="32" viewBox="0 0 16 16" fill="currentColor" style="vertical-align: middle; margin-right: 10px;">
                    <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"></path>
                </svg>
                GitHub Profile
            </h1>
            <p>Connect your GitHub profile and showcase your repositories</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="github-card">
            <h2>Your GitHub Profile</h2>
            
            <?php if (!empty($profile_url)): ?>
                <div class="github-profile-display">
                    <div class="github-profile-info">
                        <svg height="20" width="20" viewBox="0 0 16 16" fill="#6e7681">
                            <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"></path>
                        </svg>
                        <a href="<?php echo htmlspecialchars($profile_url); ?>" target="_blank" class="github-link">
                            <?php echo htmlspecialchars($profile_url); ?>
                        </a>
                    </div>
                    <div class="github-profile-actions">
                        <a href="<?php echo htmlspecialchars($profile_url); ?>" target="_blank" class="btn btn-secondary">
                            Visit Profile
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="github-form">
                <div class="form-group">
                    <label for="github_url">GitHub Profile URL</label>
                    <input 
                        type="text" 
                        id="github_url" 
                        name="github_url" 
                        class="form-control"
                        value="<?php echo htmlspecialchars($profile_url); ?>"
                        placeholder="https://github.com/yourusername"
                        required
                    >
                    <small class="form-help">Enter your complete GitHub profile URL (e.g., https://github.com/yourusername)</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_profile" class="btn btn-primary">
                        <?php echo empty($profile_url) ? 'Add Profile' : 'Update Profile'; ?>
                    </button>
                    <?php if (!empty($profile_url)): ?>
                        <button type="submit" name="delete_profile" class="btn btn-danger" onclick="return confirm('Are you sure you want to remove your GitHub profile?')">
                            Remove Profile
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="github-card">
            <h2>Next Steps</h2>
            <ul class="github-steps">
                <li>Add your GitHub profile URL above</li>
                <li>Go to <a href="github_repositories.php">Repositories</a> to link your coursework projects</li>
                <li>Connect repositories to specific assignments for easy submission tracking</li>
                <li>Faculty members can view your GitHub profile and repositories</li>
            </ul>
        </div>
    </div>
</body>
</html>
