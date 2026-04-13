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
$submission_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch submission details with ownership verification
$stmt = $conn->prepare("SELECT asub.*, a.title as assignment_title, a.total_marks, a.course_id,
                       u.name as student_name, u.email as student_email,
                       c.course_name, c.course_code
                       FROM assignment_submissions asub 
                       JOIN assignments a ON asub.assignment_id = a.id 
                       JOIN users u ON asub.student_id = u.id 
                       JOIN courses c ON a.course_id = c.id
                       WHERE asub.id = ? AND c.faculty_id = ?");
$stmt->bind_param("ii", $submission_id, $faculty_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: view_courses.php');
    exit();
}

$submission = $result->fetch_assoc();
$stmt->close();

$error = '';
$success = '';

// Handle grading form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $marks_obtained = floatval($_POST['marks_obtained']);
    $feedback = trim($_POST['feedback']);
    
    if ($marks_obtained < 0 || $marks_obtained > $submission['total_marks']) {
        $error = "Marks must be between 0 and {$submission['total_marks']}!";
    } else {
        $graded_at = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("UPDATE assignment_submissions 
                               SET marks_obtained = ?, feedback = ?, graded_by = ?, graded_at = ?, status = 'Graded' 
                               WHERE id = ?");
        $stmt->bind_param("dsisi", $marks_obtained, $feedback, $faculty_id, $graded_at, $submission_id);
        
        if ($stmt->execute()) {
            $success = 'Submission graded successfully!';
            
            // Send notification to student
            $course_name = $submission['course_code'] . ' - ' . $submission['course_name'];
            notifyGradeReceived($conn, $submission['student_id'], 'assignment', $course_name, $submission['assignment_title'], $marks_obtained, $submission['total_marks']);
            
            // Refresh submission data
            $submission['marks_obtained'] = $marks_obtained;
            $submission['feedback'] = $feedback;
            $submission['graded_at'] = $graded_at;
            $submission['status'] = 'Graded';
        } else {
            $error = 'Failed to save grade. Please try again.';
        }
        $stmt->close();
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
    <title>Grade Submission - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="view_courses.php">My Courses</a> / 
            <a href="view_submissions.php?assignment_id=<?php echo $submission['assignment_id']; ?>">Submissions</a> / 
            Grade
        </div>

        <div class="page-header">
            <h1>Grade Submission</h1>
            <p><?php echo htmlspecialchars($submission['course_code']); ?> - <?php echo htmlspecialchars($submission['assignment_title']); ?></p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg">
                <?php echo htmlspecialchars($success); ?>
                <a href="view_submissions.php?assignment_id=<?php echo $submission['assignment_id']; ?>" 
                   style="color: white; text-decoration: underline; margin-left: 10px;">Back to Submissions</a>
            </div>
        <?php endif; ?>

        <div class="grading-layout">
            <!-- Student Submission Info -->
            <div class="submission-details-card">
                <h2>Submission Details</h2>
                
                <div class="detail-item">
                    <span class="detail-label">Student:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($submission['student_name']); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($submission['student_email']); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Submitted:</span>
                    <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($submission['submitted_at'])); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="status-badge status-<?php echo strtolower($submission['status']); ?>">
                        <?php echo htmlspecialchars($submission['status']); ?>
                    </span>
                </div>
                
                <?php if ($submission['submission_text']): ?>
                    <div class="submission-text-section">
                        <h3>Submission Text:</h3>
                        <div class="submission-text-content">
                            <?php echo nl2br(htmlspecialchars($submission['submission_text'])); ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($submission['file_name']): ?>
                    <div class="detail-item">
                        <span class="detail-label">Attached File:</span>
                        <a href="<?php echo htmlspecialchars($submission['file_path']); ?>" 
                           class="file-download-link" download>
                            📎 <?php echo htmlspecialchars($submission['file_name']); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if ($submission['graded_at']): ?>
                    <div class="graded-info">
                        <p><strong>Graded on:</strong> <?php echo date('M j, Y g:i A', strtotime($submission['graded_at'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Grading Form -->
            <div class="grading-form-card">
                <h2><?php echo $submission['status'] == 'Graded' ? 'Update Grade' : 'Grade Submission'; ?></h2>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="marks_obtained">Marks Obtained * (out of <?php echo $submission['total_marks']; ?>)</label>
                        <input type="number" id="marks_obtained" name="marks_obtained" 
                               step="0.01" min="0" max="<?php echo $submission['total_marks']; ?>" required
                               value="<?php echo $submission['marks_obtained'] !== null ? htmlspecialchars($submission['marks_obtained']) : ''; ?>">
                        <small class="info-text">Enter marks between 0 and <?php echo $submission['total_marks']; ?></small>
                    </div>

                    <div class="form-group">
                        <label for="feedback">Feedback for Student</label>
                        <textarea id="feedback" name="feedback" rows="8" 
                                  placeholder="Provide detailed feedback on the student's work, highlighting strengths and areas for improvement..."><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
                        <small class="info-text">Constructive feedback helps students learn and improve</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <?php echo $submission['status'] == 'Graded' ? 'Update Grade' : 'Submit Grade'; ?>
                        </button>
                        <a href="view_submissions.php?assignment_id=<?php echo $submission['assignment_id']; ?>" 
                           class="btn-secondary">Cancel</a>
                    </div>
                </form>

                <?php if ($submission['status'] == 'Graded' && $submission['marks_obtained'] !== null): ?>
                    <div class="grade-summary">
                        <h3>Current Grade</h3>
                        <div class="grade-display">
                            <span class="grade-number"><?php echo $submission['marks_obtained']; ?></span> / 
                            <span class="grade-total"><?php echo $submission['total_marks']; ?></span>
                        </div>
                        <div class="grade-percentage">
                            <?php 
                            $percentage = ($submission['marks_obtained'] / $submission['total_marks']) * 100;
                            echo number_format($percentage, 2) . '%';
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
