<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['course_id'])) {
    $course_id = intval($_POST['course_id']);
    
    // Check if already enrolled
    $stmt = $conn->prepare("SELECT id FROM course_enrollments WHERE course_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $course_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = 'You are already enrolled in this course!';
    } else {
        $stmt->close();
        
        // Enroll student
        $stmt = $conn->prepare("INSERT INTO course_enrollments (course_id, student_id, status) VALUES (?, ?, 'Active')");
        $stmt->bind_param("ii", $course_id, $student_id);
        
        if ($stmt->execute()) {
            $success = 'Successfully enrolled in the course!';
        } else {
            $error = 'Failed to enroll. Please try again.';
        }
    }
    $stmt->close();
}

// Fetch all active courses
$stmt = $conn->prepare("SELECT c.*, u.name as faculty_name,
                       (SELECT COUNT(*) FROM course_enrollments WHERE course_id = c.id AND status = 'Active') as enrollment_count,
                       (SELECT COUNT(*) FROM course_enrollments WHERE course_id = c.id AND student_id = ?) as is_enrolled
                       FROM courses c 
                       JOIN users u ON c.faculty_id = u.id 
                       WHERE c.status = 'Active' 
                       ORDER BY c.created_at DESC");
$stmt->bind_param("i", $student_id);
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
    <title>Enroll in Courses - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="page-header">
            <h1>Available Courses</h1>
            <p>Browse and enroll in courses</p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg">
                <?php echo htmlspecialchars($success); ?>
                <a href="my_courses.php" style="color: white; text-decoration: underline; margin-left: 10px;">View My Courses</a>
            </div>
        <?php endif; ?>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <div class="empty-icon">📚</div>
                <h3>No Courses Available</h3>
                <p>There are no active courses available for enrollment at this time.</p>
            </div>
        <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                    <div class="course-card <?php echo $course['is_enrolled'] > 0 ? 'enrolled' : ''; ?>">
                        <div class="course-header">
                            <div class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></div>
                            <?php if ($course['is_enrolled'] > 0): ?>
                                <span class="enrolled-badge">✓ Enrolled</span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></h3>
                        
                        <p class="course-description">
                            <?php 
                            $desc = htmlspecialchars($course['description']);
                            echo strlen($desc) > 150 ? substr($desc, 0, 150) . '...' : $desc;
                            ?>
                        </p>
                        
                        <div class="course-meta">
                            <div class="meta-item">
                                <span class="meta-label">Faculty:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($course['faculty_name']); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Credits:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($course['credits']); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Students:</span>
                                <span class="meta-value"><?php echo htmlspecialchars($course['enrollment_count']); ?></span>
                            </div>
                        </div>
                        
                        <?php if ($course['semester']): ?>
                            <div class="course-semester">
                                <?php echo htmlspecialchars($course['semester']); ?>
                                <?php if ($course['academic_year']): ?>
                                    (<?php echo htmlspecialchars($course['academic_year']); ?>)
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="course-actions">
                            <?php if ($course['is_enrolled'] > 0): ?>
                                <a href="course_view.php?id=<?php echo $course['id']; ?>" class="btn-action">View Course</a>
                            <?php else: ?>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                    <button type="submit" class="btn-primary">Enroll Now</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
