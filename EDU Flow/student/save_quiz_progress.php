<?php
session_start();
require_once '../DBConnect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_POST['attempt_id']) || !isset($_POST['save_progress'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$student_id = $_SESSION['user_id'];
$attempt_id = $_POST['attempt_id'];

// Verify attempt
$stmt = $conn->prepare("SELECT qa.*, q.id as quiz_id FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id
    WHERE qa.id = ? AND qa.student_id = ? AND qa.status = 'In Progress'");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}
$stmt->bind_param("ii", $attempt_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid attempt']);
    exit();
}
$attempt = $result->fetch_assoc();

// Fetch all questions
$stmt = $conn->prepare("SELECT id FROM quiz_questions WHERE quiz_id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}
$stmt->bind_param("i", $attempt['quiz_id']);
$stmt->execute();
$result = $stmt->get_result();
$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = $row['id'];
}

// Save answers
foreach ($questions as $question_id) {
    $answer_key = 'answer_' . $question_id;
    if (isset($_POST[$answer_key])) {
        $answer_text = trim($_POST[$answer_key]);
        
        // Check if answer exists
        $stmt = $conn->prepare("SELECT id FROM quiz_answers WHERE attempt_id = ? AND question_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $attempt_id, $question_id);
            $stmt->execute();
            $existing = $stmt->get_result();
            
            if ($existing->num_rows > 0) {
                // Update
                $stmt = $conn->prepare("UPDATE quiz_answers SET answer_text = ? WHERE attempt_id = ? AND question_id = ?");
                if ($stmt) {
                    $stmt->bind_param("sii", $answer_text, $attempt_id, $question_id);
                    $stmt->execute();
                }
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO quiz_answers (attempt_id, question_id, answer_text) VALUES (?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("iis", $attempt_id, $question_id, $answer_text);
                    $stmt->execute();
                }
            }
        }
    }
}

echo json_encode(['success' => true, 'message' => 'Progress saved']);
?>
