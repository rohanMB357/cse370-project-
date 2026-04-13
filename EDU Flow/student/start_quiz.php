<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['quiz_id'])) {
    header("Location: my_quizzes.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$quiz_id = $_GET['quiz_id'];

// Fetch quiz details and verify enrollment
$stmt = $conn->prepare("SELECT q.*, c.course_name, c.course_code,
    (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ?) as my_attempts
    FROM quizzes q
    JOIN courses c ON q.course_id = c.id
    JOIN course_enrollments e ON c.id = e.course_id
    WHERE q.id = ? AND e.student_id = ? AND q.status = 'Published'");
if (!$stmt) {
    header("Location: my_quizzes.php");
    exit();
}
$stmt->bind_param("iii", $student_id, $quiz_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: my_quizzes.php");
    exit();
}
$quiz = $result->fetch_assoc();

// Check time availability
$current_time = time();
$start_time = strtotime($quiz['start_time']);
$end_time = strtotime($quiz['end_time']);

if ($current_time < $start_time) {
    $_SESSION['error'] = "Quiz hasn't started yet.";
    header("Location: my_quizzes.php");
    exit();
}

if ($current_time > $end_time) {
    $_SESSION['error'] = "Quiz has ended.";
    header("Location: my_quizzes.php");
    exit();
}

// Check attempts
if ($quiz['my_attempts'] >= $quiz['attempts_allowed']) {
    $_SESSION['error'] = "You have used all your attempts.";
    header("Location: my_quizzes.php");
    exit();
}

// Create new attempt
$attempt_number = $quiz['my_attempts'] + 1;
$started_at = date('Y-m-d H:i:s');
$stmt = $conn->prepare("INSERT INTO quiz_attempts (quiz_id, student_id, attempt_number, status, started_at) VALUES (?, ?, ?, 'In Progress', ?)");
if (!$stmt) {
    $_SESSION['error'] = "Error starting quiz: " . $conn->error;
    header("Location: my_quizzes.php");
    exit();
}
$stmt->bind_param("iiis", $quiz_id, $student_id, $attempt_number, $started_at);
if (!$stmt->execute()) {
    $_SESSION['error'] = "Error creating quiz attempt: " . $stmt->error;
    header("Location: my_quizzes.php");
    exit();
}
$attempt_id = $stmt->insert_id;

// Redirect to take quiz
header("Location: take_quiz.php?attempt_id=" . $attempt_id);
exit();
?>