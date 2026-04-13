<?php
session_start();
require_once '../DBConnect.php';
require_once '../includes/notification_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Faculty') {
    header("Location: ../login.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle quiz creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_quiz'])) {
    $course_id = $_POST['course_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $total_marks = $_POST['total_marks'];
    $duration_minutes = $_POST['duration_minutes'];
    
    // Convert datetime-local format (YYYY-MM-DDTHH:MM) to MySQL format (YYYY-MM-DD HH:MM:SS)
    if (!empty($_POST['start_time'])) {
        $start_time = str_replace('T', ' ', $_POST['start_time']) . ':00';
    } else {
        $start_time = date('Y-m-d H:i:s');
    }
    
    if (!empty($_POST['end_time'])) {
        $end_time = str_replace('T', ' ', $_POST['end_time']) . ':00';
    } else {
        $end_time = date('Y-m-d H:i:s', strtotime('+7 days'));
    }
    
    $attempts_allowed = $_POST['attempts_allowed'];
    $status = $_POST['status'];
    
    // Verify course ownership
    $stmt = $conn->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $course_id, $faculty_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $stmt = $conn->prepare("INSERT INTO quizzes (course_id, title, description, total_marks, duration_minutes, start_time, end_time, attempts_allowed, created_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("issiissiis", $course_id, $title, $description, $total_marks, $duration_minutes, $start_time, $end_time, $attempts_allowed, $faculty_id, $status);
                if ($stmt->execute()) {
                    $quiz_id = $stmt->insert_id;
                    $message = "Quiz created successfully!";
                    
                    // Send notifications if published
                    if ($status === 'Published') {
                        // Get course name
                        $stmt2 = $conn->prepare("SELECT course_code FROM courses WHERE id = ?");
                        if ($stmt2) {
                            $stmt2->bind_param("i", $course_id);
                            $stmt2->execute();
                            $res = $stmt2->get_result();
                            if ($row = $res->fetch_assoc()) {
                                notifyNewQuiz($conn, $course_id, $quiz_id, $row['course_code'], $title, $start_time);
                            }
                            $stmt2->close();
                        }
                    }
                } else {
                    $error = "Error creating quiz.";
                }
            }
        } else {
            $error = "You don't have permission to create quizzes for this course.";
        }
    }
}

// Handle quiz deletion
if (isset($_GET['delete'])) {
    $quiz_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ? AND created_by = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $quiz_id, $faculty_id);
        if ($stmt->execute()) {
            $message = "Quiz deleted successfully!";
        } else {
            $error = "Error deleting quiz.";
        }
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $quiz_id = $_POST['quiz_id'];
    $new_status = $_POST['new_status'];
    $stmt = $conn->prepare("UPDATE quizzes SET status = ? WHERE id = ? AND created_by = ?");
    if ($stmt) {
        $stmt->bind_param("sii", $new_status, $quiz_id, $faculty_id);
        if ($stmt->execute()) {
            $message = "Quiz status updated successfully!";
        } else {
            $error = "Error updating quiz status.";
        }
    }
}

