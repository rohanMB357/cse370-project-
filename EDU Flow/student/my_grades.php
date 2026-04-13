<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Fetch assignment grades
$assignment_grades = [];
$stmt = $conn->prepare("SELECT asub.*, a.title as assignment_title, a.total_marks, a.due_date,
                       c.course_name, c.course_code, u.name as graded_by_name
                       FROM assignment_submissions asub 
                       JOIN assignments a ON asub.assignment_id = a.id 
                       JOIN courses c ON a.course_id = c.id
                       LEFT JOIN users u ON asub.graded_by = u.id
                       WHERE asub.student_id = ? AND asub.status = 'Graded'
                       ORDER BY asub.graded_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $assignment_grades[] = $row;
    }
    $stmt->close();
}

// Fetch quiz grades
$quiz_grades = [];
$stmt = $conn->prepare("SELECT qa.*, q.title as quiz_title, q.total_marks,
                       c.course_name, c.course_code
                       FROM quiz_attempts qa 
                       JOIN quizzes q ON qa.quiz_id = q.id 
                       JOIN courses c ON q.course_id = c.id
                       WHERE qa.student_id = ? AND qa.status = 'Submitted'
                       ORDER BY qa.submitted_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $quiz_grades[] = $row;
    }
    $stmt->close();
}

// Calculate statistics
$total_assignments = count($assignment_grades);
$total_quizzes = count($quiz_grades);

$assignment_total_marks = 0;
$assignment_obtained_marks = 0;
foreach ($assignment_grades as $grade) {
    $assignment_total_marks += $grade['total_marks'];
    $assignment_obtained_marks += $grade['marks_obtained'];
}

$quiz_total_marks = 0;
$quiz_obtained_marks = 0;
foreach ($quiz_grades as $grade) {
    $quiz_total_marks += $grade['total_marks'];
    $quiz_obtained_marks += $grade['score'];
}

