<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch all available quizzes from enrolled courses
$quizzes = [];
$stmt = $conn->prepare("SELECT q.*, c.course_name, c.course_code, u.name as faculty_name,
    (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as question_count,
    (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ?) as my_attempts,
    (SELECT MAX(score) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ?) as best_score
    FROM quizzes q
    JOIN courses c ON q.course_id = c.id
    JOIN users u ON q.created_by = u.id
    JOIN course_enrollments e ON c.id = e.course_id
    WHERE e.student_id = ? AND q.status = 'Published'
    ORDER BY q.end_time DESC");
if ($stmt) {
    $stmt->bind_param("iii", $student_id, $student_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $quizzes[] = $row;
    }
    $stmt->close();
}

$current_time = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Quizzes - EDU Flow</title>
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
                <h1>My Quizzes</h1>
                <p>View and take available quizzes from your courses</p>
            </div>
        </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (empty($quizzes)): ?>
            <div class="card">
                <div class="empty-state">
                    <p>No quizzes available yet.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="quiz-list">
                <?php foreach ($quizzes as $quiz): ?>
                    <?php 
                    $start_time = strtotime($quiz['start_time']);
                    $end_time = strtotime($quiz['end_time']);
                    $is_available = ($current_time >= $start_time && $current_time <= $end_time);
                    $is_upcoming = ($current_time < $start_time);
                    $is_expired = ($current_time > $end_time);
                    $can_attempt = ($is_available && $quiz['my_attempts'] < $quiz['attempts_allowed'] && $quiz['question_count'] > 0);
                    ?>
                    
                    <div class="quiz-item-card">
                        <div class="quiz-card-header">
                            <div>
                                <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                                <p class="quiz-meta">
                                    <?php echo htmlspecialchars($quiz['course_code'] . ' - ' . $quiz['course_name']); ?>
                                </p>
                            </div>
                            <?php if ($is_upcoming): ?>
                                <span class="status-badge status-draft">Upcoming</span>
                            <?php elseif ($is_expired): ?>
                                <span class="status-badge status-closed">Closed</span>
                            <?php elseif ($can_attempt): ?>
                                <span class="status-badge status-published">Available</span>
                            <?php else: ?>
                                <span class="status-badge status-closed">Attempted</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($quiz['description']): ?>
                            <p class="quiz-description"><?php echo htmlspecialchars($quiz['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="quiz-info-grid">
                            <div class="info-item">
                                <span class="info-label">Questions</span>
                                <span class="info-value"><?php echo $quiz['question_count']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Duration</span>
                                <span class="info-value"><?php echo $quiz['duration_minutes']; ?> min</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Total Marks</span>
                                <span class="info-value"><?php echo $quiz['total_marks']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Attempts</span>
                                <span class="info-value"><?php echo $quiz['my_attempts']; ?> / <?php echo $quiz['attempts_allowed']; ?></span>
                            </div>
                        </div>
                        
                        <div class="quiz-dates">
                            <span><strong>Start:</strong> <?php echo date('M d, Y H:i', $start_time); ?></span>
                            <span><strong>End:</strong> <?php echo date('M d, Y H:i', $end_time); ?></span>
                        </div>
                        
                        <?php if ($quiz['best_score'] !== null): ?>
                            <div style="margin-top: 15px; padding: 10px; background: #e8f5e9; border-radius: 8px; border-left: 3px solid #4caf50;">
                                <strong style="color: #2e7d32;">Best Score:</strong> <span style="color: #1b5e20; font-weight: 600;"><?php echo number_format($quiz['best_score'], 2); ?>%</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="quiz-actions">
                            <?php if ($can_attempt): ?>
                                <a href="start_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-primary"
                                   onclick="return confirm('Start this quiz now? The timer will begin immediately.');">
                                    Start Quiz
                                </a>
                            <?php elseif ($is_upcoming): ?>
                                <button class="btn btn-secondary" disabled>
                                    Starts <?php echo date('M d, H:i', $start_time); ?>
                                </button>
                            <?php elseif ($is_expired): ?>
                                <button class="btn btn-secondary" disabled>Quiz Ended</button>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>No Attempts Left</button>
                            <?php endif; ?>
                            
                            <?php if ($quiz['my_attempts'] > 0): ?>
                                <a href="quiz_result.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-secondary">View Results</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
