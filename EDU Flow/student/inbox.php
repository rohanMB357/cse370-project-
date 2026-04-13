<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get all unique conversation partners
$stmt = $conn->prepare("SELECT DISTINCT 
    CASE 
        WHEN m.sender_id = ? THEN m.receiver_id
        ELSE m.sender_id
    END as contact_id,
    u.name as full_name,
    u.email,
    u.role,
    (SELECT message FROM messages 
     WHERE (sender_id = contact_id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = contact_id)
     ORDER BY sent_at DESC LIMIT 1) as last_message,
    (SELECT sent_at FROM messages 
     WHERE (sender_id = contact_id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = contact_id)
     ORDER BY sent_at DESC LIMIT 1) as last_message_time,
    (SELECT COUNT(*) FROM messages 
     WHERE sender_id = contact_id AND receiver_id = ? AND is_read = 0) as unread_count
FROM messages m
JOIN users u ON (CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END) = u.id
WHERE m.sender_id = ? OR m.receiver_id = ?
GROUP BY contact_id, u.name, u.email, u.role
ORDER BY last_message_time DESC");

if (!$stmt) {
    die("Database error");
}

$stmt->bind_param("iiiiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$conversations = [];
while ($row = $result->fetch_assoc()) {
    $conversations[] = $row;
}
$stmt->close();

// Get list of users to start new conversation (based on role)
$new_chat_users = [];
if ($user_role === 'Student') {
    // Students can message faculty from their courses and other students
    $stmt = $conn->prepare("SELECT DISTINCT u.id, u.name as full_name, u.email, u.role
        FROM users u
        WHERE (u.role = 'Faculty' AND u.id IN (
            SELECT c.faculty_id FROM courses c 
            JOIN course_enrollments e ON c.id = e.course_id 
            WHERE e.student_id = ? AND e.status = 'Enrolled'
        ))
        OR (u.role = 'Student' AND u.id != ?)
        ORDER BY u.role DESC, u.name ASC");
    if ($stmt) {
        $stmt->bind_param("ii", $user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $new_chat_users[] = $row;
        }
        $stmt->close();
    }
} else if ($user_role === 'Faculty') {
    // Faculty can message students in their courses
    $stmt = $conn->prepare("SELECT DISTINCT u.id, u.name as full_name, u.email, u.role
        FROM users u
        JOIN course_enrollments e ON u.id = e.student_id
        JOIN courses c ON e.course_id = c.id
        WHERE c.faculty_id = ? AND e.status = 'Enrolled' AND u.role = 'Student'
        ORDER BY u.name ASC");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $new_chat_users[] = $row;
        }
        $stmt->close();
    }
}

// Get total unread count
$total_unread = array_sum(array_column($conversations, 'unread_count'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="inbox-header">
            <h1>Messages</h1>
            <a href="new_chat.php" class="btn btn-primary">
                ✉️ New Message
            </a>
        </div>
        
        <?php if ($total_unread > 0): ?>
            <div class="alert alert-info">
                You have <?php echo $total_unread; ?> unread message<?php echo $total_unread > 1 ? 's' : ''; ?>
            </div>
        <?php endif; ?>
        
        <!-- Conversations List -->
        <div class="card">
            <?php if (empty($conversations)): ?>
                <div class="empty-inbox">
                    <div class="empty-icon">💬</div>
                    <h3>No Conversations Yet</h3>
                    <p>Start a new conversation to get started!</p>
                    <button class="btn btn-primary" onclick="toggleNewChat()">
                        Start Conversation
                    </button>
                </div>
            <?php else: ?>
                <div class="conversations-list">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="chat.php?user_id=<?php echo $conv['contact_id']; ?>" 
                           class="conversation-item <?php echo $conv['unread_count'] > 0 ? 'unread' : ''; ?>">
                            <div class="conversation-avatar">
                                <?php echo strtoupper(substr($conv['full_name'], 0, 1)); ?>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="unread-badge-small"><?php echo $conv['unread_count']; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="conversation-content">
                                <div class="conversation-header">
                                    <div class="conversation-name">
                                        <?php echo htmlspecialchars($conv['full_name']); ?>
                                        <span class="conversation-role">(<?php echo htmlspecialchars($conv['role']); ?>)</span>
                                    </div>
                                    <div class="conversation-time">
                                        <?php 
                                        $time_diff = time() - strtotime($conv['last_message_time']);
                                        if ($time_diff < 60) {
                                            echo "Just now";
                                        } elseif ($time_diff < 3600) {
                                            echo floor($time_diff / 60) . "m";
                                        } elseif ($time_diff < 86400) {
                                            echo floor($time_diff / 3600) . "h";
                                        } elseif ($time_diff < 604800) {
                                            echo floor($time_diff / 86400) . "d";
                                        } else {
                                            echo date('M d', strtotime($conv['last_message_time']));
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="conversation-preview">
                                    <?php 
                                    $preview = $conv['last_message'];
                                    if (strlen($preview) > 60) {
                                        $preview = substr($preview, 0, 60) . '...';
                                    }
                                    echo htmlspecialchars($preview);
                                    ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

