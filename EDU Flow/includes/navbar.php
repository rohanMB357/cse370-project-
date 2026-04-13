<?php
// Determine navbar type based on session
$navbar_type = 'guest'; // default for not signed in

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'Faculty') {
        $navbar_type = 'faculty';
    } elseif ($_SESSION['role'] == 'Student') {
        $navbar_type = 'student';
    }
}

// Get unread message count for logged-in users
$unread_count = 0;
$unread_notifications = 0;

if ($navbar_type != 'guest' && isset($conn)) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $unread_count = $result->fetch_assoc()['count'];
        $stmt->close();
    }
    
    // Get unread notification count for students
    if ($navbar_type === 'student') {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $unread_notifications = $result->fetch_assoc()['count'];
            $stmt->close();
        }
    }
}

// Determine base path (if we're in a subdirectory)
$path_prefix = '';
if (strpos($_SERVER['SCRIPT_NAME'], '/faculty/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/student/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
    $path_prefix = '../';
}
?>

<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <h1>
                <?php if ($navbar_type == 'guest'): ?>
                    <a href="<?php echo $path_prefix; ?>index.php">EDU Flow</a>
                <?php elseif ($navbar_type == 'faculty'): ?>
                    <a href="<?php echo $path_prefix; ?>home.php">EDU Flow</a>
                <?php else: ?>
                    <a href="<?php echo $path_prefix; ?>student/student_dashboard.php">EDU Flow</a>
                <?php endif; ?>
            </h1>
        </div>
        
        <ul class="nav-menu">
            <?php if ($navbar_type == 'guest'): ?>
                <!-- Guest Navigation -->
                <li><a href="<?php echo $path_prefix; ?>index.php#features">Features</a></li>
                <li><a href="<?php echo $path_prefix; ?>index.php#about">About</a></li>
                <li><a href="<?php echo $path_prefix; ?>index.php#contact">Contact</a></li>
            
            <?php elseif ($navbar_type == 'faculty'): ?>
                <!-- Faculty Navigation -->
                <li><a href="<?php echo $path_prefix; ?>home.php">Dashboard</a></li>
                <li><a href="<?php echo $path_prefix; ?>faculty/view_courses.php">My Courses</a></li>
                <li><a href="<?php echo $path_prefix; ?>faculty/create_course.php">Create Course</a></li>
                <li><a href="<?php echo $path_prefix; ?>faculty/manage_quizzes.php">Quizzes</a></li>
                <li><a href="<?php echo $path_prefix; ?>faculty/inbox.php">Messages <?php if ($unread_count > 0) echo "<span class='notification-badge'>$unread_count</span>"; ?></a></li>
                <li><a href="<?php echo $path_prefix; ?>profile.php">Profile</a></li>
            
            <?php else: ?>
                <!-- Student Navigation -->
                <li><a href="<?php echo $path_prefix; ?>student/student_dashboard.php">Dashboard</a></li>
                <li><a href="<?php echo $path_prefix; ?>student/my_courses.php">Courses</a></li>
                <li><a href="<?php echo $path_prefix; ?>student/my_quizzes.php">Quizzes</a></li>
                <li><a href="<?php echo $path_prefix; ?>student/my_grades.php">Grades</a></li>
                <li><a href="<?php echo $path_prefix; ?>student/notifications.php">
                    Notifications<?php if ($unread_notifications > 0): ?> <span class="notification-badge"><?php echo $unread_notifications; ?></span><?php endif; ?>
                </a></li>
                <li><a href="<?php echo $path_prefix; ?>student/inbox.php">Messages<?php if ($unread_count > 0): ?> <span class="notification-badge"><?php echo $unread_count; ?></span><?php endif; ?></a></li>
                <li class="nav-dropdown">
                    <a href="#" class="dropdown-toggle">More ▾</a>
                    <ul class="dropdown-menu">
                        <li><a href="<?php echo $path_prefix; ?>student/github_repositories.php">GitHub</a></li>
                        <li><a href="<?php echo $path_prefix; ?>profile.php">Profile</a></li>
                        <li><a href="<?php echo $path_prefix; ?>logout.php">Logout</a></li>
                    </ul>
                </li>
            <?php endif; ?>
        </ul>
        
        <?php if ($navbar_type == 'guest'): ?>
            <!-- Guest Buttons -->
            <div class="nav-buttons">
                <a href="<?php echo $path_prefix; ?>login.php" class="btn btn-login">Login</a>
                <a href="<?php echo $path_prefix; ?>register.php" class="btn btn-register">Register</a>
            </div>
        <?php else: ?>
            <!-- Logged-in User Info -->
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    <div class="user-role"><?php echo htmlspecialchars($_SESSION['role']); ?></div>
                </div>
                <a href="<?php echo $path_prefix; ?>logout.php" class="logout-btn">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
