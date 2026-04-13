<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Handle sending new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : 'Chat';
    
    if (!empty($receiver_id) && !empty($message)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("iiss", $user_id, $receiver_id, $subject, $message);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    // Redirect to conversation
    header("Location: chat.php?user_id=" . $receiver_id);
    exit();
}

// Get conversation partner
$chat_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($chat_user_id === 0) {
    header('Location: inbox.php');
    exit();
}

// Fetch conversation partner details
$stmt = $conn->prepare("SELECT id, name as full_name, email, role FROM users WHERE id = ?");
if (!$stmt) {
    header('Location: inbox.php');
    exit();
}
$stmt->bind_param("i", $chat_user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: inbox.php');
    exit();
}
$chat_user = $result->fetch_assoc();
$stmt->close();

// Mark all messages from this user as read
$stmt = $conn->prepare("UPDATE messages SET is_read = 1, read_at = NOW() WHERE sender_id = ? AND receiver_id = ?");
if ($stmt) {
    $stmt->bind_param("ii", $chat_user_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch conversation messages
$stmt = $conn->prepare("SELECT m.*, u.name as sender_name 
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.sent_at ASC");
if (!$stmt) {
    die("Database error");
}
$stmt->bind_param("iiii", $user_id, $chat_user_id, $chat_user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($chat_user['full_name']); ?> - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="breadcrumb">
            <a href="inbox.php">← Back to Inbox</a>
        </div>
        
        <div class="chat-container">
            <!-- Chat Header -->
            <div class="chat-header">
                <div class="chat-user-info">
                    <div class="chat-avatar">
                        <?php echo strtoupper(substr($chat_user['full_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h2><?php echo htmlspecialchars($chat_user['full_name']); ?></h2>
                        <p class="chat-user-role"><?php echo htmlspecialchars($chat_user['role']); ?> • <?php echo htmlspecialchars($chat_user['email']); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Chat Messages -->
            <div class="chat-messages" id="chatMessages">
                <?php if (empty($messages)): ?>
                    <div class="chat-empty-state">
                        <div class="empty-icon">💬</div>
                        <p>Start a conversation with <?php echo htmlspecialchars($chat_user['full_name']); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="chat-message <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                            <div class="chat-message-bubble">
                                <div class="chat-message-text">
                                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                </div>
                                <div class="chat-message-time">
                                    <?php 
                                    $time_diff = time() - strtotime($msg['sent_at']);
                                    if ($time_diff < 60) {
                                        echo "Just now";
                                    } elseif ($time_diff < 3600) {
                                        echo floor($time_diff / 60) . "m ago";
                                    } elseif ($time_diff < 86400) {
                                        echo floor($time_diff / 3600) . "h ago";
                                    } else {
                                        echo date('M d, g:i A', strtotime($msg['sent_at']));
                                    }
                                    ?>
                                    <?php if ($msg['sender_id'] == $user_id && $msg['is_read']): ?>
                                        <span class="read-indicator">✓✓</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Chat Input -->
            <div class="chat-input-container">
                <form method="POST" class="chat-input-form" id="chatForm">
                    <input type="hidden" name="receiver_id" value="<?php echo $chat_user_id; ?>">
                    <textarea name="message" 
                              id="messageInput" 
                              class="chat-input" 
                              placeholder="Type a message..." 
                              rows="1"
                              required></textarea>
                    <button type="submit" name="send_message" class="chat-send-btn">
                        <span class="send-icon">➤</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
