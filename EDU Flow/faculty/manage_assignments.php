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

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $total_marks = intval($_POST['total_marks']);
    $due_date = $_POST['due_date'];
    $allow_late = isset($_POST['allow_late_submission']) ? 1 : 0;
    $status = $_POST['status'];
    
    if (empty($title) || empty($description) || empty($due_date)) {
        $error = 'Title, description, and due date are required!';
    } elseif ($total_marks < 1 || $total_marks > 1000) {
        $error = 'Total marks must be between 1 and 1000!';
    } else {
        $stmt = $conn->prepare("INSERT INTO assignments (course_id, title, description, total_marks, due_date, allow_late_submission, created_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issisiss", $course_id, $title, $description, $total_marks, $due_date, $allow_late, $faculty_id, $status);
        
        if ($stmt->execute()) {
            $assignment_id = $stmt->insert_id;
            $success = 'Assignment created successfully!';
            
            // Send notifications to enrolled students
            if ($status === 'Published') {
                notifyNewAssignment($conn, $course_id, $assignment_id, $course['course_code'], $title, $due_date);
            }
            
            $_POST = array();
        } else {
            $error = 'Failed to create assignment!';
        }
        $stmt->close();
    }
}

// Fetch all assignments for this course
$stmt = $conn->prepare("SELECT a.*, COUNT(DISTINCT asub.id) as submission_count 
                       FROM assignments a 
                       LEFT JOIN assignment_submissions asub ON a.id = asub.assignment_id 
                       WHERE a.course_id = ? 
                       GROUP BY a.id 
                       ORDER BY a.due_date DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title>Manage Assignments - <?php echo htmlspecialchars($course['course_name']); ?></title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="view_courses.php">My Courses</a> / 
            <a href="course_details.php?id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['course_code']); ?></a> / 
            Assignments
        </div>

        <div class="page-header">
            <h1>Manage Assignments</h1>
            <p><?php echo htmlspecialchars($course['course_name']); ?></p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Create Assignment Form -->
        <div class="create-assignment-section">
            <h2>Create New Assignment</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">Assignment Title *</label>
                    <input type="text" id="title" name="title" required 
                           placeholder="e.g., Problem Set 1 - Data Structures"
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="5" required 
                              placeholder="Detailed assignment instructions, requirements, and submission guidelines..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="total_marks">Total Marks *</label>
                        <input type="number" id="total_marks" name="total_marks" required min="1" max="1000"
                               value="<?php echo isset($_POST['total_marks']) ? htmlspecialchars($_POST['total_marks']) : '100'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="due_date">Due Date & Time *</label>
                        <input type="datetime-local" id="due_date" name="due_date" required
                               value="<?php echo isset($_POST['due_date']) ? htmlspecialchars($_POST['due_date']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="Draft">Draft (Not visible to students)</option>
                            <option value="Published" selected>Published (Visible to students)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="allow_late_submission" value="1">
                        Allow late submissions
                    </label>
                </div>

                <button type="submit" class="btn-primary">Create Assignment</button>
            </form>
        </div>

        <!-- Assignments List -->
        <div class="assignments-section">
            <h2>All Assignments (<?php echo count($assignments); ?>)</h2>
            
            <?php if (empty($assignments)): ?>
                <div class="empty-state-small">
                    <p>No assignments created yet. Create your first assignment above!</p>
                </div>
            <?php else: ?>
                <div class="assignments-list">
                    <?php foreach ($assignments as $assignment): ?>
                        <div class="assignment-card status-<?php echo strtolower($assignment['status']); ?>">
                            <div class="assignment-header">
                                <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                                <span class="assignment-status status-<?php echo strtolower($assignment['status']); ?>">
                                    <?php echo htmlspecialchars($assignment['status']); ?>
                                </span>
                            </div>
                            
                            <p class="assignment-description">
                                <?php 
                                $desc = htmlspecialchars($assignment['description']);
                                echo strlen($desc) > 200 ? substr($desc, 0, 200) . '...' : $desc;
                                ?>
                            </p>
                            
                            <div class="assignment-meta">
                                <div class="meta-row">
                                    <span><strong>Total Marks:</strong> <?php echo $assignment['total_marks']; ?></span>
                                    <span><strong>Due:</strong> <?php echo date('M j, Y g:i A', strtotime($assignment['due_date'])); ?></span>
                                    <span><strong>Submissions:</strong> <?php echo $assignment['submission_count']; ?></span>
                                </div>
                                <div class="meta-row">
                                    <span>
                                        <?php if ($assignment['allow_late_submission']): ?>
                                            ✅ Late submissions allowed
                                        <?php else: ?>
                                            ❌ Late submissions not allowed
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="assignment-actions">
                                <a href="view_submissions.php?assignment_id=<?php echo $assignment['id']; ?>" 
                                   class="btn-action">View Submissions (<?php echo $assignment['submission_count']; ?>)</a>
                                <a href="edit_assignment.php?id=<?php echo $assignment['id']; ?>" 
                                   class="btn-action">Edit</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
