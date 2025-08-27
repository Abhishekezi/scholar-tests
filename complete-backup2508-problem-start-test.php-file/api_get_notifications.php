<?php
// api_get_notifications.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; // Ensure the user is logged in

header('Content-Type: application/json');

$student_id = $_SESSION['user_id'];

// First, get the count of unread notifications
$sql_count = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $student_id);
$stmt_count->execute();
$unread_count = $stmt_count->get_result()->fetch_assoc()['unread_count'];
$stmt_count->close();

// Then, get the 10 most recent notifications
$sql_notifications = "SELECT notification_id, message, link_url, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
$stmt_notifications = $conn->prepare($sql_notifications);
$stmt_notifications->bind_param("i", $student_id);
$stmt_notifications->execute();
$notifications = $stmt_notifications->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_notifications->close();

// When the user opens the dropdown, we mark the notifications as read
if (isset($_GET['mark_as_read']) && $_GET['mark_as_read'] == 'true') {
    $sql_update = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("i", $student_id);
    $stmt_update->execute();
    $stmt_update->close();
}

$conn->close();

echo json_encode([
    'unread_count' => $unread_count,
    'notifications' => $notifications
]);
?>