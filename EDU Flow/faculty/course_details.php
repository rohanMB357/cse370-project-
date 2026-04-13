<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$faculty_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verify course ownership
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND faculty_id = ?");
$stmt->bind_param("ii", $course_id, $faculty_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: view_courses.php');
    exit();
}

$course = $result->fetch_assoc();
$stmt->close();

// Get recent announcements
$stmt = $conn->prepare("SELECT * FROM announcements WHERE course_id = ? ORDER BY created_at DESC LIMIT 3");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch comments for announcements
$announcement_ids = array_column($announcements, 'id');
$comments_by_announcement = [];
if (!empty($announcement_ids)) {
    $ids_placeholder = implode(',', array_fill(0, count($announcement_ids), '?'));
    $stmt = $conn->prepare("SELECT ac.*, u.name as commenter_name, u.role as commenter_role
                           FROM announcement_comments ac
                           JOIN users u ON ac.user_id = u.id
                           WHERE ac.announcement_id IN ($ids_placeholder)
                           ORDER BY ac.created_at ASC");
    $stmt->bind_param(str_repeat('i', count($announcement_ids)), ...$announcement_ids);
    $stmt->execute();
    $all_comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    foreach ($all_comments as $comment) {
        $comments_by_announcement[$comment['announcement_id']][] = $comment;
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $announcement_id = intval($_POST['announcement_id']);
    $comment_text = trim($_POST['comment_text']);
    
    if (!empty($comment_text)) {
        $stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $announcement_id, $faculty_id, $comment_text);
        if ($stmt->execute()) {
            header("Location: course_details.php?id=$course_id#announcement-$announcement_id");
            exit();
        }
        $stmt->close();
    }
}

// Get enrolled students
$stmt = $conn->prepare("SELECT u.id, u.name, u.email, ce.enrollment_date FROM course_enrollments ce JOIN users u ON ce.student_id = u.id WHERE ce.course_id = ? AND ce.status = 'Active' ORDER BY u.name");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title><?php echo htmlspecialchars($course['course_name']); ?> - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="course-detail-header">
            <div>
                <div class="breadcrumb">
                    <a href="view_courses.php">My Courses</a> / <?php echo htmlspecialchars($course['course_code']); ?>
                </div>
                <h1><?php echo htmlspecialchars($course['course_name']); ?></h1>
                <p class="course-code-large"><?php echo htmlspecialchars($course['course_code']); ?></p>
            </div>
            <span class="course-status-badge status-<?php echo strtolower($course['status']); ?>">
                <?php echo htmlspecialchars($course['status']); ?>
            </span>
        </div>

        <?php if ($course['description']): ?>
            <div class="course-description-box">
                <h3>Course Description</h3>
                <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions-grid">
            <a href="manage_assignments.php?course_id=<?php echo $course_id; ?>" class="action-card">
                <div class="action-icon">📝</div>
                <h3>Manage Assignments</h3>
                <p>Create and view assignments</p>
            </a>
            
            <a href="course_materials.php?course_id=<?php echo $course_id; ?>" class="action-card">
                <div class="action-icon">📚</div>
                <h3>Course Materials</h3>
                <p>Upload and manage materials</p>
            </a>
            
            <a href="announcements.php?course_id=<?php echo $course_id; ?>" class="action-card">
                <div class="action-icon">📢</div>
                <h3>Announcements</h3>
                <p>Post updates and announcements</p>
            </a>
            
            <a href="view_students.php?course_id=<?php echo $course_id; ?>" class="action-card">
                <div class="action-icon">👥</div>
                <h3>View Students</h3>
                <p>Manage enrolled students</p>
            </a>
        </div>

        <!-- Recent Announcements -->
        <?php if (!empty($announcements)): ?>
            <div class="section-box">
                <div class="section-header">
                    <h2>Recent Announcements</h2>
                    <a href="announcements.php?course_id=<?php echo $course_id; ?>" class="btn-link">View All</a>
                </div>
                <div class="announcements-list">
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="announcement-item priority-<?php echo strtolower($announcement['priority']); ?>"
                             id="announcement-<?php echo $announcement['id']; ?>">
                            <div class="announcement-header">
                                <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                <span class="announcement-date">
                                    <?php echo date('M j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                </span>
                            </div>
                            <div class="announcement-content">
                                <p><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                            </div>
                            <div class="announcement-footer">
                                <span class="priority-badge"><?php echo htmlspecialchars($announcement['priority']); ?></span>
                            </div>
                            
                            <!-- Comments Section -->
                            <div class="comments-section">
                                <h5>💬 Comments (<?php echo isset($comments_by_announcement[$announcement['id']]) ? count($comments_by_announcement[$announcement['id']]) : 0; ?>)</h5>
                                
                                <?php if (isset($comments_by_announcement[$announcement['id']])): ?>
                                    <div class="comments-list">
                                        <?php foreach ($comments_by_announcement[$announcement['id']] as $comment): ?>
                                            <div class="comment-item">
                                                <div class="comment-header">
                                                    <strong><?php echo htmlspecialchars($comment['commenter_name']); ?></strong>
                                                    <span class="role-badge"><?php echo htmlspecialchars($comment['commenter_role']); ?></span>
                                                    <span class="comment-time"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></span>
                                                </div>
                                                <div class="comment-text">
                                                    <?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Comment Form -->
                                <form method="POST" class="comment-form">
                                    <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                    <textarea name="comment_text" 
                                              placeholder="Add a comment..." 
                                              rows="3" 
                                              required 
                                              class="comment-input"></textarea>
                                    <button type="submit" name="submit_comment" class="btn btn-primary btn-sm">Post Comment</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Enrolled Students -->
        <div class="section-box">
            <div class="section-header">
                <h2>Enrolled Students (<?php echo $enrollment_count; ?>)</h2>
            </div>
            
            <?php if (empty($students)): ?>
                <p class="text-muted">No students enrolled yet.</p>
            <?php else: ?>
                <div class="students-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Enrollment Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($student['enrollment_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