// Fetch all courses taught by this faculty
$courses = [];
$stmt = $conn->prepare("SELECT id, course_name, course_code FROM courses WHERE faculty_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $faculty_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Fetch all quizzes created by this faculty
$quizzes = [];
$stmt = $conn->prepare("SELECT q.*, c.course_name, c.course_code, 
    (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as question_count,
    (SELECT COUNT(DISTINCT student_id) FROM quiz_attempts WHERE quiz_id = q.id) as attempt_count
    FROM quizzes q
    JOIN courses c ON q.course_id = c.id
    WHERE q.created_by = ?
    ORDER BY q.created_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $faculty_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $quizzes[] = $row;
    }
    $stmt->close();
} else {
    $error = "Database error: " . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <div>
                <h1>Manage Quizzes</h1>
                <p>Create and manage quizzes for your courses</p>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Create Quiz Form -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h2>Create New Quiz</h2>
            </div>
            <div class="card-body">
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label for="course_id">Course *</label>
                        <select id="course_id" name="course_id" required class="form-control">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="title">Quiz Title *</label>
                        <input type="text" id="title" name="title" required class="form-control">
                    </div>
                
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" class="form-control"></textarea>
                    </div>
                
                    <div class="form-group">
                        <label for="total_marks">Total Marks *</label>
                        <input type="number" id="total_marks" name="total_marks" value="100" required min="1" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="duration_minutes">Duration (minutes) *</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" value="60" required min="1" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="attempts_allowed">Attempts Allowed *</label>
                        <input type="number" id="attempts_allowed" name="attempts_allowed" value="1" required min="1" class="form-control">
                    </div>
                
                    <div class="form-group">
                        <label for="start_time">Start Time *</label>
                        <input type="datetime-local" id="start_time" name="start_time" value="<?php echo date('Y-m-d\TH:i'); ?>" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_time">End Time *</label>
                        <input type="datetime-local" id="end_time" name="end_time" value="<?php echo date('Y-m-d\TH:i', strtotime('+7 days')); ?>" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required class="form-control">
                            <option value="Draft">Draft</option>
                            <option value="Published">Published</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                
                    <div style="grid-column: 1 / -1;">
                        <button type="submit" name="create_quiz" class="btn btn-primary">Create Quiz</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Quiz List -->
        <div class="card">
            <div class="card-header">
                <h2>All Quizzes (<?php echo count($quizzes); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($quizzes)): ?>
                    <div class="empty-state">
                        <p>No quizzes created yet.</p>
                    </div>
                <?php else: ?>
                    <div class="quiz-list">
                        <?php foreach ($quizzes as $quiz): ?>
                            <div class="quiz-item-card">
                                <div class="quiz-card-header">
                                    <div>
                                        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                                        <p class="quiz-meta">
                                            <?php echo htmlspecialchars($quiz['course_code']); ?> - 
                                            <?php echo htmlspecialchars($quiz['course_name']); ?>
                                        </p>
                                    </div>
                                    <span class="status-badge status-<?php echo strtolower($quiz['status']); ?>">
                                        <?php echo $quiz['status']; ?>
                                    </span>
                                </div>
                                
                                <?php if ($quiz['description']): ?>
                                    <p class="quiz-description"><?php echo htmlspecialchars($quiz['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="quiz-info-grid">
                                    <div class="info-item">
                                        <span class="info-label">Questions</span>
                                        <span class="info-value"><?php echo $quiz['question_count']; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Total Marks</span>
                                        <span class="info-value"><?php echo $quiz['total_marks']; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Duration</span>
                                        <span class="info-value"><?php echo $quiz['duration_minutes']; ?> min</span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Attempts</span>
                                        <span class="info-value"><?php echo $quiz['attempt_count']; ?> / <?php echo $quiz['attempts_allowed']; ?></span>
                                    </div>
                                </div>
                                
                                <div class="quiz-dates">
                                    <span><strong>Start:</strong> <?php echo $quiz['start_time'] ? date('M d, Y H:i', strtotime($quiz['start_time'])) : 'Not set'; ?></span>
                                    <span><strong>End:</strong> <?php echo $quiz['end_time'] ? date('M d, Y H:i', strtotime($quiz['end_time'])) : 'Not set'; ?></span>
                                </div>
                                
                                <div class="quiz-actions">
                                    <a href="quiz_questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-primary">
                                        Manage Questions
                                    </a>
                                    
                                    <a href="quiz_results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-secondary">
                                        View Results
                                    </a>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
                                        <select name="new_status" class="form-control" style="display: inline-block; width: auto; padding: 8px 12px;">
                                            <option value="">Change Status</option>
                                            <option value="Draft">Draft</option>
                                            <option value="Published">Published</option>
                                            <option value="Closed">Closed</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-secondary">Update</button>
                                    </form>
                                    
                                    <a href="?delete=<?php echo $quiz['id']; ?>" class="btn btn-danger" 
                                       onclick="return confirm('Delete this quiz and all its questions? This cannot be undone!');">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
