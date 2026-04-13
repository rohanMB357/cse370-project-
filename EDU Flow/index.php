<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'Faculty') {
        header('Location: home.php');
    } else {
        header('Location: student/student_dashboard.php');
    }
    exit();
}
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
    <title>EDU Flow - Education Platform</title>
</head>
<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to EDU Flow 🎓</h1>
            <p>A modern education platform for seamless learning and teaching. Connect, learn, and grow together.</p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero btn-primary">Get Started</a>
                <a href="#features" class="btn-hero btn-secondary">Learn More</a>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="features" id="features">
        <h2 class="section-title">Platform Features</h2>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>User Management</h3>
                <p>Role-based access for students and faculty with email verification and profile management.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📚</div>
                <h3>Course Management</h3>
                <p>Create, manage, and enroll in courses with organized content and materials.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📝</div>
                <h3>Assignments & Quizzes</h3>
                <p>Submit assignments, take quizzes, and receive grades with detailed feedback.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📢</div>
                <h3>Announcements</h3>
                <p>Stay updated with course announcements, images, files, and important links.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">💬</div>
                <h3>Messaging System</h3>
                <p>One-to-one communication between students and faculty members.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🎯</div>
                <h3>Grading & Feedback</h3>
                <p>Transparent grading system with detailed feedback for continuous improvement.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔔</div>
                <h3>Notifications</h3>
                <p>Automatic alerts for deadlines, announcements, and important updates.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🐙</div>
                <h3>GitHub Integration</h3>
                <p>Link GitHub repositories for coursework and group projects.</p>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 EDU Flow - Education Platform. All rights reserved.</p>
    </footer>
</body>
</html>
   