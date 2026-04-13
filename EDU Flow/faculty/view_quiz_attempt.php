<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Faculty') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['attempt_id'])) {
    header("Location: manage_quizzes.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$attempt_id = $_GET['attempt_id'];

// Fetch attempt details with verification
$stmt = $conn->prepare("SELECT qa.*, q.title, q.total_marks, q.created_by, u.full_name, u.email, c.course_name, c.course_code
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN users u ON qa.student_id = u.id
    JOIN courses c ON q.course_id = c.id
    WHERE qa.id = ? AND q.created_by = ?");
if (!$stmt) {
    header("Location: manage_quizzes.php");
    exit();
}
$stmt->bind_param("ii", $attempt_id, $faculty_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_quizzes.php");
    exit();
}
$attempt = $result->fetch_assoc();

// Fetch all answers with questions
$answers = [];
$stmt = $conn->prepare("SELECT qa.*, qq.question_text, qq.question_type, qq.marks, qq.correct_answer, qq.options
    FROM quiz_answers qa
    JOIN quiz_questions qq ON qa.question_id = qq.id
    WHERE qa.attempt_id = ?
    ORDER BY qq.order_number");
if ($stmt) {
    $stmt->bind_param("i", $attempt_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $answers[] = $row;
    }
}

$total_obtained = array_sum(array_column($answers, 'marks_obtained'));
$total_possible = array_sum(array_column($answers, 'marks'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attempt - <?php echo htmlspecialchars($attempt['full_name']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="breadcrumb">
            <a href="faculty_dashboard.php">Dashboard</a> &gt; 
            <a href="manage_quizzes.php">Quizzes</a> &gt; 
            <a href="quiz_results.php?quiz_id=<?php echo $attempt['quiz_id']; ?>">Results</a> &gt;
            <span>Attempt Details</span>
        </div>
        
        <h1>Quiz Attempt Details</h1>
        
        <!-- Student Info -->
        <div class="card">
            <h2><?php echo htmlspecialchars($attempt['title']); ?></h2>
            <div class="attempt-info">
                <p><strong>Student:</strong> <?php echo htmlspecialchars($attempt['full_name']); ?> (<?php echo htmlspecialchars($attempt['email']); ?>)</p>
                <p><strong>Course:</strong> <?php echo htmlspecialchars($attempt['course_code'] . ' - ' . $attempt['course_name']); ?></p>
                <p><strong>Attempt Number:</strong> <?php echo $attempt['attempt_number']; ?></p>
                <p><strong>Started:</strong> <?php echo date('M d, Y H:i:s', strtotime($attempt['started_at'])); ?></p>
                <p><strong>Submitted:</strong> <?php echo $attempt['submitted_at'] ? date('M d, Y H:i:s', strtotime($attempt['submitted_at'])) : 'Not submitted'; ?></p>
                <p><strong>Score:</strong> <?php echo $total_obtained; ?> / <?php echo $total_possible; ?> (<?php echo number_format($attempt['score'], 2); ?>%)</p>
            </div>
        </div>
        
        <!-- Answers -->
        <div class="card">
            <h2>Answers</h2>
            
            <?php if (empty($answers)): ?>
                <p class="no-data">No answers submitted.</p>
            <?php else: ?>
                <div class="answers-list">
                    <?php foreach ($answers as $index => $answer): ?>
                        <div class="answer-item <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                            <div class="answer-header">
                                <span class="question-number">Q<?php echo ($index + 1); ?></span>
                                <span class="answer-marks">
                                    <?php echo $answer['marks_obtained']; ?> / <?php echo $answer['marks']; ?> marks
                                </span>
                                <span class="answer-status">
                                    <?php if ($answer['is_correct'] === 1): ?>
                                        ✓ Correct
                                    <?php elseif ($answer['is_correct'] === 0): ?>
                                        ✗ Incorrect
                                    <?php else: ?>
                                        ⚬ Needs Manual Grading
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <p class="question-text"><?php echo nl2br(htmlspecialchars($answer['question_text'])); ?></p>
                            
                            <?php if ($answer['options']): ?>
                                <div class="question-options">
                                    <?php 
                                    $options = json_decode($answer['options'], true);
                                    if ($options):
                                        foreach ($options as $i => $option): ?>
                                            <div class="option">
                                                <?php echo ($i + 1); ?>. <?php echo htmlspecialchars($option); ?>
                                            </div>
                                        <?php endforeach;
                                    endif;
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="answer-details">
                                <p><strong>Student's Answer:</strong> <?php echo htmlspecialchars($answer['answer_text']); ?></p>
                                <p><strong>Correct Answer:</strong> <?php echo htmlspecialchars($answer['correct_answer']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
