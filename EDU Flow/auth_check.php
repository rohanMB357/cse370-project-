<?php
/**
 * Authentication Check Helper
 * Include this file at the top of any page that requires authentication
 * 
 * Usage: require_once 'auth_check.php';
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page
    header('Location: login.php');
    exit();
}

/**
 * Check if user has a specific role
 * @param string $required_role The role to check for (e.g., 'Student', 'Faculty')
 * @return bool True if user has the role, false otherwise
 */
function check_role($required_role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $required_role;
}

/**
 * Require a specific role to access the page
 * @param string $required_role The role required to access the page
 * @param string $redirect_url Where to redirect if user doesn't have the role (default: home.php)
 */
function require_role($required_role, $redirect_url = 'home.php') {
    if (!check_role($required_role)) {
        header("Location: $redirect_url");
        exit();
    }
}

/**
 * Check if user's email is verified
 * @return bool True if verified, false otherwise
 */
function is_email_verified() {
    return isset($_SESSION['email_verified']) && $_SESSION['email_verified'] == 1;
}

/**
 * Get current user's ID
 * @return int|null User ID or null if not logged in
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's name
 * @return string|null User name or null if not logged in
 */
function get_user_name() {
    return $_SESSION['user_name'] ?? null;
}

/**
 * Get current user's email
 * @return string|null User email or null if not logged in
 */
function get_user_email() {
    return $_SESSION['user_email'] ?? null;
}

/**
 * Get current user's role
 * @return string|null User role or null if not logged in
 */
function get_user_role() {
    return $_SESSION['role'] ?? null;
}
?>
