<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['attempt_id'])) {
    header("Location: my_quizzes.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$attempt_id = $_GET['attempt_id'];

// Fetch attempt details
$stmt = $conn->prepare("SELECT qa.*, q.title, q.duration_minutes, q.total_marks, c.course_name, c.course_code
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN courses c ON q.course_id = c.id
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

// Calculate time remaining
$started_at = strtotime($attempt['started_at']);
$duration_seconds = $attempt['duration_minutes'] * 60;
$end_time = $started_at + $duration_seconds;
$time_remaining = $end_time - time();

if ($time_remaining <= 0) {
    // Auto-submit if time expired
    header("Location: submit_quiz.php?attempt_id=" . $attempt_id . "&auto_submit=1");
    exit();
}

// Fetch questions
$questions = [];
$stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY order_number");
if ($stmt) {
    $stmt->bind_param("i", $attempt['quiz_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
}

// Fetch existing answers
$saved_answers = [];
$stmt = $conn->prepare("SELECT question_id, answer_text FROM quiz_answers WHERE attempt_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $attempt_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $saved_answers[$row['question_id']] = $row['answer_text'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($attempt['title']); ?> - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .timer-container {
            position: fixed;
            top: 80px;
            right: 20px;
            background: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .timer {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        .timer.warning {
            color: #e74c3c;
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Timer Display -->
    <div class="timer-container">
        <div class="timer-label">Time Remaining:</div>
        <div class="timer" id="timer"><?php echo gmdate('H:i:s', $time_remaining); ?></div>
    </div>
    
    <div class="container" style="margin-top: 20px;">
        <div class="breadcrumb">
            <a href="student_dashboard.php">Dashboard</a> &gt; 
            <a href="my_quizzes.php">Quizzes</a> &gt; 
            <span>Take Quiz</span>
        </div>
        
        <h1><?php echo htmlspecialchars($attempt['title']); ?></h1>
        <p class="quiz-meta">
            <?php echo htmlspecialchars($attempt['course_code'] . ' - ' . $attempt['course_name']); ?> | 
            Attempt #<?php echo $attempt['attempt_number']; ?> | 
            Total Marks: <?php echo $attempt['total_marks']; ?>
        </p>
        
        <div class="alert alert-info">
            <strong>Instructions:</strong> Answer all questions and click "Submit Quiz" when done. 
            The quiz will auto-submit when time expires.
        </div>
        
        <form method="POST" action="submit_quiz.php" id="quizForm">
            <input type="hidden" name="attempt_id" value="<?php echo $attempt_id; ?>">
            
            <?php foreach ($questions as $index => $question): ?>
                <div class="card question-card">
                    <div class="question-header">
                        <span class="question-number">Question <?php echo ($index + 1); ?></span>
                        <span class="question-marks"><?php echo $question['marks']; ?> mark(s)</span>
                    </div>
                    
                    <p class="question-text"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
                    
                    <?php if ($question['question_type'] === 'Multiple Choice'): ?>
                        <?php 
                        $options = json_decode($question['options'], true);
                        if ($options):
                        ?>
                            <div class="quiz-options">
                                <?php foreach ($options as $i => $option): ?>
                                    <label class="option-label">
                                        <input type="radio" 
                                               name="answer_<?php echo $question['id']; ?>" 
                                               value="<?php echo htmlspecialchars($option); ?>"
                                               <?php echo (isset($saved_answers[$question['id']]) && $saved_answers[$question['id']] === $option) ? 'checked' : ''; ?>>
                                        <?php echo htmlspecialchars($option); ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                    <?php elseif ($question['question_type'] === 'True/False'): ?>
                        <div class="quiz-options">
                            <label class="option-label">
                                <input type="radio" 
                                       name="answer_<?php echo $question['id']; ?>" 
                                       value="True"
                                       <?php echo (isset($saved_answers[$question['id']]) && $saved_answers[$question['id']] === 'True') ? 'checked' : ''; ?>>
                                True
                            </label>
                            <label class="option-label">
                                <input type="radio" 
                                       name="answer_<?php echo $question['id']; ?>" 
                                       value="False"
                                       <?php echo (isset($saved_answers[$question['id']]) && $saved_answers[$question['id']] === 'False') ? 'checked' : ''; ?>>
                                False
                            </label>
                        </div>
                        
                    <?php else: // Short Answer ?>
                        <textarea name="answer_<?php echo $question['id']; ?>" 
                                  rows="4" 
                                  class="answer-textarea" 
                                  placeholder="Enter your answer here..."><?php echo isset($saved_answers[$question['id']]) ? htmlspecialchars($saved_answers[$question['id']]) : ''; ?></textarea>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <div class="quiz-submit-section">
                <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Submit your quiz? You cannot change answers after submission.');">
                    Submit Quiz
                </button>
                <button type="button" class="btn btn-secondary" onclick="saveProgress()">
                    Save Progress
                </button>
            </div>
        </form>
    </div>

