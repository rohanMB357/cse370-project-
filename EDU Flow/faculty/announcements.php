<?php
session_start();
require_once '../DBConnect.php';
require_once '../includes/notification_helper.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$faculty_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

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

$success = '';
$error = '';

// Handle announcement creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $priority = $_POST['priority'];
    
    if (empty($title) || empty($content)) {
        $error = 'Title and content are required!';
    } else {
        $stmt = $conn->prepare("INSERT INTO announcements (course_id, title, content, priority, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $course_id, $title, $content, $priority, $faculty_id);
        
        if ($stmt->execute()) {
            $announcement_id = $stmt->insert_id;
            $success = 'Announcement posted successfully!';
            
            // Send notifications to enrolled students
            $notified = notifyNewAnnouncement($conn, $course_id, $announcement_id, $course['course_code'], $title);
            
            // Clear form
            $_POST = array();
        } else {
            $error = 'Failed to post announcement. Please try again.';
        }
        $stmt->close();
    }
}

// Handle announcement deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $announcement_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ? AND course_id = ?");
    $stmt->bind_param("ii", $announcement_id, $course_id);
    if ($stmt->execute()) {
        $success = 'Announcement deleted successfully!';
    }
    $stmt->close();
}

// Fetch all announcements for this course
$stmt = $conn->prepare("SELECT a.*, u.name as posted_by, 
                       (SELECT COUNT(*) FROM announcement_comments WHERE announcement_id = a.id) as comment_count
                       FROM announcements a
                       JOIN users u ON a.created_by = u.id
                       WHERE a.course_id = ? 
                       ORDER BY a.created_at DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title>Announcements - <?php echo htmlspecialchars($course['course_name']); ?></title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="view_courses.php">My Courses</a> / 
            <a href="course_details.php?id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['course_code']); ?></a> / 
            Announcements
        </div>

        <div class="page-header">
            <div>
                <h1>Course Announcements</h1>
                <p><?php echo htmlspecialchars($course['course_code']); ?> - <?php echo htmlspecialchars($course['course_name']); ?></p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Create Announcement Form -->
        <div class="card">
            <div class="card-header">
                <h3>📢 Post New Announcement</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="title">Announcement Title *</label>
                        <input type="text" 
                               id="title" 
                               name="title" 
                               class="form-control" 
                               placeholder="Enter announcement title"
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="priority">Priority Level *</label>
                        <select id="priority" name="priority" class="form-control" required>
                            <option value="Normal" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Normal') ? 'selected' : ''; ?>>Normal</option>
                            <option value="Important" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Important') ? 'selected' : ''; ?>>Important</option>
                            <option value="Urgent" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Urgent') ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="content">Announcement Content *</label>
                        <textarea id="content" 
                                  name="content" 
                                  class="form-control" 
                                  rows="6" 
                                  placeholder="Enter the announcement content here..."
                                  required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="create_announcement" class="btn btn-primary">
                            📢 Post Announcement
                        </button>
                        <a href="course_details.php?id=<?php echo $course_id; ?>" class="btn btn-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Announcements -->
        <div class="section-box" style="margin-top: 30px;">
            <div class="section-header">
                <h2>All Announcements (<?php echo count($announcements); ?>)</h2>
            </div>
            
            <?php if (empty($announcements)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📢</div>
                    <h3>No Announcements Yet</h3>
                    <p>Create your first announcement using the form above.</p>
                </div>
            <?php else: ?>
                <div class="announcements-list">
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="announcement-item priority-<?php echo strtolower($announcement['priority']); ?>">
                            <div class="announcement-header">
                                <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                <div class="announcement-meta">
                                    <span class="announcement-date">
                                        <?php echo date('M j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="announcement-content">
                                <p><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                            </div>
                            
                            <div class="announcement-footer">
                                <div>
                                    <small class="posted-by">Posted by <?php echo htmlspecialchars($announcement['posted_by']); ?></small>
                                    <span class="comment-count">💬 <?php echo $announcement['comment_count']; ?> comments</span>
                                </div>
                                <div class="announcement-actions">
                                    <span class="priority-badge"><?php echo htmlspecialchars($announcement['priority']); ?></span>
                                    <a href="?course_id=<?php echo $course_id; ?>&delete=<?php echo $announcement['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this announcement? All comments will also be deleted.')">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
