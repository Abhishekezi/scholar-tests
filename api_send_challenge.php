<?php
// api_send_challenge.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['test_id'], $_POST['attempt_id'], $_POST['classmate_ids']) || !is_array($_POST['classmate_ids'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data.']);
    exit;
}

$challenger_id = $_SESSION['user_id'];
$challenger_name = $_SESSION['name'];
$test_id = (int)$_POST['test_id'];
$attempt_id = (int)$_POST['attempt_id'];
$classmate_ids = $_POST['classmate_ids'];

// 1. Get the challenger's score and test name for the notification message
$sql_attempt = "SELECT t.test_name, at.score 
                FROM attempted_tests at
                JOIN tests t ON at.test_id = t.test_id
                WHERE at.attempt_id = ? AND at.student_id = ?";
$stmt_attempt = $conn->prepare($sql_attempt);
$stmt_attempt->bind_param("ii", $attempt_id, $challenger_id);
$stmt_attempt->execute();
$result_attempt = $stmt_attempt->get_result();

if ($result_attempt->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Could not verify your test score.']);
    exit;
}
$attempt_data = $result_attempt->fetch_assoc();
$test_name = $attempt_data['test_name'];
$score = $attempt_data['score'];
$stmt_attempt->close();

// 2. Prepare the notification
$message = htmlspecialchars($challenger_name) . " scored {$score} on '{$test_name}' and challenged you!";
$link = "start-test.php?test_id={$test_id}";

// 3. Insert a notification for each challenged classmate
$sql_notify = "INSERT INTO notifications (user_id, message, link_url) VALUES (?, ?, ?)";
$stmt_notify = $conn->prepare($sql_notify);

$challenges_sent = 0;
foreach ($classmate_ids as $classmate_id) {
    $recipient_id = (int)$classmate_id;
    // (Optional but good practice) Verify they are actually classmates before sending
    $stmt_notify->bind_param("iss", $recipient_id, $message, $link);
    if ($stmt_notify->execute()) {
        $challenges_sent++;
    }
}
$stmt_notify->close();
$conn->close();

if ($challenges_sent > 0) {
    echo json_encode(['status' => 'success', 'message' => "Successfully sent challenges to {$challenges_sent} classmate(s)!"]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Could not send any challenges.']);
}
?>