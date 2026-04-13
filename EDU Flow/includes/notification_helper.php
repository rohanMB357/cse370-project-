<?php
/**
 * Notification Helper Functions
 * Handles creating notifications for students
 */

/**
 * Create notification for user(s)
 */
function createNotification($conn, $user_id, $type, $title, $message, $reference_id = null, $reference_type = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, reference_id, reference_type) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isssss", $user_id, $type, $title, $message, $reference_id, $reference_type);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    return false;
}

/**
 * Notify all students in a course
 */
function notifyEnrolledStudents($conn, $course_id, $type, $title, $message, $reference_id = null, $reference_type = null) {
    // Get all enrolled students
    $stmt = $conn->prepare("SELECT student_id FROM course_enrollments WHERE course_id = ? AND status = 'Active'");
    if ($stmt) {
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $count = 0;
        while ($row = $result->fetch_assoc()) {
            if (createNotification($conn, $row['student_id'], $type, $title, $message, $reference_id, $reference_type)) {
                $count++;
            }
        }
        $stmt->close();
        return $count;
    }
    return 0;
}

/**
 * Notify about new announcement
 */
function notifyNewAnnouncement($conn, $course_id, $announcement_id, $course_name, $announcement_title) {
    $title = "New Announcement in $course_name";
    $message = "New announcement posted: $announcement_title";
    return notifyEnrolledStudents($conn, $course_id, 'announcement', $title, $message, $announcement_id, 'announcement');
}

/**
 * Notify about new assignment
 */
function notifyNewAssignment($conn, $course_id, $assignment_id, $course_name, $assignment_title, $due_date) {
    $title = "New Assignment in $course_name";
    $message = "New assignment: $assignment_title. Due: " . date('M d, Y', strtotime($due_date));
    return notifyEnrolledStudents($conn, $course_id, 'assignment', $title, $message, $assignment_id, 'assignment');
}

/**
 * Notify about assignment deadline (1 day before)
 */
function notifyAssignmentDeadline($conn, $assignment_id, $course_name, $assignment_title, $due_date) {
    // Get course_id
    $stmt = $conn->prepare("SELECT course_id FROM assignments WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $assignment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $course_id = $row['course_id'];
            $title = "Assignment Deadline Reminder";
            $message = "Assignment '$assignment_title' in $course_name is due tomorrow (" . date('M d, Y', strtotime($due_date)) . ")";
            
            // Only notify students who haven't submitted
            $stmt2 = $conn->prepare("SELECT e.student_id FROM course_enrollments e 
                LEFT JOIN assignment_submissions s ON e.student_id = s.student_id AND s.assignment_id = ?
                WHERE e.course_id = ? AND e.status = 'Active' AND s.id IS NULL");
            if ($stmt2) {
                $stmt2->bind_param("ii", $assignment_id, $course_id);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                
                $count = 0;
                while ($student = $result2->fetch_assoc()) {
                    if (createNotification($conn, $student['student_id'], 'assignment', $title, $message, $assignment_id, 'assignment')) {
                        $count++;
                    }
                }
                $stmt2->close();
                return $count;
            }
        }
        $stmt->close();
    }
    return 0;
}

/**
 * Notify about new quiz
 */
function notifyNewQuiz($conn, $course_id, $quiz_id, $course_name, $quiz_title, $start_time) {
    $title = "New Quiz Available in $course_name";
    $message = "New quiz: $quiz_title. Available from: " . date('M d, Y H:i', strtotime($start_time));
    return notifyEnrolledStudents($conn, $course_id, 'quiz', $title, $message, $quiz_id, 'quiz');
}

/**
 * Notify about quiz starting soon (1 hour before)
 */
function notifyQuizStarting($conn, $quiz_id, $course_name, $quiz_title, $start_time) {
    $stmt = $conn->prepare("SELECT course_id FROM quizzes WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $course_id = $row['course_id'];
            $title = "Quiz Starting Soon";
            $message = "Quiz '$quiz_title' in $course_name starts at " . date('H:i', strtotime($start_time));
            return notifyEnrolledStudents($conn, $course_id, 'quiz', $title, $message, $quiz_id, 'quiz');
        }
        $stmt->close();
    }
    return 0;
}

/**
 * Notify about grade received
 */
function notifyGradeReceived($conn, $student_id, $type, $course_name, $item_title, $marks, $total) {
    $title = "Grade Received for $item_title";
    $message = "You received $marks/$total marks for $item_title in $course_name";
    return createNotification($conn, $student_id, 'grade', $title, $message, null, $type);
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $stmt->close();
        return $count;
    }
    return 0;
}

/**
 * Mark notification as read
 */
function markNotificationRead($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $notification_id, $user_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    return false;
}

/**
 * Mark all notifications as read
 */
function markAllNotificationsRead($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    return false;
}
?>
