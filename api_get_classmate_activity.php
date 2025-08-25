<?php
// api_get_classmate_activity.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$student_id = $_SESSION['user_id'];

$sql = "
    SELECT 
        u.name,
        sal.activity_type,
        sal.context_name,
        sal.activity_timestamp
    FROM classmates c
    JOIN users u ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = u.user_id
    JOIN student_activity_log sal ON u.user_id = sal.student_id
    WHERE ? IN (c.user1_id, c.user2_id)
    ORDER BY sal.activity_timestamp DESC
    LIMIT 10; -- Get the last 10 activities
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $student_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$activities = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$conn->close();

echo json_encode($activities);
?>