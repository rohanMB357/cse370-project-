<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch enrolled courses
$stmt = $conn->prepare("SELECT c.*, u.name as faculty_name,
                       ce.enrollment_date,
                       (SELECT COUNT(*) FROM assignments WHERE course_id = c.id AND status = 'Published') as assignment_count,
                       (SELECT COUNT(*) FROM assignment_submissions asub 
                        JOIN assignments a ON asub.assignment_id = a.id 
                        WHERE a.course_id = c.id AND asub.student_id = ?) as submitted_count
                       FROM course_enrollments ce
                       JOIN courses c ON ce.course_id = c.id
                       JOIN users u ON c.faculty_id = u.id
                       WHERE ce.student_id = ? AND ce.status = 'Active'
                       ORDER BY ce.enrollment_date DESC");
$stmt->bind_param("ii", $student_id, $student_id);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title>My Courses - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    </nav>

    <div class="main-container">
        <div class="page-header">
            <div>
                <h1>My Courses</h1>
                <p>Access your courses and materials</p>
            </div>
            <a href="enroll_course.php" class="btn btn-primary">+ Enroll in New Course</a>
        </div>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <div class="empty-icon">📚</div>
                <h3>No Courses Yet</h3>
                <p>You haven't enrolled in any courses yet. Browse available courses to get started!</p>
                <a href="enroll_course.php" class="btn-primary">Browse Courses</a>
            </div>
        <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                    <div class="student-course-card">
                        <div class="course-header">
                            <div class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></div>
                            <span class="enrolled-badge">✓ Enrolled</span>
                        </div>
                        
                        <h3 class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></h3>
                        
                        <p class="course-description">
                            <?php 
                            $desc = htmlspecialchars($course['description']);
                            echo strlen($desc) > 120 ? substr($desc, 0, 120) . '...' : $desc;
                            ?>
                        </p>
                        
                        <div class="course-meta">
                            <div class="meta-item">
                                <span class="meta-label">Instructor:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($course['faculty_name']); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Credits:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($course['credits']); ?></span>
                            </div>
                        </div>
                        
                        <div class="progress-info">
                            <div class="progress-item">
                                <span class="progress-label">Assignments:</span>
                                <span class="progress-value"><?php echo $course['submitted_count']; ?> / <?php echo $course['assignment_count']; ?> completed</span>
                            </div>
                            <?php if ($course['assignment_count'] > 0): ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($course['submitted_count'] / $course['assignment_count']) * 100; ?>%"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="course-actions">
                            <a href="course_view.php?id=<?php echo $course['id']; ?>" class="btn-action btn-primary-outline">View Course</a>
                            <a href="view_assignments.php?course_id=<?php echo $course['id']; ?>" class="btn-action">Assignments</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
