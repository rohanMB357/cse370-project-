<?php
/**
 * AJAX API for loading messages in real-time
 * Returns JSON with new messages since last check
 */
session_start();
require_once '../DBConnect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$chat_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$last_message_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

if ($chat_user_id === 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid user']);
    exit();
}

// Fetch new messages
$stmt = $conn->prepare("SELECT m.*, u.full_name as sender_name 
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
    AND m.id > ?
    ORDER BY m.sent_at ASC");

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit();
}

$stmt->bind_param("iiiii", $user_id, $chat_user_id, $chat_user_id, $user_id, $last_message_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id' => $row['id'],
        'sender_id' => $row['sender_id'],
        'message' => $row['message'],
        'sent_at' => $row['sent_at'],
        'is_read' => $row['is_read'],
        'sender_name' => $row['sender_name']
    ];
}
$stmt->close();

// Mark incoming messages as read
if (!empty($messages)) {
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1, read_at = NOW() 
        WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("ii", $chat_user_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

echo json_encode([
    'success' => true,
    'messages' => $messages,
    'count' => count($messages)
]);
?>
