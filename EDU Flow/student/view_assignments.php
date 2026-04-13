<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Verify enrollment
$stmt = $conn->prepare("SELECT c.*, u.name as faculty_name
                       FROM course_enrollments ce
                       JOIN courses c ON ce.course_id = c.id
                       JOIN users u ON c.faculty_id = u.id
                       WHERE ce.course_id = ? AND ce.student_id = ? AND ce.status = 'Active'");
$stmt->bind_param("ii", $course_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: my_courses.php');
    exit();
}

$course = $result->fetch_assoc();
$stmt->close();

// Fetch all published assignments for this course with submission status
$stmt = $conn->prepare("SELECT a.*,
                       (SELECT id FROM assignment_submissions WHERE assignment_id = a.id AND student_id = ?) as submission_id,
                       (SELECT submitted_at FROM assignment_submissions WHERE assignment_id = a.id AND student_id = ?) as submitted_at,
                       (SELECT status FROM assignment_submissions WHERE assignment_id = a.id AND student_id = ?) as submission_status
                       FROM assignments a
                       WHERE a.course_id = ? AND a.status = 'Published'
                       ORDER BY a.due_date ASC");
$stmt->bind_param("iiii", $student_id, $student_id, $student_id, $course_id);
$stmt->execute();
$assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
    <title>Assignments - <?php echo htmlspecialchars($course['course_name']); ?></title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="my_courses.php">My Courses</a> / 
            <a href="course_view.php?id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['course_code']); ?></a> / 
            Assignments
        </div>

        <div class="page-header">
            <h1>Course Assignments</h1>
            <p><?php echo htmlspecialchars($course['course_name']); ?> - Instructor: <?php echo htmlspecialchars($course['faculty_name']); ?></p>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                <div class="empty-icon">📝</div>
                <h3>No Assignments Yet</h3>
                <p>Your instructor hasn't posted any assignments for this course yet.</p>
            </div>
        <?php else: ?>
            <div class="student-assignments-list">
                <?php foreach ($assignments as $assignment): 
                    $is_overdue = strtotime($assignment['due_date']) < time() && !$assignment['submission_id'];
                    $is_late_submission = $assignment['submitted_at'] && strtotime($assignment['submitted_at']) > strtotime($assignment['due_date']);
                ?>
                    <div class="student-assignment-card <?php echo $assignment['submission_id'] ? 'submitted' : ($is_overdue ? 'overdue' : ''); ?>">
                        <div class="assignment-header">
                            <div>
                                <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                                <div class="assignment-meta-inline">
                                    <span class="due-date <?php echo $is_overdue ? 'overdue-text' : ''; ?>">
                                        Due: <?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?>
                                        <?php if ($is_overdue): ?>
                                            <strong>(OVERDUE)</strong>
                                        <?php endif; ?>
                                    </span>
                                    <span class="marks-info">Total Marks: <?php echo $assignment['total_marks']; ?></span>
                                </div>
                            </div>
                            <?php if ($assignment['submission_id']): ?>
                                <span class="submission-status-badge status-<?php echo strtolower($assignment['submission_status']); ?>">
                                    <?php 
                                    echo $is_late_submission ? '⚠️ Late Submission' : '✓ Submitted';
                                    ?>
                                </span>
                            <?php else: ?>
                                <span class="submission-status-badge status-pending">
                                    ⏳ Not Submitted
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="assignment-description">
                            <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
                        </p>
                        
                        <div class="assignment-footer">
                            <div class="assignment-info">
                                <?php if ($assignment['submitted_at']): ?>
                                    <small>Submitted on: <?php echo date('M j, Y g:i A', strtotime($assignment['submitted_at'])); ?></small>
                                <?php else: ?>
                                    <?php
                                    $time_left = strtotime($assignment['due_date']) - time();
                                    if ($time_left > 0) {
                                        $days = floor($time_left / 86400);
                                        $hours = floor(($time_left % 86400) / 3600);
                                        echo '<small class="time-left">Time left: ' . $days . ' days, ' . $hours . ' hours</small>';
                                    }
                                    ?>
                                <?php endif; ?>
                            </div>
                            <div class="assignment-actions">
                                <?php if ($assignment['submission_id']): ?>
                                    <a href="my_submissions.php#submission-<?php echo $assignment['submission_id']; ?>" 
                                       class="btn-action">View Submission</a>
                                <?php else: ?>
                                    <?php if ($is_overdue && !$assignment['allow_late_submission']): ?>
                                        <span class="text-muted">Submission closed</span>
                                    <?php else: ?>
                                        <a href="submit_assignment.php?assignment_id=<?php echo $assignment['id']; ?>" 
                                           class="btn-primary">Submit Assignment</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
