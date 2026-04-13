<?php
session_start();
require_once '../DBConnect.php';
require_once '../includes/notification_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Handle mark as read
if (isset($_POST['mark_read'])) {
    $notification_id = $_POST['notification_id'];
    markNotificationRead($conn, $notification_id, $student_id);
    header("Location: notifications.php");
    exit();
}

// Handle mark all as read
if (isset($_POST['mark_all_read'])) {
    markAllNotificationsRead($conn, $student_id);
    header("Location: notifications.php");
    exit();
}

// Handle delete notification
if (isset($_POST['delete_notification'])) {
    $notification_id = $_POST['notification_id'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $notification_id, $student_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: notifications.php");
    exit();
}

// Fetch all notifications
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

$query = "SELECT * FROM notifications WHERE user_id = ?";
$params = array($student_id);
$types = "i";

if ($filter === 'unread') {
    $query .= " AND is_read = 0";
}

if ($type_filter !== 'all') {
    $query .= " AND type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC LIMIT 100";

$stmt = $conn->prepare($query);
if ($stmt) {
    if (count($params) === 1) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    $stmt->close();
}

// Get counts
$total_count = count($notifications);
$unread_count = getUnreadNotificationCount($conn, $student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container">
        <div class="breadcrumb">
            <a href="student_dashboard.php">Dashboard</a> &gt; <span>Notifications</span>
        </div>
        
        <div class="notifications-header">
            <h1>Notifications</h1>
            <?php if ($unread_count > 0): ?>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="mark_all_read" class="btn btn-secondary">
                        Mark All as Read
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Filters -->
        <div class="notification-filters">
            <div class="filter-group">
                <label>Show:</label>
                <a href="notifications.php?filter=all&type=<?php echo $type_filter; ?>" 
                   class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    All (<?php echo $total_count; ?>)
                </a>
                <a href="notifications.php?filter=unread&type=<?php echo $type_filter; ?>" 
                   class="filter-btn <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                    Unread (<?php echo $unread_count; ?>)
                </a>
            </div>
            
            <div class="filter-group">
                <label>Type:</label>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=all" 
                   class="filter-btn <?php echo $type_filter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=announcement" 
                   class="filter-btn <?php echo $type_filter === 'announcement' ? 'active' : ''; ?>">
                    📢 Announcements
                </a>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=assignment" 
                   class="filter-btn <?php echo $type_filter === 'assignment' ? 'active' : ''; ?>">
                    📝 Assignments
                </a>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=quiz" 
                   class="filter-btn <?php echo $type_filter === 'quiz' ? 'active' : ''; ?>">
                    🎯 Quizzes
                </a>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=grade" 
                   class="filter-btn <?php echo $type_filter === 'grade' ? 'active' : ''; ?>">
                    ⭐ Grades
                </a>
                <a href="notifications.php?filter=<?php echo $filter; ?>&type=message" 
                   class="filter-btn <?php echo $type_filter === 'message' ? 'active' : ''; ?>">
                    💬 Messages
                </a>
            </div>
        </div>
        
        <!-- Notifications List -->
        <div class="card">
            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <div class="no-notifications-icon">🔔</div>
                    <h3>No notifications</h3>
                    <p>You're all caught up!</p>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                            <div class="notification-icon">
                                <?php 
                                switch($notification['type']) {
                                    case 'announcement': echo '📢'; break;
                                    case 'assignment': echo '📝'; break;
                                    case 'quiz': echo '🎯'; break;
                                    case 'grade': echo '⭐'; break;
                                    case 'message': echo '💬'; break;
                                    default: echo '🔔';
                                }
                                ?>
                            </div>
                            
                            <div class="notification-content">
                                <div class="notification-title">
                                    <?php echo htmlspecialchars($notification['title']); ?>
                                    <?php if (!$notification['is_read']): ?>
                                        <span class="unread-badge">New</span>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-message">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                </div>
                                <div class="notification-time">
                                    <?php 
                                    $time_diff = time() - strtotime($notification['created_at']);
                                    if ($time_diff < 60) {
                                        echo "Just now";
                                    } elseif ($time_diff < 3600) {
                                        echo floor($time_diff / 60) . " minutes ago";
                                    } elseif ($time_diff < 86400) {
                                        echo floor($time_diff / 3600) . " hours ago";
                                    } elseif ($time_diff < 604800) {
                                        echo floor($time_diff / 86400) . " days ago";
                                    } else {
                                        echo date('M d, Y H:i', strtotime($notification['created_at']));
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <div class="notification-actions">
                                <?php if (!$notification['is_read']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                        <button type="submit" name="mark_read" class="btn btn-sm btn-primary" title="Mark as read">
                                            ✓
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($notification['reference_id'] && $notification['reference_type']): ?>
                                    <?php
                                    $link = '#';
                                    switch($notification['reference_type']) {
                                        case 'announcement':
                                            // Find course_id for announcement
                                            $stmt = $conn->prepare("SELECT course_id FROM announcements WHERE id = ?");
                                            if ($stmt) {
                                                $stmt->bind_param("i", $notification['reference_id']);
                                                $stmt->execute();
                                                $res = $stmt->get_result();
                                                if ($row = $res->fetch_assoc()) {
                                                    $link = "course_view.php?course_id=" . $row['course_id'];
                                                }
                                                $stmt->close();
                                            }
                                            break;
                                        case 'assignment':
                                            $link = "view_assignments.php";
                                            break;
                                        case 'quiz':
                                            $link = "my_quizzes.php";
                                            break;
                                    }
                                    ?>
                                    <a href="<?php echo $link; ?>" class="btn btn-sm btn-secondary">View</a>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                    <button type="submit" name="delete_notification" class="btn btn-sm btn-danger" 
                                            onclick="return confirm('Delete this notification?');" title="Delete">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
