<?php
session_start();
require_once 'DBConnect.php';

$error = '';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $redirect_url = ($_SESSION['role'] == 'Faculty') ? 'home.php' : 'student/student_dashboard.php';
    header("Location: $redirect_url");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format!';
    } else {
        // Fetch user from database
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] == 'Faculty') {
                    header('Location: home.php');
                } else {
                    header('Location: student/student_dashboard.php');
                }
                exit();
            } else {
                $error = 'Invalid email or password!';
            }
        } else {
            $error = 'Invalid email or password!';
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
    <link rel="stylesheet" href="css/style.css">
    <title>Login - EDU Flow</title>
</head>
<body class="auth-page">
    <!-- Navbar -->
    <nav class="auth-navbar">
        <div class="auth-nav-container">
            <div class="nav-logo">
                <h1><a href="index.php">EDU Flow</a></h1>
            </div>
            <div class="auth-nav-links">
                <a href="register.php" class="auth-nav-link">Create Account</a>
            </div>
        </div>
    </nav>
    
    <div class="page-container">
        <div class="login-container">
            <h2>Welcome Back! 👋</h2>
            <p class="subtitle">Login to your EDU Flow account</p>
        
        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn-login">Login</button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
    </div>
</body>
</html>
