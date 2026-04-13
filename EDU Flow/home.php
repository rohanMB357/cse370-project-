<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection for navbar
require_once 'DBConnect.php';

// Get user information from session
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
    <title>EDU Flow - Dashboard</title>
</head>
<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>! 👋</h1>
            <p>Ready to continue your learning journey?</p>
        </div>
        
        <!-- Features Grid -->
        <div class="features-grid"><?php if ($user_role == 'Faculty'): ?>
                <!-- Faculty Features -->
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3>My Courses</h3>
                    <p>View and manage all your courses in one place.</p>
                    <a href="faculty/view_courses.php">View Courses →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">➕</div>
                    <h3>Create Course</h3>
                    <p>Create a new course with course code, credits, and description.</p>
                    <a href="faculty/create_course.php">Create New Course →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📝</div>
                    <h3>Assignments</h3>
                    <p>Create assignments, view submissions, and grade student work.</p>
                    <a href="faculty/view_courses.php">Manage Assignments →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📄</div>
                    <h3>Course Materials</h3>
                    <p>Upload and manage course materials, lecture notes, and resources.</p>
                    <a href="faculty/view_courses.php">Upload Materials →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>Students</h3>
                    <p>View enrolled students and track their progress in your courses.</p>
                    <a href="faculty/view_courses.php">View Students →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3>Grading</h3>
                    <p>Grade student submissions and provide detailed feedback.</p>
                    <a href="faculty/view_courses.php">Grade Submissions →</a>
                </div>
                
            <?php else: ?>
                <!-- Student Features -->
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3>My Courses</h3>
                    <p>View enrolled courses, access course materials, and track your progress.</p>
                    <a href="#my-courses">View Courses →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📝</div>
                    <h3>Assignments</h3>
                    <p>Submit assignments before deadlines and view marks and feedback.</p>
                    <a href="#assignments">View Assignments →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3>Quizzes</h3>
                    <p>Participate in quizzes within time limits and view your scores.</p>
                    <a href="#quizzes">Available Quizzes →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3>Grades & Feedback</h3>
                    <p>View your grades for assignments and quizzes with detailed feedback.</p>
                    <a href="#grades">View Grades →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📢</div>
                    <h3>Announcements</h3>
                    <p>Stay updated with course announcements and important notifications.</p>
                    <a href="#announcements">View Announcements →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">💬</div>
                    <h3>Messages</h3>
                    <p>Communicate with faculty and fellow students through messaging.</p>
                    <a href="#messages">Messages →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🐙</div>
                    <h3>GitHub Integration</h3>
                    <p>Link your GitHub profile and repositories for coursework projects.</p>
                    <a href="#github">Connect GitHub →</a>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🔔</div>
                    <h3>Notifications</h3>
                    <p>Get notified about deadlines, new content, and announcements.</p>
                    <a href="#notifications">View Notifications →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
