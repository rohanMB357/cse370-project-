<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user is a student
if ($_SESSION['role'] != 'Student') {
    header('Location: ../home.php');
    exit();
}

// Get user information from session
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Fetch real statistics
// Count enrolled courses
$enrolled_courses = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as course_count FROM course_enrollments WHERE student_id = ? AND status = 'Active'");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $enrolled_courses = $stmt->get_result()->fetch_assoc()['course_count'];
    $stmt->close();
}

// Count unread notifications
$unread_notifications = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $unread_notifications = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Count unread messages
$unread_messages = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as message_count FROM messages WHERE receiver_id = ? AND is_read = 0");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $unread_messages = $stmt->get_result()->fetch_assoc()['message_count'];
    $stmt->close();
}

// Get recent courses
$recent_courses = [];
$stmt = $conn->prepare("SELECT c.*, u.name as faculty_name 
                        FROM course_enrollments ce 
                        JOIN courses c ON ce.course_id = c.id 
                        JOIN users u ON c.faculty_id = u.id 
                        WHERE ce.student_id = ? AND ce.status = 'Active'
                        ORDER BY ce.enrollment_date DESC LIMIT 4");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_courses[] = $row;
    }
    $stmt->close();
}
$average_grade = 'N/A';
$stmt = $conn->prepare("SELECT AVG((asub.marks_obtained / a.total_marks) * 100) as avg_grade 
                        FROM assignment_submissions asub 
                        JOIN assignments a ON asub.assignment_id = a.assignment_id 
                        WHERE asub.student_id = ? AND asub.marks_obtained IS NOT NULL");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $avg_result = $stmt->get_result()->fetch_assoc();
    $average_grade = $avg_result['avg_grade'] ? number_format($avg_result['avg_grade'], 1) : 'N/A';
    $stmt->close();
}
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
    <title>Student Dashboard - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>! 👋</h1>
            <p>Ready to continue your learning journey?</p>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-number"><?php echo $enrolled_courses; ?></div>
                <div class="stat-label">Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔔</div>
                <div class="stat-number"><?php echo $unread_notifications; ?></div>
                <div class="stat-label">Notifications</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💬</div>
                <div class="stat-number"><?php echo $unread_messages; ?></div>
                <div class="stat-label">Messages</div>
            </div>
        </div>
        
        <!-- Recent Courses Section -->
        <div class="dashboard-section">
            <h2>My Courses</h2>
            <?php if (empty($recent_courses)): ?>
                <div class="empty-state">
                    <p>No courses enrolled yet. <a href="my_courses.php">Browse courses</a></p>
                </div>
            <?php else: ?>
                <div class="course-grid">
                    <?php foreach ($recent_courses as $course): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($course['course_name']); ?></h3>
                            <span class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></span>
                        </div>
                        <div class="course-info">
                            <p><strong>Faculty:</strong> <?php echo htmlspecialchars($course['faculty_name']); ?></p>
                        </div>
                        <div class="course-actions">
                            <a href="course_view.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary">View Course</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($enrolled_courses > 4): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="my_courses.php" class="btn btn-secondary">View All Courses</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
