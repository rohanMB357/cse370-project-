<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_POST['attempt_id']) && !isset($_GET['attempt_id'])) {
    header("Location: my_quizzes.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$attempt_id = isset($_POST['attempt_id']) ? $_POST['attempt_id'] : $_GET['attempt_id'];
$auto_submit = isset($_GET['auto_submit']) ? true : false;

// Fetch attempt details
$stmt = $conn->prepare("SELECT qa.*, q.id as quiz_id FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id
    WHERE qa.id = ? AND qa.student_id = ? AND qa.status = 'In Progress'");
if (!$stmt) {
    header("Location: my_quizzes.php");
    exit();
}
$stmt->bind_param("ii", $attempt_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: my_quizzes.php");
    exit();
}
$attempt = $result->fetch_assoc();

// Fetch all questions
$stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
if (!$stmt) {
    header("Location: my_quizzes.php");
    exit();
}
$stmt->bind_param("i", $attempt['quiz_id']);
$stmt->execute();
$result = $stmt->get_result();
$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[$row['id']] = $row;
}

// Process answers
$total_marks_obtained = 0;
$total_marks_possible = 0;

foreach ($questions as $question_id => $question) {
    $answer_key = 'answer_' . $question_id;
    $answer_text = isset($_POST[$answer_key]) ? trim($_POST[$answer_key]) : '';
    
    $total_marks_possible += $question['marks'];
    
    // Check if answer exists
    $stmt = $conn->prepare("SELECT id FROM quiz_answers WHERE attempt_id = ? AND question_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $attempt_id, $question_id);
        $stmt->execute();
        $existing = $stmt->get_result();
        
        if ($existing->num_rows > 0) {
            // Update existing answer
            $stmt = $conn->prepare("UPDATE quiz_answers SET answer_text = ? WHERE attempt_id = ? AND question_id = ?");
            if ($stmt) {
                $stmt->bind_param("sii", $answer_text, $attempt_id, $question_id);
                $stmt->execute();
            }
        } else {
            // Insert new answer
            $stmt = $conn->prepare("INSERT INTO quiz_answers (attempt_id, question_id, answer_text) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("iis", $attempt_id, $question_id, $answer_text);
                $stmt->execute();
            }
        }
    }
    
    // Auto-grade
    $is_correct = 0;
    $marks_obtained = 0;
    
    // Case-insensitive comparison for all question types (simplified to Short Answer)
    if (strcasecmp(trim($answer_text), trim($question['correct_answer'])) === 0) {
        $is_correct = 1;
        $marks_obtained = $question['marks'];
    }
    
    // Update grading
    $stmt = $conn->prepare("UPDATE quiz_answers SET is_correct = ?, marks_obtained = ? WHERE attempt_id = ? AND question_id = ?");
    if ($stmt) {
        $stmt->bind_param("idii", $is_correct, $marks_obtained, $attempt_id, $question_id);
        $stmt->execute();
    }
    
    $total_marks_obtained += $marks_obtained;
}

// Calculate score percentage
$score = ($total_marks_possible > 0) ? ($total_marks_obtained / $total_marks_possible * 100) : 0;

// Update attempt status
$submitted_at = date('Y-m-d H:i:s');
$stmt = $conn->prepare("UPDATE quiz_attempts SET status = 'Submitted', submitted_at = ?, score = ? WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("sdi", $submitted_at, $score, $attempt_id);
    $stmt->execute();
}

// Redirect to results
header("Location: quiz_result.php?attempt_id=" . $attempt_id);
exit();
?>
