<?php
session_start();
require_once '../DBConnect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$assignments = [];

if (isset($_GET['course_id']) && is_numeric($_GET['course_id'])) {
    $course_id = intval($_GET['course_id']);
    
    $stmt = $conn->prepare("SELECT id, title FROM assignments WHERE course_id = ? ORDER BY title");
    if ($stmt) {
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $assignments[] = [
                'id' => $row['id'],
                'title' => $row['title']
            ];
        }
        $stmt->close();
    }
}

echo json_encode([
    'success' => true,
    'assignments' => $assignments
]);
?>
