<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get list of users student can message
$new_chat_users = [];

// Get faculty from enrolled courses
$stmt = $conn->prepare("SELECT DISTINCT u.id, u.name as full_name, u.role, u.email 
                       FROM users u
                       INNER JOIN courses c ON u.id = c.faculty_id
                       INNER JOIN course_enrollments e ON c.id = e.course_id
                       WHERE e.student_id = ? AND u.id != ?");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $new_chat_users[] = $row;
    }
    $stmt->close();
}

// Get other students from same courses
$stmt = $conn->prepare("SELECT DISTINCT u.id, u.name as full_name, u.role, u.email 
                       FROM users u
                       INNER JOIN course_enrollments e1 ON u.id = e1.student_id
                       INNER JOIN course_enrollments e2 ON e1.course_id = e2.course_id
                       WHERE e2.student_id = ? AND u.id != ? AND u.role = 'Student'");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $new_chat_users[] = $row;
    }
    $stmt->close();
}

// Remove duplicates
$unique_users = [];
$seen_ids = [];
foreach ($new_chat_users as $user) {
    if (!in_array($user['id'], $seen_ids)) {
        $unique_users[] = $user;
        $seen_ids[] = $user['id'];
    }
}
$new_chat_users = $unique_users;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Message - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Start New Conversation</h1>
            <p>Select a user to start messaging</p>
        </div>

        <div class="github-card">
            <?php if (empty($new_chat_users)): ?>
                <div class="empty-state">
                    <p>No users available to message</p>
                    <small>You need to be enrolled in courses to message faculty or other students</small>
                </div>
            <?php else: ?>
                <div class="user-list">
                    <?php foreach ($new_chat_users as $user): ?>
                        <a href="chat.php?user_id=<?php echo $user['id']; ?>" class="user-list-item">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <div class="user-details">
                                    <?php echo htmlspecialchars($user['role']); ?> • 
                                    <?php echo htmlspecialchars($user['email']); ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px;">
                <a href="inbox.php" class="btn btn-secondary">← Back to Inbox</a>
            </div>
        </div>
    </div>
</body>
</html>
