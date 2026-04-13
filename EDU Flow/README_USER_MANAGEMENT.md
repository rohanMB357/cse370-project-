# User Management System - Setup Instructions

## Database Setup

1. **Import the users table:**
   - Open phpMyAdmin
   - Select your database (or create a new one)
   - Import the `users.sql` file or run the SQL commands manually

2. **Test credentials** (password for all: `password123`):
   - Student: `student@example.com`
   - Faculty: `faculty@example.com`

## File Structure

```
EDU Flow/
├── users.sql              # Database schema with sample data
├── register.php           # User registration page
├── login.php              # User login page (updated)
├── logout.php             # Logout functionality
├── profile.php            # User profile view/edit page
├── auth_check.php         # Authentication helper functions
├── DBConnect.php          # Database connection (existing)
├── home.php               # Faculty dashboard (existing)
├── student/
│   └── student_dashboard.php  # Student dashboard (existing)
└── css/
    └── style.css          # Styles (existing)
```

## Features Implemented

### 1. User Registration (`register.php`)
- Full name, email, password fields
- Role selection (Student/Faculty)
- Password confirmation validation
- Email format validation
- Duplicate email check
- Password hashing using PHP's `password_hash()`
- Auto-redirect to login after successful registration

### 2. User Login (`login.php`)
- Email and password authentication
- Secure password verification using `password_verify()`
- Session-based authentication
- Role-based redirection:
  - Faculty → `home.php`
  - Student → `student/student_dashboard.php`
- Protection against SQL injection using prepared statements

### 3. User Profile (`profile.php`)
- View user information
- Edit name and email
- Change password (optional)
- Current password verification required
- Email verification status display
- Role badge display
- Session-protected (requires login)

### 4. Logout (`logout.php`)
- Complete session destruction
- Cookie cleanup
- Redirect to login page

### 5. Authentication Helper (`auth_check.php`)
- Reusable authentication check
- Helper functions:
  - `check_role($role)` - Check user's role
  - `require_role($role)` - Enforce role requirement
  - `is_email_verified()` - Check email verification status
  - `get_user_id()` - Get current user ID
  - `get_user_name()` - Get current user name
  - `get_user_email()` - Get current user email
  - `get_user_role()` - Get current user role

## Session Variables

When a user logs in, the following session variables are set:
- `$_SESSION['user_id']` - User's database ID
- `$_SESSION['user_name']` - User's full name
- `$_SESSION['user_email']` - User's email address
- `$_SESSION['role']` - User's role (Student/Faculty)
- `$_SESSION['email_verified']` - Email verification status (0/1)

## Security Features

✅ Password hashing using `PASSWORD_DEFAULT` algorithm
✅ Prepared statements to prevent SQL injection
✅ Email validation
✅ Session-based authentication
✅ CSRF protection through session verification
✅ Input sanitization with `htmlspecialchars()`
✅ Password strength requirement (minimum 6 characters)

## Usage Examples

### Protecting a page:
```php
<?php
require_once 'auth_check.php';
// Page content here - only accessible to logged-in users
?>
```

### Requiring specific role:
```php
<?php
require_once 'auth_check.php';
require_role('Faculty', 'student/student_dashboard.php');
// Only Faculty can access this page
?>
```

### Using helper functions:
```php
<?php
require_once 'auth_check.php';
echo "Welcome, " . get_user_name();
if (is_email_verified()) {
    echo " (Verified)";
}
?>
```

## Testing the System

1. **Register a new user:**
   - Go to `register.php`
   - Fill in the form with your details
   - Select role (Student or Faculty)
   - Submit

2. **Login:**
   - Go to `login.php`
   - Use your registered email and password
   - You'll be redirected based on your role

3. **View/Edit Profile:**
   - After login, go to `profile.php`
   - View your information
   - Edit name/email
   - Optionally change password

4. **Logout:**
   - Click logout or go to `logout.php`
   - You'll be redirected to login page

## Database Schema

```sql
users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(100) UNIQUE,
  password VARCHAR(255),
  role ENUM('Student', 'Faculty'),
  email_verified TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP,
  updated_at TIMESTAMP
)
```

## Next Steps (Optional Enhancements)

- Email verification system with tokens
- Password reset functionality
- Remember me functionality
- User activity logging
- Admin panel for user management
- Profile picture upload
- Two-factor authentication (2FA)
