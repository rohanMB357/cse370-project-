<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$faculty_id = $_SESSION['user_id'];

// Get list of students from faculty's courses
$new_chat_users = [];
$stmt = $conn->prepare("SELECT DISTINCT u.id, u.name as full_name, u.role, u.email 
                       FROM users u
                       INNER JOIN course_enrollments e ON u.id = e.student_id
                       INNER JOIN courses c ON e.course_id = c.id
                       WHERE c.faculty_id = ? AND u.id != ?
                       ORDER BY u.name");
if ($stmt) {
    $stmt->bind_param("ii", $faculty_id, $faculty_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $new_chat_users[] = $row;
    }
    $stmt->close();
}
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
            <p>Select a student to start messaging</p>
        </div>

        <div class="github-card">
            <?php if (empty($new_chat_users)): ?>
                <div class="empty-state">
                    <p>No students available to message</p>
                    <small>Students from your courses will appear here</small>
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
