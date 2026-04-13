<?php
session_start();
require_once '../DBConnect.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle repository deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $repo_id = intval($_GET['delete']);
    $delete_stmt = $conn->prepare("DELETE FROM github_repositories WHERE id = ? AND user_id = ?");
    if ($delete_stmt) {
        $delete_stmt->bind_param("ii", $repo_id, $user_id);
        if ($delete_stmt->execute()) {
            $success = "Repository deleted successfully!";
        } else {
            $error = "Failed to delete repository";
        }
        $delete_stmt->close();
    }
}

// Handle add repository form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_repository'])) {
    $repo_url = trim($_POST['repo_url']);
    $repo_name = trim($_POST['repo_name']);
    $description = trim($_POST['description']);
    $course_id = !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;
    $assignment_id = !empty($_POST['assignment_id']) ? intval($_POST['assignment_id']) : null;
    
    // Validation
    if (empty($repo_url) || empty($repo_name)) {
        $error = "Repository URL and name are required";
    } elseif (!filter_var($repo_url, FILTER_VALIDATE_URL)) {
        $error = "Please enter a valid URL";
    } elseif (strpos($repo_url, 'github.com') === false) {
        $error = "Please enter a valid GitHub repository URL (must contain github.com)";
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO github_repositories (user_id, course_id, assignment_id, repo_url, repo_name, description) VALUES (?, ?, ?, ?, ?, ?)");
        if ($insert_stmt) {
            $insert_stmt->bind_param("iiisss", $user_id, $course_id, $assignment_id, $repo_url, $repo_name, $description);
            if ($insert_stmt->execute()) {
                $success = "Repository added successfully!";
            } else {
                $error = "Failed to add repository";
            }
            $insert_stmt->close();
        }
    }
}

// Fetch user's repositories
$repositories = [];
$stmt = $conn->prepare("SELECT gr.*, c.course_name, a.title as assignment_title 
                        FROM github_repositories gr 
                        LEFT JOIN courses c ON gr.course_id = c.id 
                        LEFT JOIN assignments a ON gr.assignment_id = a.id 
                        WHERE gr.user_id = ? 
                        ORDER BY gr.created_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $repositories[] = $row;
    }
    $stmt->close();
}

