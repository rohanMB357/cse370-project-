<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is Faculty
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Faculty') {
    header('Location: ../login.php');
    exit();
}

$faculty_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['assignment_id']) ? intval($_GET['assignment_id']) : 0;

// Verify assignment ownership through course
$stmt = $conn->prepare("SELECT a.*, c.course_name, c.course_code 
                       FROM assignments a 
                       JOIN courses c ON a.course_id = c.id 
                       WHERE a.id = ? AND c.faculty_id = ?");
$stmt->bind_param("ii", $assignment_id, $faculty_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: view_courses.php');
    exit();
}

$assignment = $result->fetch_assoc();
$stmt->close();

// Fetch all submissions for this assignment
$stmt = $conn->prepare("SELECT asub.*, u.name as student_name, u.email as student_email 
                       FROM assignment_submissions asub 
                       JOIN users u ON asub.student_id = u.id 
                       WHERE asub.assignment_id = ? 
                       ORDER BY asub.submitted_at DESC");
$stmt->bind_param("i", $assignment_id);
$stmt->execute();
$submissions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate statistics
$total_submissions = count($submissions);
$graded_count = 0;
$pending_count = 0;
$late_count = 0;

foreach ($submissions as $sub) {
    if ($sub['status'] == 'Graded') $graded_count++;
    else $pending_count++;
    
    if ($sub['status'] == 'Late') $late_count++;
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
    <title>View Submissions - <?php echo htmlspecialchars($assignment['title']); ?></title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="view_courses.php">My Courses</a> / 
            <a href="manage_assignments.php?course_id=<?php echo $assignment['course_id']; ?>">Assignments</a> / 
            Submissions
        </div>

        <div class="assignment-detail-header">
            <div>
                <h1><?php echo htmlspecialchars($assignment['title']); ?></h1>
                <p class="course-info"><?php echo htmlspecialchars($assignment['course_code']); ?> - <?php echo htmlspecialchars($assignment['course_name']); ?></p>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_submissions; ?></div>
                <div class="stat-label">Total Submissions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $graded_count; ?></div>
                <div class="stat-label">Graded</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_count; ?></div>
                <div class="stat-label">Pending Grading</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $late_count; ?></div>
                <div class="stat-label">Late Submissions</div>
            </div>
        </div>

        <!-- Submissions List -->
        <div class="submissions-section">
            <h2>Student Submissions</h2>
            
            <?php if (empty($submissions)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <h3>No Submissions Yet</h3>
                    <p>No students have submitted this assignment yet.</p>
                </div>
            <?php else: ?>
                <div class="submissions-table-wrapper">
                    <table class="submissions-table">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Submitted At</th>
                                <th>Status</th>
                                <th>Marks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $submission): ?>
                                <tr class="submission-row status-<?php echo strtolower($submission['status']); ?>">
                                    <td class="student-name"><?php echo htmlspecialchars($submission['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($submission['student_email']); ?></td>
                                    <td>
                                        <?php 
                                        echo date('M j, Y g:i A', strtotime($submission['submitted_at']));
                                        if (strtotime($submission['submitted_at']) > strtotime($assignment['due_date'])) {
                                            echo ' <span class="late-badge">LATE</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($submission['status']); ?>">
                                            <?php echo htmlspecialchars($submission['status']); ?>
                                        </span>
                                    </td>
                                    <td class="marks-cell">
                                        <?php 
                                        if ($submission['marks_obtained'] !== null) {
                                            echo htmlspecialchars($submission['marks_obtained']) . ' / ' . $assignment['total_marks'];
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td class="actions-cell">
                                        <a href="grade_submission.php?id=<?php echo $submission['id']; ?>" 
                                           class="btn-action btn-grade">
                                            <?php echo $submission['status'] == 'Graded' ? 'View/Edit Grade' : 'Grade'; ?>
                                        </a>
                                    </td>
                                </tr>
                                <!-- Submission Content Row -->
                                <tr class="submission-content-row">
                                    <td colspan="6">
                                        <div class="submission-content">
                                            <div class="content-section">
                                                <?php if (!empty($submission['file_path'])): ?>
                                                    <div class="file-submission">
                                                        <strong>📎 Submitted File:</strong>
                                                        <?php 
                                                        // Remove ../ from path and construct proper URL
                                                        $clean_path = str_replace('../', '', $submission['file_path']);
                                                        ?>
                                                        <a href="/EDU%20Flow/<?php echo htmlspecialchars($clean_path); ?>" 
                                                           class="file-link" 
                                                           download>
                                                            📥 Download: <?php echo basename($submission['file_path']); ?>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($submission['submission_text'])): ?>
                                                    <div class="text-submission">
                                                        <strong>📝 Submission Text:</strong>
                                                        <div class="submission-text-content">
                                                            <?php echo nl2br(htmlspecialchars($submission['submission_text'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (empty($submission['file_path']) && empty($submission['submission_text'])): ?>
                                                    <p class="no-content">No submission content available.</p>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if ($submission['status'] == 'Graded' && !empty($submission['feedback'])): ?>
                                                <div class="feedback-section">
                                                    <strong>💬 Feedback Given:</strong>
                                                    <div class="feedback-content">
                                                        <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?>
                                                    </div>
                                                    <?php if (!empty($submission['graded_at'])): ?>
                                                        <p class="graded-info">
                                                            Graded on: <?php echo date('M j, Y g:i A', strtotime($submission['graded_at'])); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
