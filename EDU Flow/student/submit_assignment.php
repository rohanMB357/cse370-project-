<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header('Location: ../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['assignment_id']) ? intval($_GET['assignment_id']) : 0;

// Fetch assignment details and verify enrollment
$stmt = $conn->prepare("SELECT a.*, c.course_name, c.course_code, c.id as course_id, u.name as faculty_name
                       FROM assignments a
                       JOIN courses c ON a.course_id = c.id
                       JOIN users u ON c.faculty_id = u.id
                       JOIN course_enrollments ce ON c.id = ce.course_id
                       WHERE a.id = ? AND ce.student_id = ? AND ce.status = 'Active' AND a.status = 'Published'");
$stmt->bind_param("ii", $assignment_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: my_courses.php');
    exit();
}

$assignment = $result->fetch_assoc();
$stmt->close();

// Check if already submitted
$stmt = $conn->prepare("SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?");
$stmt->bind_param("ii", $assignment_id, $student_id);
$stmt->execute();
$existing_submission = $stmt->get_result()->fetch_assoc();
$stmt->close();

$error = '';
$success = '';

// Handle submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$existing_submission) {
    $submission_text = trim($_POST['submission_text']);
    $file_path = null;
    $file_name = null;
    
    // Check if assignment is overdue
    $is_overdue = strtotime($assignment['due_date']) < time();
    if ($is_overdue && !$assignment['allow_late_submission']) {
        $error = 'This assignment is overdue and no longer accepts submissions!';
    } else {
        // Handle file upload
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
            $file = $_FILES['submission_file'];
            $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'zip'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_ext, $allowed_types)) {
                $error = 'Invalid file type! Allowed: PDF, DOC, TXT, ZIP';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $error = 'File size exceeds 10MB limit!';
            } else {
                $new_filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
                $upload_dir = '../uploads/assignments/';
                $file_path = $upload_dir . $new_filename;
                
                if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                    $error = 'Failed to upload file!';
                }
                $file_name = $file['name'];
            }
        }
        
        if (!$error) {
            if (empty($submission_text) && !$file_path) {
                $error = 'Please provide either text submission or upload a file!';
            } else {
                $status = $is_overdue ? 'Late' : 'Submitted';
                $stmt = $conn->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, file_name, file_path, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iissss", $assignment_id, $student_id, $submission_text, $file_name, $file_path, $status);
                
                if ($stmt->execute()) {
                    $success = 'Assignment submitted successfully!';
                    header("refresh:2;url=my_submissions.php");
                } else {
                    $error = 'Failed to submit assignment. Please try again.';
                    if ($file_path) unlink($file_path);
                }
                $stmt->close();
            }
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
    <title>Submit Assignment - EDU Flow</title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="my_courses.php">My Courses</a> / 
            <a href="view_assignments.php?course_id=<?php echo $assignment['course_id']; ?>">Assignments</a> / 
            Submit
        </div>

        <div class="page-header">
            <h1>Submit Assignment</h1>
            <p><?php echo htmlspecialchars($assignment['course_code']); ?> - <?php echo htmlspecialchars($assignment['course_name']); ?></p>
        </div>

        <?php if ($existing_submission): ?>
            <div class="info-msg">
                <strong>Already Submitted!</strong> You have already submitted this assignment. 
                <a href="my_submissions.php" style="color: #667eea; text-decoration: underline;">View your submission</a>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg">
                <?php echo htmlspecialchars($success); ?>
                <br>Redirecting to submissions page...
            </div>
        <?php endif; ?>

        <div class="submission-layout">
            <!-- Assignment Details -->
            <div class="assignment-details-box">
                <h2>Assignment Details</h2>
                
                <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                
                <div class="detail-item">
                    <span class="detail-label">Instructor:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($assignment['faculty_name']); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Due Date:</span>
                    <span class="detail-value <?php echo strtotime($assignment['due_date']) < time() ? 'text-danger' : ''; ?>">
                        <?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?>
                    </span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Total Marks:</span>
                    <span class="detail-value"><?php echo $assignment['total_marks']; ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Late Submission:</span>
                    <span class="detail-value">
                        <?php echo $assignment['allow_late_submission'] ? '✅ Allowed' : '❌ Not Allowed'; ?>
                    </span>
                </div>
                
                <div class="assignment-description-section">
                    <h4>Instructions:</h4>
                    <p><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                </div>
            </div>

            <!-- Submission Form -->
            <?php if (!$existing_submission): ?>
                <div class="submission-form-box">
                    <h2>Your Submission</h2>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="submission_text">Text Submission (Optional)</label>
                            <textarea id="submission_text" name="submission_text" rows="10" 
                                      placeholder="Type your assignment answer here..."></textarea>
                            <small class="info-text">Provide your answer in text format if applicable</small>
                        </div>

                        <div class="form-group">
                            <label for="submission_file">Upload File (Optional)</label>
                            <input type="file" id="submission_file" name="submission_file" 
                                   accept=".pdf,.doc,.docx,.txt,.zip">
                            <small class="info-text">Allowed file types: PDF, DOC, TXT, ZIP (Max size: 10MB)</small>
                        </div>

                        <p class="submission-note">
                            <strong>Note:</strong> You must provide either a text submission or upload a file (or both). Once submitted, you cannot modify your submission.
                        </p>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Submit Assignment</button>
                            <a href="view_assignments.php?course_id=<?php echo $assignment['course_id']; ?>" 
                               class="btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