// Fetch enrolled courses for dropdown
$courses = [];
$course_stmt = $conn->prepare("SELECT c.id, c.course_code, c.course_name 
                               FROM courses c 
                               INNER JOIN course_enrollments e ON c.id = e.course_id 
                               WHERE e.student_id = ?");
if ($course_stmt) {
    $course_stmt->bind_param("i", $user_id);
    $course_stmt->execute();
    $result = $course_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
    $course_stmt->close();
}

// Fetch assignments for selected course (AJAX will handle this)
$assignments = [];
if (isset($_GET['course_id']) && is_numeric($_GET['course_id'])) {
    $selected_course = intval($_GET['course_id']);
    $assign_stmt = $conn->prepare("SELECT id, title FROM assignments WHERE course_id = ?");
    if ($assign_stmt) {
        $assign_stmt->bind_param("i", $selected_course);
        $assign_stmt->execute();
        $result = $assign_stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $assignments[] = $row;
        }
        $assign_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GitHub Repositories - EDU Flow</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <div>
                <h1>
                    <svg height="32" width="32" viewBox="0 0 16 16" fill="currentColor" style="vertical-align: middle; margin-right: 10px;">
                        <path d="M2 2.5A2.5 2.5 0 014.5 0h8.75a.75.75 0 01.75.75v12.5a.75.75 0 01-.75.75h-2.5a.75.75 0 110-1.5h1.75v-2h-8a1 1 0 00-.714 1.7.75.75 0 01-1.072 1.05A2.495 2.495 0 012 11.5v-9zm10.5-1V9h-8c-.356 0-.694.074-1 .208V2.5a1 1 0 011-1h8zM5 12.25v3.25a.25.25 0 00.4.2l1.45-1.087a.25.25 0 01.3 0L8.6 15.7a.25.25 0 00.4-.2v-3.25a.25.25 0 00-.25-.25h-3.5a.25.25 0 00-.25.25z"></path>
                    </svg>
                    GitHub Repositories
                </h1>
                <p>Manage your coursework repositories and link them to assignments</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Add Repository Form -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h2>Add New Repository</h2>
            </div>
            <div class="card-body">
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label for="repo_name">Repository Name *</label>
                        <input 
                            type="text" 
                            id="repo_name" 
                            name="repo_name" 
                            class="form-control"
                            placeholder="my-awesome-project"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="repo_url">Repository URL *</label>
                        <input 
                            type="text" 
                            id="repo_url" 
                            name="repo_url" 
                            class="form-control"
                            placeholder="https://github.com/username/repository"
                            required
                        >
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="description">Description</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            class="form-control"
                            rows="3"
                            placeholder="Brief description of your project..."
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Course (Optional)</label>
                        <select id="course_id" name="course_id" class="form-control">
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="assignment_id">Assignment (Optional)</label>
                        <select id="assignment_id" name="assignment_id" class="form-control">
                            <option value="">-- Select Assignment --</option>
                            <?php 
                            if (isset($_POST['course_id']) && !empty($_POST['course_id'])) {
                                $selected_course = intval($_POST['course_id']);
                                $assign_stmt = $conn->prepare("SELECT id, title FROM assignments WHERE course_id = ?");
                                if ($assign_stmt) {
                                    $assign_stmt->bind_param("i", $selected_course);
                                    $assign_stmt->execute();
                                    $result = $assign_stmt->get_result();
                                    while ($row = $result->fetch_assoc()) {
                                        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['title']) . '</option>';
                                    }
                                    $assign_stmt->close();
                                }
                            }
                            ?>
                        </select>
                        <small style="display: block; margin-top: 5px; color: #666; font-size: 0.85em;">Assignments will appear after selecting a course and submitting</small>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <button type="submit" name="add_repository" class="btn btn-primary">
                            <svg height="16" width="16" viewBox="0 0 16 16" fill="currentColor" style="vertical-align: middle; margin-right: 5px;">
                                <path d="M7.75 2a.75.75 0 01.75.75V7h4.25a.75.75 0 110 1.5H8.5v4.25a.75.75 0 11-1.5 0V8.5H2.75a.75.75 0 010-1.5H7V2.75A.75.75 0 017.75 2z"></path>
                            </svg>
                            Add Repository
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>

        <!-- Repository List -->
        <div class="card">
            <div class="card-header">
                <h2>Your Repositories (<?php echo count($repositories); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($repositories)): ?>
                    <div class="empty-state">
                        <svg height="64" width="64" viewBox="0 0 16 16" fill="#8b949e">
                            <path d="M2 2.5A2.5 2.5 0 014.5 0h8.75a.75.75 0 01.75.75v12.5a.75.75 0 01-.75.75h-2.5a.75.75 0 110-1.5h1.75v-2h-8a1 1 0 00-.714 1.7.75.75 0 01-1.072 1.05A2.495 2.495 0 012 11.5v-9zm10.5-1V9h-8c-.356 0-.694.074-1 .208V2.5a1 1 0 011-1h8zM5 12.25v3.25a.25.25 0 00.4.2l1.45-1.087a.25.25 0 01.3 0L8.6 15.7a.25.25 0 00.4-.2v-3.25a.25.25 0 00-.25-.25h-3.5a.25.25 0 00-.25.25z"></path>
                        </svg>
                        <p>No repositories added yet</p>
                        <p style="color: #666; font-size: 0.9em;">Add your first repository using the form above</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($repositories as $repo): ?>
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #667eea;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                <h3 style="margin: 0; font-size: 1.2em; color: #333; display: flex; align-items: center; gap: 8px;">
                                    <svg height="20" width="20" viewBox="0 0 16 16" fill="#8b949e">
                                        <path d="M2 2.5A2.5 2.5 0 014.5 0h8.75a.75.75 0 01.75.75v12.5a.75.75 0 01-.75.75h-2.5a.75.75 0 110-1.5h1.75v-2h-8a1 1 0 00-.714 1.7.75.75 0 01-1.072 1.05A2.495 2.495 0 012 11.5v-9zm10.5-1V9h-8c-.356 0-.694.074-1 .208V2.5a1 1 0 011-1h8zM5 12.25v3.25a.25.25 0 00.4.2l1.45-1.087a.25.25 0 01.3 0L8.6 15.7a.25.25 0 00.4-.2v-3.25a.25.25 0 00-.25-.25h-3.5a.25.25 0 00-.25.25z"></path>
                                    </svg>
                                    <?php echo htmlspecialchars($repo['repo_name']); ?>
                                </h3>
                                <div style="display: flex; gap: 8px;">
                                    <a href="<?php echo htmlspecialchars($repo['repo_url']); ?>" target="_blank" class="btn btn-secondary" style="font-size: 0.9em; padding: 6px 12px;">
                                        View on GitHub
                                    </a>
                                    <a href="?delete=<?php echo $repo['id']; ?>" class="btn btn-danger" style="font-size: 0.9em; padding: 6px 12px;" onclick="return confirm('Are you sure you want to delete this repository link?')">
                                        Delete
                                    </a>
                                </div>
                            </div>

                            <?php if (!empty($repo['description'])): ?>
                                <p style="color: #555; margin: 0 0 12px 0; line-height: 1.5;"><?php echo htmlspecialchars($repo['description']); ?></p>
                            <?php endif; ?>

                            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">
                                <?php if (!empty($repo['course_name'])): ?>
                                    <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.85em; display: inline-flex; align-items: center; gap: 5px;">
                                        <svg height="12" width="12" viewBox="0 0 16 16" fill="currentColor">
                                            <path d="M2 1.75C2 .784 2.784 0 3.75 0h8.5C13.216 0 14 .784 14 1.75v12.5A1.75 1.75 0 0112.25 16h-8.5A1.75 1.75 0 012 14.25V1.75zm1.75-.25a.25.25 0 00-.25.25v12.5c0 .138.112.25.25.25h8.5a.25.25 0 00.25-.25V1.75a.25.25 0 00-.25-.25h-8.5zM5 4.75A.75.75 0 015.75 4h4.5a.75.75 0 010 1.5h-4.5A.75.75 0 015 4.75zM5.75 7a.75.75 0 000 1.5h4.5a.75.75 0 000-1.5h-4.5zM5 10.75A.75.75 0 015.75 10h4.5a.75.75 0 010 1.5h-4.5a.75.75 0 01-.75-.75z"></path>
                                        </svg>
                                        <?php echo htmlspecialchars($repo['course_name']); ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($repo['assignment_title'])): ?>
                                    <span style="background: #4CAF50; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.85em; display: inline-flex; align-items: center; gap: 5px;">
                                        <svg height="12" width="12" viewBox="0 0 16 16" fill="currentColor">
                                            <path d="M1.5 3.25c0-.966.784-1.75 1.75-1.75h2.5c.698 0 1.355.332 1.75.886A2.25 2.25 0 019.25 1.5h2.5c.966 0 1.75.784 1.75 1.75v9.5A1.75 1.75 0 0111.75 14h-2.5a.75.75 0 01-.75-.75v-.5a.75.75 0 00-.75-.75h-.5a.75.75 0 00-.75.75v.5a.75.75 0 01-.75.75h-2.5A1.75 1.75 0 011.5 12.75v-9.5zM3.25 3a.25.25 0 00-.25.25v9.5c0 .138.112.25.25.25h2.5v-.5A2.25 2.25 0 018 10.25h.5A2.25 2.25 0 0110.75 12v.25h2.5a.25.25 0 00.25-.25v-9.5a.25.25 0 00-.25-.25h-2.5a.75.75 0 00-.75.75v4.5a.75.75 0 01-1.5 0v-4.5a.75.75 0 00-.75-.75h-2.5z"></path>
                                        </svg>
                                        <?php echo htmlspecialchars($repo['assignment_title']); ?>
                                    </span>
                                <?php endif; ?>

                                <span style="color: #666; font-size: 0.85em;">
                                    Added <?php echo date('M j, Y', strtotime($repo['created_at'])); ?>
                                </span>
                            </div>

                            <div style="background: white; padding: 10px; border-radius: 4px; font-family: monospace; font-size: 0.9em;">
                                <a href="<?php echo htmlspecialchars($repo['repo_url']); ?>" target="_blank" style="color: #667eea; text-decoration: none;">
                                    <?php echo htmlspecialchars($repo['repo_url']); ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