$overall_total = $assignment_total_marks + $quiz_total_marks;
$overall_obtained = $assignment_obtained_marks + $quiz_obtained_marks;
$overall_percentage = $overall_total > 0 ? ($overall_obtained / $overall_total) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <div>
                <h1>📊 My Grades & Feedback</h1>
                <p>View your performance across all courses</p>
            </div>
        </div>

        <!-- Overall Statistics -->
        <div class="quiz-info-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 30px;">
            <div class="info-item" style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-align: center;">
                <div style="font-size: 2.5em; margin-bottom: 10px;">📝</div>
                <div class="info-value" style="font-size: 2em; font-weight: 700; color: #667eea;"><?php echo $total_assignments; ?></div>
                <div class="info-label">Graded Assignments</div>
            </div>

            <div class="info-item" style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-align: center;">
                <div style="font-size: 2.5em; margin-bottom: 10px;">🎯</div>
                <div class="info-value" style="font-size: 2em; font-weight: 700; color: #667eea;"><?php echo $total_quizzes; ?></div>
                <div class="info-label">Completed Quizzes</div>
            </div>

            <div class="info-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3); text-align: center; color: white;">
                <div style="font-size: 2.5em; margin-bottom: 10px;">⭐</div>
                <div style="font-size: 2em; font-weight: 700; color: white;"><?php echo number_format($overall_percentage, 1); ?>%</div>
                <div style="font-size: 0.9em; opacity: 0.95; font-weight: 600;">Overall Performance</div>
                <div style="font-size: 0.85em; opacity: 0.9; margin-top: 5px;">
                    <?php echo number_format($overall_obtained, 1); ?> / <?php echo number_format($overall_total, 1); ?> marks
                </div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div style="display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #e0e0e0; padding-bottom: 0;">
            <a href="?filter=all" style="padding: 12px 24px; text-decoration: none; color: <?php echo $filter == 'all' ? '#667eea' : '#666'; ?>; font-weight: 600; border-bottom: 3px solid <?php echo $filter == 'all' ? '#667eea' : 'transparent'; ?>; margin-bottom: -2px;">
                All Grades
            </a>
            <a href="?filter=assignments" style="padding: 12px 24px; text-decoration: none; color: <?php echo $filter == 'assignments' ? '#667eea' : '#666'; ?>; font-weight: 600; border-bottom: 3px solid <?php echo $filter == 'assignments' ? '#667eea' : 'transparent'; ?>; margin-bottom: -2px;">
                Assignments (<?php echo $total_assignments; ?>)
            </a>
            <a href="?filter=quizzes" style="padding: 12px 24px; text-decoration: none; color: <?php echo $filter == 'quizzes' ? '#667eea' : '#666'; ?>; font-weight: 600; border-bottom: 3px solid <?php echo $filter == 'quizzes' ? '#667eea' : 'transparent'; ?>; margin-bottom: -2px;">
                Quizzes (<?php echo $total_quizzes; ?>)
            </a>
        </div>

        <!-- Assignment Grades -->
        <?php if ($filter == 'all' || $filter == 'assignments'): ?>
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <h2>📝 Assignment Grades</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($assignment_grades)): ?>
                        <div class="empty-state">
                            <p>No graded assignments yet</p>
                            <p style="color: #666; font-size: 0.9em;">Your assignment grades will appear here once faculty grades your submissions</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($assignment_grades as $grade): 
                            $percentage = ($grade['marks_obtained'] / $grade['total_marks']) * 100;
                            $grade_class = $percentage >= 80 ? 'excellent' : ($percentage >= 60 ? 'good' : ($percentage >= 40 ? 'average' : 'poor'));
                            $badge_color = $percentage >= 80 ? '#4CAF50' : ($percentage >= 60 ? '#2196F3' : ($percentage >= 40 ? '#FFC107' : '#f44336'));
                        ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid <?php echo $badge_color; ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                            <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.85em; font-weight: 600;">
                                                <?php echo htmlspecialchars($grade['course_code']); ?>
                                            </span>
                                            <h3 style="margin: 0; font-size: 1.1em; color: #333;">
                                                <?php echo htmlspecialchars($grade['assignment_title']); ?>
                                            </h3>
                                        </div>
                                        <p style="color: #666; font-size: 0.9em; margin: 0;"><?php echo htmlspecialchars($grade['course_name']); ?></p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="background: <?php echo $badge_color; ?>; color: white; padding: 8px 16px; border-radius: 20px; font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">
                                            <?php echo number_format($percentage, 1); ?>%
                                        </div>
                                        <div style="font-size: 0.9em; color: #666;">
                                            <?php echo number_format($grade['marks_obtained'], 1); ?> / <?php echo number_format($grade['total_marks'], 1); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 12px;">
                                    <div>
                                        <div style="font-size: 0.85em; color: #666; margin-bottom: 4px;">Due Date</div>
                                        <div style="font-weight: 600; color: #333;"><?php echo date('M j, Y', strtotime($grade['due_date'])); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.85em; color: #666; margin-bottom: 4px;">Submitted</div>
                                        <div style="font-weight: 600; color: #333;"><?php echo date('M j, Y', strtotime($grade['submitted_at'])); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.85em; color: #666; margin-bottom: 4px;">Graded By</div>
                                        <div style="font-weight: 600; color: #333;"><?php echo htmlspecialchars($grade['graded_by_name'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>

                                <?php if (!empty($grade['feedback'])): ?>
                                    <div style="background: white; padding: 15px; border-radius: 6px; border-left: 3px solid #667eea; margin-top: 12px;">
                                        <div style="font-weight: 600; color: #667eea; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                                            <span>📋</span> Faculty Feedback
                                        </div>
                                        <div style="color: #555; line-height: 1.6;">
                                            <?php echo nl2br(htmlspecialchars($grade['feedback'])); ?>
                                        </div>
                                        <div style="font-size: 0.85em; color: #999; margin-top: 8px;">
                                            Graded on: <?php echo date('M j, Y g:i A', strtotime($grade['graded_at'])); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="background: white; padding: 12px; border-radius: 6px; text-align: center; color: #999; font-style: italic; font-size: 0.9em;">
                                        No feedback provided
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quiz Grades -->
        <?php if ($filter == 'all' || $filter == 'quizzes'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>🎯 Quiz Grades</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($quiz_grades)): ?>
                        <div class="empty-state">
                            <p>No completed quizzes yet</p>
                            <p style="color: #666; font-size: 0.9em;">Your quiz scores will appear here once you complete quizzes</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($quiz_grades as $grade): 
                            $percentage = $grade['total_marks'] > 0 ? ($grade['score'] / $grade['total_marks']) * 100 : 0;
                            $passed = $percentage >= 50;
                            $badge_color = $percentage >= 80 ? '#4CAF50' : ($percentage >= 60 ? '#2196F3' : ($percentage >= 40 ? '#FFC107' : '#f44336'));
                        ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid <?php echo $badge_color; ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                            <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.85em; font-weight: 600;">
                                                <?php echo htmlspecialchars($grade['course_code']); ?>
                                            </span>
                                            <h3 style="margin: 0; font-size: 1.1em; color: #333;">
                                                <?php echo htmlspecialchars($grade['quiz_title']); ?>
                                            </h3>
                                            <span style="background: #e0e0e0; color: #666; padding: 4px 10px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">
                                                Attempt #<?php echo $grade['attempt_number']; ?>
                                            </span>
                                        </div>
                                        <p style="color: #666; font-size: 0.9em; margin: 0;"><?php echo htmlspecialchars($grade['course_name']); ?></p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="background: <?php echo $badge_color; ?>; color: white; padding: 8px 16px; border-radius: 20px; font-weight: 700; font-size: 1.2em; margin-bottom: 5px;">
                                            <?php echo number_format($percentage, 1); ?>%
                                        </div>
                                        <div style="font-size: 0.9em; color: #666;">
                                            <?php echo number_format($grade['score'], 1); ?> / <?php echo number_format($grade['total_marks'], 1); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <div style="font-size: 0.85em; color: #666; margin-bottom: 4px;">Submitted</div>
                                        <div style="font-weight: 600; color: #333;"><?php echo date('M j, Y g:i A', strtotime($grade['submitted_at'])); ?></div>
                                    </div>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <span style="background: <?php echo $passed ? '#4CAF50' : '#f44336'; ?>; color: white; padding: 6px 16px; border-radius: 20px; font-size: 0.9em; font-weight: 600;">
                                            <?php echo $passed ? '✓ PASS' : '✗ FAIL'; ?>
                                        </span>
                                        <a href="quiz_result.php?attempt_id=<?php echo $grade['id']; ?>" class="btn btn-secondary" style="font-size: 0.9em; padding: 6px 16px;">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
