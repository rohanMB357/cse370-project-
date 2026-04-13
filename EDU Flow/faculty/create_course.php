<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$error = '';
$success = '';
$faculty_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $course_code = strtoupper(trim($_POST['course_code']));
    $course_name = trim($_POST['course_name']);
    $description = trim($_POST['description']);
    $credits = intval($_POST['credits']);
    $semester = trim($_POST['semester']);
    $academic_year = trim($_POST['academic_year']);
    
    // Validation
    if (empty($course_code) || empty($course_name)) {
        $error = 'Course code and name are required!';
    } elseif ($credits < 1 || $credits > 6) {
        $error = 'Credits must be between 1 and 6!';
    } else {
        // Check if course code already exists
        $stmt = $conn->prepare("SELECT id FROM courses WHERE course_code = ?");
        $stmt->bind_param("s", $course_code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Course code already exists! Please use a different code.';
            $stmt->close();
        } else {
            $stmt->close();
            
            // Insert new course
            $stmt = $conn->prepare("INSERT INTO courses (course_code, course_name, description, faculty_id, credits, semester, academic_year) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiiss", $course_code, $course_name, $description, $faculty_id, $credits, $semester, $academic_year);
            
            if ($stmt->execute()) {
                $success = 'Course created successfully!';
                // Clear form
                $_POST = array();
            } else {
                $error = 'Failed to create course. Please try again.';
            }
            $stmt->close();
        }
    }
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
    <title>Create Course - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="page-header">
            <h1>Create New Course</h1>
            <p>Add a new course to your teaching portfolio</p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg">
                <?php echo htmlspecialchars($success); ?>
                <a href="view_courses.php" style="color: white; text-decoration: underline; margin-left: 10px;">View All Courses</a>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="course_code">Course Code *</label>
                        <input type="text" id="course_code" name="course_code" required 
                               placeholder="e.g., CS101"
                               value="<?php echo isset($_POST['course_code']) ? htmlspecialchars($_POST['course_code']) : ''; ?>">
                        <small class="info-text">Unique identifier for the course (e.g., CS101, MATH201)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="credits">Credits *</label>
                        <input type="number" id="credits" name="credits" required min="1" max="6"
                               value="<?php echo isset($_POST['credits']) ? htmlspecialchars($_POST['credits']) : '3'; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="course_name">Course Name *</label>
                    <input type="text" id="course_name" name="course_name" required 
                           placeholder="e.g., Introduction to Computer Science"
                           value="<?php echo isset($_POST['course_name']) ? htmlspecialchars($_POST['course_name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="description">Course Description</label>
                    <textarea id="description" name="description" rows="5" 
                              placeholder="Provide a brief description of the course content, objectives, and learning outcomes..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="semester">Semester</label>
                        <select id="semester" name="semester">
                            <option value="">Select Semester</option>
                            <option value="Spring 2026" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'Spring 2026') ? 'selected' : ''; ?>>Spring 2026</option>
                            <option value="Summer 2026" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'Summer 2026') ? 'selected' : ''; ?>>Summer 2026</option>
                            <option value="Fall 2026" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'Fall 2026') ? 'selected' : ''; ?>>Fall 2026</option>
                            <option value="Winter 2026" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'Winter 2026') ? 'selected' : ''; ?>>Winter 2026</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="academic_year">Academic Year</label>
                        <input type="text" id="academic_year" name="academic_year" 
                               placeholder="e.g., 2026-2027"
                               value="<?php echo isset($_POST['academic_year']) ? htmlspecialchars($_POST['academic_year']) : '2026-2027'; ?>">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Create Course</button>
                    <a href="view_courses.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
