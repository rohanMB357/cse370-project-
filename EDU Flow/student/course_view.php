<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verify enrollment
$stmt = $conn->prepare("SELECT c.*, u.name as faculty_name, u.email as faculty_email,
                       ce.enrollment_date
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

// Fetch course materials
$stmt = $conn->prepare("SELECT * FROM course_materials WHERE course_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$materials = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch announcements
$stmt = $conn->prepare("SELECT a.*, u.name as posted_by 
                       FROM announcements a
                       JOIN users u ON a.created_by = u.id
                       WHERE a.course_id = ? 
                       ORDER BY a.created_at DESC 
                       LIMIT 5");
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
        $stmt->bind_param("iis", $announcement_id, $student_id, $comment_text);
        if ($stmt->execute()) {
            header("Location: course_view.php?id=$course_id#announcement-$announcement_id");
            exit();
        }
        $stmt->close();
    }
}

// Fetch assignment stats
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM assignments WHERE course_id = ? AND status = 'Published'");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$total_assignments = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(DISTINCT asub.assignment_id) as submitted 
                       FROM assignment_submissions asub
                       JOIN assignments a ON asub.assignment_id = a.id
                       WHERE a.course_id = ? AND asub.student_id = ?");
$stmt->bind_param("ii", $course_id, $student_id);
$stmt->execute();
$submitted_assignments = $stmt->get_result()->fetch_assoc()['submitted'];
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
        <div class="breadcrumb">
            <a href="my_courses.php">My Courses</a> / <?php echo htmlspecialchars($course['course_code']); ?>
        </div>

        <div class="course-detail-header">
            <div>
                <h1><?php echo htmlspecialchars($course['course_name']); ?></h1>
                <p class="course-code-large"><?php echo htmlspecialchars($course['course_code']); ?> - Instructor: <?php echo htmlspecialchars($course['faculty_name']); ?></p>
            </div>
        </div>

        <?php if ($course['description']): ?>
            <div class="course-description-box">
                <h3>About This Course</h3>
                <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number"><?php echo $submitted_assignments; ?> / <?php echo $total_assignments; ?></div>
                <div class="stat-label">Assignments Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($materials); ?></div>
                <div class="stat-label">Course Materials</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($announcements); ?></div>
                <div class="stat-label">Announcements</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $course['credits']; ?></div>
                <div class="stat-label">Credits</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions-grid">
            <a href="view_assignments.php?course_id=<?php echo $course_id; ?>" class="action-card">
                <div class="action-icon">📝</div>
                <h3>Assignments</h3>
                <p>View and submit assignments</p>
            </a>
            
            <a href="#materials" class="action-card">
                <div class="action-icon">📚</div>
                <h3>Course Materials</h3>
                <p>Access lecture notes and resources</p>
            </a>
            
            <a href="#announcements" class="action-card">
                <div class="action-icon">📢</div>
                <h3>Announcements</h3>
                <p>Latest updates from instructor</p>
            </a>
        </div>

        <!-- Announcements -->
        <?php if (!empty($announcements)): ?>
            <div class="section-box" id="announcements">
                <div class="section-header">
                    <h2>Recent Announcements</h2>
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
                                <small class="posted-by">Posted by <?php echo htmlspecialchars($announcement['posted_by']); ?></small>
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

        <!-- Course Materials -->
        <div class="section-box" id="materials">
            <div class="section-header">
                <h2>Course Materials</h2>
            </div>
            
            <?php if (empty($materials)): ?>
                <p class="text-muted">No materials uploaded yet.</p>
            <?php else: ?>
                <div class="materials-list">
                    <?php foreach ($materials as $material): ?>
                        <div class="material-card">
                            <div class="material-icon">
                                <?php
                                $icon_map = [
                                    'pdf' => '📄',
                                    'doc' => '📝', 'docx' => '📝',
                                    'ppt' => '📊', 'pptx' => '📊',
                                    'xls' => '📈', 'xlsx' => '📈',
                                    'txt' => '📃',
                                    'zip' => '📦'
                                ];
                                echo $icon_map[$material['file_type']] ?? '📄';
                                ?>
                            </div>
                            <div class="material-info">
                                <h3><?php echo htmlspecialchars($material['title']); ?></h3>
                                <?php if ($material['description']): ?>
                                    <p class="material-description"><?php echo htmlspecialchars($material['description']); ?></p>
                                <?php endif; ?>
                                <div class="material-meta">
                                    <span><?php echo htmlspecialchars($material['file_name']); ?></span>
                                    <span><?php echo number_format($material['file_size'] / 1024, 2); ?> KB</span>
                                    <span>Uploaded: <?php echo date('M j, Y', strtotime($material['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="material-actions">
                                <a href="<?php echo htmlspecialchars($material['file_path']); ?>" 
                                   class="btn-action" download>Download</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
