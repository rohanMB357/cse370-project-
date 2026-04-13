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
$stmt = $conn->prepare("SELECT qa.*, q.title, q.total_marks, c.course_name, c.course_code
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN courses c ON q.course_id = c.id
    WHERE qa.id = ? AND qa.student_id = ?");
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

// Fetch answers with questions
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
$needs_grading = false;

foreach ($answers as $answer) {
    if ($answer['is_correct'] === null) {
        $needs_grading = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Result - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <div>
                <h1>Quiz Result</h1>
                <p><?php echo htmlspecialchars($attempt['course_code'] . ' - ' . $attempt['course_name']); ?></p>
            </div>
            <a href="my_quizzes.php" class="btn btn-secondary">Back to Quizzes</a>
        </div>
        
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h2><?php echo htmlspecialchars($attempt['title']); ?></h2>
            </div>
            <div class="card-body">
                <div class="quiz-info-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
                    <div class="info-item">
                        <div class="info-label">Attempt</div>
                        <div class="info-value">#<?php echo $attempt['attempt_number']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Submitted</div>
                        <div class="info-value"><?php echo date('M d, H:i', strtotime($attempt['submitted_at'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Marks</div>
                        <div class="info-value" style="color: #2196F3; font-weight: 600;"><?php echo $total_obtained; ?> / <?php echo $total_possible; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Score</div>
                        <div class="info-value" style="color: #4CAF50; font-weight: 700; font-size: 1.3em;"><?php echo number_format($attempt['score'], 1); ?>%</div>
                    </div>
                </div>
                
                <?php if ($needs_grading): ?>
                    <div class="alert alert-info">
                        <strong>Note:</strong> Some answers require manual grading by the instructor. 
                        Your final score may change once all answers are graded.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>Your Answers (<?php echo count($answers); ?> Questions)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($answers)): ?>
                    <div class="empty-state">
                        <p>No answers submitted.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($answers as $index => $answer): ?>
                        <div class="answer-item <?php 
                            if ($answer['is_correct'] === 1) echo 'correct';
                            elseif ($answer['is_correct'] === 0) echo 'incorrect';
                            else echo 'pending';
                        ?>" style="margin-bottom: 20px; padding: 20px; border-radius: 8px; background: #f8f9fa;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <div>
                                    <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 600;">Question <?php echo ($index + 1); ?></span>
                                    <span style="margin-left: 10px; font-weight: 600; color: #2196F3;"><?php echo $answer['marks_obtained']; ?> / <?php echo $answer['marks']; ?> marks</span>
                                </div>
                                <?php if ($answer['is_correct'] === 1): ?>
                                    <span style="background: #4CAF50; color: white; padding: 6px 16px; border-radius: 20px; font-size: 0.85em; font-weight: 600;">✓ Correct</span>
                                <?php elseif ($answer['is_correct'] === 0): ?>
                                    <span style="background: #f44336; color: white; padding: 6px 16px; border-radius: 20px; font-size: 0.85em; font-weight: 600;">✗ Incorrect</span>
                                <?php else: ?>
                                    <span style="background: #FFC107; color: #333; padding: 6px 16px; border-radius: 20px; font-size: 0.85em; font-weight: 600;">⚬ Pending</span>
                                <?php endif; ?>
                            </div>
                            
                            <p style="font-size: 1.05em; color: #333; margin-bottom: 15px; font-weight: 500;"><?php echo nl2br(htmlspecialchars($answer['question_text'])); ?></p>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div style="padding: 15px; background: white; border-radius: 6px; border-left: 4px solid #2196F3;">
                                    <div style="font-weight: 600; color: #666; margin-bottom: 8px; font-size: 0.9em;">Your Answer</div>
                                    <div style="color: #333;"><?php echo nl2br(htmlspecialchars($answer['answer_text'] ?: 'No answer provided')); ?></div>
                                </div>
                                <div style="padding: 15px; background: white; border-radius: 6px; border-left: 4px solid #4CAF50;">
                                    <div style="font-weight: 600; color: #666; margin-bottom: 8px; font-size: 0.9em;">Correct Answer</div>
                                    <div style="color: #333;"><?php echo nl2br(htmlspecialchars($answer['correct_answer'])); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
