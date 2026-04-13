<?php
session_start();
require_once '../DBConnect.php';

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

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['material_file'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    if (empty($title)) {
        $error = 'Material title is required!';
    } elseif ($_FILES['material_file']['error'] == 0) {
        $file = $_FILES['material_file'];
        $allowed_types = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed_types)) {
            $error = 'Invalid file type! Allowed: PDF, DOC, PPT, XLS, TXT, ZIP';
        } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
            $error = 'File size exceeds 10MB limit!';
        } else {
            // Create unique filename
            $new_filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
            $upload_dir = '../uploads/course_materials/';
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Insert into database
                $stmt = $conn->prepare("INSERT INTO course_materials (course_id, title, description, file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssiii", $course_id, $title, $description, $file['name'], $upload_path, $file_ext, $file['size'], $faculty_id);
                
                if ($stmt->execute()) {
                    $success = 'Course material uploaded successfully!';
                } else {
                    $error = 'Failed to save material information!';
                    unlink($upload_path);
                }
                $stmt->close();
            } else {
                $error = 'Failed to upload file!';
            }
        }
    } else {
        $error = 'Please select a file to upload!';
    }
}

// Fetch all materials for this course
$stmt = $conn->prepare("SELECT cm.*, u.name as uploader_name FROM course_materials cm JOIN users u ON cm.uploaded_by = u.id WHERE cm.course_id = ? ORDER BY cm.created_at DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$materials = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <title>Course Materials - <?php echo htmlspecialchars($course['course_name']); ?></title>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="main-container">
        <div class="breadcrumb">
            <a href="view_courses.php">My Courses</a> / 
            <a href="course_details.php?id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['course_code']); ?></a> / 
            Materials
        </div>

        <div class="page-header">
            <h1>Course Materials</h1>
            <p><?php echo htmlspecialchars($course['course_name']); ?></p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Upload Form -->
        <div class="upload-section">
            <h2>Upload New Material</h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group flex-2">
                        <label for="title">Material Title *</label>
                        <input type="text" id="title" name="title" required 
                               placeholder="e.g., Lecture Notes - Week 1">
                    </div>
                    
                    <div class="form-group flex-1">
                        <label for="material_file">Select File *</label>
                        <input type="file" id="material_file" name="material_file" required 
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" 
                              placeholder="Brief description of the material..."></textarea>
                </div>

                <small class="info-text">Allowed file types: PDF, DOC, PPT, XLS, TXT, ZIP (Max size: 10MB)</small>
                <br><br>
                <button type="submit" class="btn-primary">Upload Material</button>
            </form>
        </div>

        <!-- Materials List -->
        <div class="materials-section">
            <h2>Uploaded Materials (<?php echo count($materials); ?>)</h2>
            
            <?php if (empty($materials)): ?>
                <div class="empty-state-small">
                    <p>No materials uploaded yet. Upload your first material above!</p>
                </div>
            <?php else: ?>
                <div class="materials-list">
                    <?php foreach ($materials as $material): ?>
                        <div class="material-card">
                            <div class="material-icon">
                                <?php
                                $icon_map = [
                                    'pdf' => '📄',
                                    'doc' => '📝', 'docx' => '📝',
                                    'ppt' => '📊', 'pptx' => '📊',
                                    'xls' => '📈', 'xlsx' => '📈',
                                    'txt' => '📃',
                                    'zip' => '📦'
                                ];
                                echo $icon_map[$material['file_type']] ?? '📄';
                                ?>
                            </div>
                            <div class="material-info">
                                <h3><?php echo htmlspecialchars($material['title']); ?></h3>
                                <?php if ($material['description']): ?>
                                    <p class="material-description"><?php echo htmlspecialchars($material['description']); ?></p>
                                <?php endif; ?>
                                <div class="material-meta">
                                    <span><?php echo htmlspecialchars($material['file_name']); ?></span>
                                    <span><?php echo number_format($material['file_size'] / 1024, 2); ?> KB</span>
                                    <span>Uploaded: <?php echo date('M j, Y', strtotime($material['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="material-actions">
                                <a href="<?php echo htmlspecialchars($material['file_path']); ?>" 
                                   class="btn-action" download>Download</a>
                                <a href="delete_material.php?id=<?php echo $material['id']; ?>&course_id=<?php echo $course_id; ?>" 
                                   class="btn-action btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this material?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
