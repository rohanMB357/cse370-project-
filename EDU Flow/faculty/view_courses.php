<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$faculty_id = $_SESSION['user_id'];

// Fetch all courses created by this faculty
$stmt = $conn->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get enrollment count for each course
foreach ($courses as &$course) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM course_enrollments WHERE course_id = ? AND status = 'Active'");
    $stmt->bind_param("i", $course['id']);
    $stmt->execute();
    $enrollment_result = $stmt->get_result();
    $enrollment_data = $enrollment_result->fetch_assoc();
    $course['enrollment_count'] = $enrollment_data['count'];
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
    <title>My Courses - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="page-header">
            <h1>My Courses</h1>
            <p>Manage all your courses</p>
        </div>

        <div class="action-bar">
            <a href="create_course.php" class="btn-primary">+ Create New Course</a>
        </div>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <div class="empty-icon">📚</div>
                <h3>No Courses Yet</h3>
                <p>You haven't created any courses yet. Create your first course to get started!</p>
                <a href="create_course.php" class="btn-primary">Create Your First Course</a>
            </div>
        <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                    <div class="course-card <?php echo strtolower($course['status']); ?>">
                        <div class="course-header">
                            <div class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></div>
                            <span class="course-status status-<?php echo strtolower($course['status']); ?>">
                                <?php echo htmlspecialchars($course['status']); ?>
                            </span>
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
                            <a href="course_details.php?id=<?php echo $course['id']; ?>" class="btn-action">View Details</a>
                            <a href="manage_assignments.php?course_id=<?php echo $course['id']; ?>" class="btn-action">Assignments</a>
                            <a href="course_materials.php?course_id=<?php echo $course['id']; ?>" class="btn-action">Materials</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
