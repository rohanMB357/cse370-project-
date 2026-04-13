<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Faculty') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['quiz_id'])) {
    header("Location: manage_quizzes.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$quiz_id = $_GET['quiz_id'];

// Verify quiz ownership
$stmt = $conn->prepare("SELECT q.*, c.course_name, c.course_code FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ? AND q.created_by = ?");
if (!$stmt) {
    header("Location: manage_quizzes.php");
    exit();
}
$stmt->bind_param("ii", $quiz_id, $faculty_id);
$stmt->execute();
$quiz_result = $stmt->get_result();

if ($quiz_result->num_rows === 0) {
    header("Location: manage_quizzes.php");
    exit();
}
$quiz = $quiz_result->fetch_assoc();

// Fetch all attempts with student details
$attempts = [];
$stmt = $conn->prepare("SELECT qa.*, u.name as full_name, u.email,
    (SELECT COUNT(*) FROM quiz_answers WHERE attempt_id = qa.id) as answers_count
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.submitted_at DESC, qa.started_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $attempts[] = $row;
    }
}

// Fetch all attempts with student details and answers
$attempts = [];
$stmt = $conn->prepare("SELECT qa.*, u.name as full_name, u.email
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.submitted_at DESC, qa.started_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Fetch answers for this attempt
        $answers_stmt = $conn->prepare("SELECT qa.*, qq.question_text, qq.correct_answer, qq.marks 
            FROM quiz_answers qa 
            JOIN quiz_questions qq ON qa.question_id = qq.id 
            WHERE qa.attempt_id = ?");
        $answers_stmt->bind_param("i", $row['id']);
        $answers_stmt->execute();
        $answers_result = $answers_stmt->get_result();
        $row['answers'] = [];
        while ($answer = $answers_result->fetch_assoc()) {
            $row['answers'][] = $answer;
        }
        $attempts[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <div>
                <h1><?php echo htmlspecialchars($quiz['title']); ?> - Results</h1>
                <p><?php echo htmlspecialchars($quiz['course_code'] . ' - ' . $quiz['course_name']); ?></p>
            </div>
            <a href="manage_quizzes.php" class="btn btn-secondary">Back to Quizzes</a>
        </div>
        
        <!-- Attempts List -->
        <div class="card">
            <div class="card-header">
                <h2>All Attempts (<?php echo count($attempts); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($attempts)): ?>
                    <div class="empty-state">
                        <p>No attempts yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($attempts as $attempt): ?>
                        <div class="quiz-item-card" style="margin-bottom: 25px;">
                            <div class="quiz-card-header">
                                <div>
                                    <h3><?php echo htmlspecialchars($attempt['full_name']); ?></h3>
                                    <p class="quiz-meta">
                                        <?php echo htmlspecialchars($attempt['email']); ?> | 
                                        Attempt #<?php echo $attempt['attempt_number']; ?> | 
                                        Started: <?php echo date('M d, Y H:i', strtotime($attempt['started_at'])); ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $attempt['status'])); ?>">
                                        <?php echo $attempt['status']; ?>
                                    </span>
                                    <?php if ($attempt['score'] !== null): ?>
                                        <div style="margin-top: 8px; font-size: 20px; font-weight: 600; color: #667eea;">
                                            <?php echo number_format($attempt['score'], 2); ?>%
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($attempt['answers'])): ?>
                                <div style="margin-top: 15px;">
                                    <h4 style="margin-bottom: 10px; color: #333;">Answers:</h4>
                                    <?php foreach ($attempt['answers'] as $index => $answer): ?>
                                        <div style="background: #f8f9fa; padding: 12px; margin-bottom: 10px; border-radius: 8px; border-left: 3px solid <?php echo $answer['is_correct'] ? '#4caf50' : '#f44336'; ?>;">
                                            <div style="font-weight: 600; margin-bottom: 5px;">Q<?php echo ($index + 1); ?>: <?php echo htmlspecialchars($answer['question_text']); ?></div>
                                            <div style="margin-bottom: 3px;"><strong>Student Answer:</strong> <?php echo htmlspecialchars($answer['answer_text']); ?></div>
                                            <div style="margin-bottom: 3px;"><strong>Correct Answer:</strong> <?php echo htmlspecialchars($answer['correct_answer']); ?></div>
                                            <div><strong>Marks:</strong> <?php echo $answer['marks_awarded'] ?? 0; ?> / <?php echo $answer['marks'] ?? 0; ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: #999; font-style: italic;">No answers submitted yet</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
