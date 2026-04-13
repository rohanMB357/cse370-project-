<?php
session_start();
require_once '../DBConnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Faculty') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['quiz_id'])) {
    header("Location: manage_quizzes.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$quiz_id = $_GET['quiz_id'];
$message = '';
$error = '';

// Verify quiz ownership
$stmt = $conn->prepare("SELECT q.*, c.course_name, c.course_code FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ? AND q.created_by = ?");
if (!$stmt) {
    die("Error preparing statement");
}
$stmt->bind_param("ii", $quiz_id, $faculty_id);
$stmt->execute();
$quiz_result = $stmt->get_result();

if ($quiz_result->num_rows === 0) {
    header("Location: manage_quizzes.php");
    exit();
}
$quiz = $quiz_result->fetch_assoc();

// Handle question creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $question_text = $_POST['question_text'];
    $question_type = 'Short Answer';
    $marks = $_POST['marks'];
    $correct_answer = $_POST['correct_answer'];
    
    // Get next order number
    $stmt = $conn->prepare("SELECT COALESCE(MAX(order_number), 0) + 1 as next_order FROM quiz_questions WHERE quiz_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order_number = $result->fetch_assoc()['next_order'];
        
        $stmt = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, marks, correct_answer, order_number) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("issisi", $quiz_id, $question_text, $question_type, $marks, $correct_answer, $order_number);
            if ($stmt->execute()) {
                $message = "Question added successfully!";
            } else {
                $error = "Error adding question.";
            }
        }
    }
}

// Handle question deletion
if (isset($_GET['delete_question'])) {
    $question_id = $_GET['delete_question'];
    $stmt = $conn->prepare("DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $question_id, $quiz_id);
        if ($stmt->execute()) {
            $message = "Question deleted successfully!";
        }
    }
}

// Fetch all questions
$questions = [];
$stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY order_number");
if ($stmt) {
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
}

// Calculate total marks
$total_marks = array_sum(array_column($questions, 'marks'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - <?php echo htmlspecialchars($quiz['title']); ?></title>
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
                <h1><?php echo htmlspecialchars($quiz['title']); ?></h1>
                <p class="quiz-meta">
                    <?php echo htmlspecialchars($quiz['course_code'] . ' - ' . $quiz['course_name']); ?> | 
                    Duration: <?php echo $quiz['duration_minutes']; ?> minutes | 
                    Total Marks: <?php echo $total_marks; ?> / <?php echo $quiz['total_marks']; ?>
                </p>
            </div>
            <a href="manage_quizzes.php" class="btn btn-secondary">← Back to Quizzes</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Add Question Form -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h2>Add New Question</h2>
            </div>
            <div class="card-body">
                <form method="POST" class="form-grid">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="question_text">Question Text *</label>
                        <textarea id="question_text" name="question_text" rows="4" required class="form-control" placeholder="Enter the question..."></textarea>
                    </div>
                
                    <div class="form-group">
                        <label for="marks">Marks *</label>
                        <input type="number" id="marks" name="marks" value="1" required min="1" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="correct_answer">Correct Answer *</label>
                        <input type="text" id="correct_answer" name="correct_answer" required class="form-control" placeholder="Enter the correct answer">
                    </div>
                
                    <div style="grid-column: 1 / -1;">
                        <button type="submit" name="add_question" class="btn btn-primary">Add Question</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Questions List -->
        <div class="card">
            <div class="card-header">
                <h2>Questions (<?php echo count($questions); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($questions)): ?>
                    <div class="empty-state">
                        <p>No questions added yet. Add your first question above.</p>
                    </div>
                <?php else: ?>
                    <div class="questions-list">
                        <?php foreach ($questions as $index => $question): ?>
                            <div class="question-card">
                                <div class="question-card-header">
                                    <div>
                                        <span class="question-number">Question <?php echo ($index + 1); ?></span>
                                        <span class="question-marks"><?php echo $question['marks']; ?> mark<?php echo $question['marks'] > 1 ? 's' : ''; ?></span>
                                    </div>
                                    <a href="?quiz_id=<?php echo $quiz_id; ?>&delete_question=<?php echo $question['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Delete this question?');">Delete</a>
                                </div>
                                
                                <p class="question-text"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
                                
                                <div class="question-answer-box">
                                    <strong>Correct Answer:</strong> 
                                    <span class="answer-text"><?php echo htmlspecialchars($question['correct_answer']); ?></span>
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
