<?php
/**
 * Notification Cron Job
 * Run this file daily to send deadline reminders
 * Setup: Add to Windows Task Scheduler or use cron on Linux
 * Command: php notification_cron.php
 */

require_once 'DBConnect.php';
require_once 'includes/notification_helper.php';

echo "Starting notification cron job...\n";

// 1. Send assignment deadline reminders (1 day before due date)
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$day_after = date('Y-m-d', strtotime('+2 days'));

$stmt = $conn->prepare("SELECT a.id, a.title, a.due_date, a.course_id, c.course_name, c.course_code 
    FROM assignments a 
    JOIN courses c ON a.course_id = c.id 
    WHERE DATE(a.due_date) = ? AND a.status = 'Published'");
if ($stmt) {
    $stmt->bind_param("s", $tomorrow);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $assignment_count = 0;
    while ($row = $result->fetch_assoc()) {
        $course_name = $row['course_code'] . ' - ' . $row['course_name'];
        $notified = notifyAssignmentDeadline($conn, $row['id'], $course_name, $row['title'], $row['due_date']);
        $assignment_count += $notified;
        echo "Sent {$notified} deadline reminders for assignment: {$row['title']}\n";
    }
    $stmt->close();
    echo "Total assignment deadline notifications sent: {$assignment_count}\n";
}

// 2. Send quiz start reminders (1 hour before start time)
$one_hour_from_now = date('Y-m-d H:i:s', strtotime('+1 hour'));
$two_hours_from_now = date('Y-m-d H:i:s', strtotime('+2 hours'));

$stmt = $conn->prepare("SELECT q.id, q.title, q.start_time, q.course_id, c.course_name, c.course_code 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    WHERE q.start_time BETWEEN ? AND ? AND q.status = 'Published'");
if ($stmt) {
    $stmt->bind_param("ss", $one_hour_from_now, $two_hours_from_now);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $quiz_count = 0;
    while ($row = $result->fetch_assoc()) {
        $course_name = $row['course_code'] . ' - ' . $row['course_name'];
        $notified = notifyQuizStarting($conn, $row['id'], $course_name, $row['title'], $row['start_time']);
        $quiz_count += $notified;
        echo "Sent {$notified} quiz start reminders for: {$row['title']}\n";
    }
    $stmt->close();
    echo "Total quiz start notifications sent: {$quiz_count}\n";
}

// 3. Clean up old read notifications (older than 30 days)
$thirty_days_ago = date('Y-m-d', strtotime('-30 days'));
$stmt = $conn->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < ?");
if ($stmt) {
    $stmt->bind_param("s", $thirty_days_ago);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
    echo "Cleaned up {$deleted} old read notifications\n";
}

$conn->close();
echo "Cron job completed successfully!\n";
?>
