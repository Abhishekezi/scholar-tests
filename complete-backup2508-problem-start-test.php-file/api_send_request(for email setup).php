<?php
// api_send_request.php (Updated for Email Invitations)
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include 'includes/mail_helper.php'; // Include our new mailer utility

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['recipient_email']) || !filter_var($_POST['recipient_email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'A valid email address is required.']);
    exit;
}

$recipient_email = trim($_POST['recipient_email']);
$requester_id = $_SESSION['user_id'];
$requester_name = $_SESSION['name'];
$requester_class_id = $_SESSION['class'];
$requester_email = $_SESSION['email'];

if ($recipient_email == $requester_email) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot add yourself as a classmate.']);
    exit;
}

// Check if the recipient is an existing user
$stmt_find = $conn->prepare("SELECT user_id, class FROM users WHERE email = ? AND role = 'student'");
$stmt_find->bind_param("s", $recipient_email);
$stmt_find->execute();
$result_find = $stmt_find->get_result();

if ($result_find->num_rows > 0) {
    // --- SCENARIO 1: USER IS ALREADY REGISTERED ---
    $recipient = $result_find->fetch_assoc();
    $recipient_id = $recipient['user_id'];
    $recipient_class_id = $recipient['class'];

    if ($requester_class_id != $recipient_class_id) {
        echo json_encode(['status' => 'error', 'message' => 'You can only add students from your own class.']);
        exit;
    }

    // Check if already classmates
    $stmt_check1 = $conn->prepare("SELECT id FROM classmates WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
    $stmt_check1->bind_param("iiii", $requester_id, $recipient_id, $recipient_id, $requester_id);
    $stmt_check1->execute();
    if ($stmt_check1->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'You are already classmates with this user.']);
        exit;
    }
    $stmt_check1->close();

    // Check for existing pending request
    $stmt_check2 = $conn->prepare("SELECT request_id FROM classmate_requests WHERE ((requester_user_id = ? AND recipient_user_id = ?) OR (requester_user_id = ? AND recipient_user_id = ?)) AND status = 'pending'");
    $stmt_check2->bind_param("iiii", $requester_id, $recipient_id, $recipient_id, $requester_id);
    $stmt_check2->execute();
    if ($stmt_check2->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A request is already pending between you and this student.']);
        exit;
    }
    $stmt_check2->close();

    // Create the request for the existing user
    $stmt_insert = $conn->prepare("INSERT INTO classmate_requests (requester_user_id, recipient_user_id, recipient_email, status) VALUES (?, ?, ?, 'pending')");
    $stmt_insert->bind_param("iis", $requester_id, $recipient_id, $recipient_email);
    
    if ($stmt_insert->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Classmate request sent successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error. Could not send request.']);
    }
    $stmt_insert->close();

} else {
    // --- SCENARIO 2: USER IS NOT REGISTERED ---
    
    // Check if an invitation was already sent to this email
    $stmt_check_inv = $conn->prepare("SELECT request_id FROM classmate_requests WHERE requester_user_id = ? AND recipient_email = ? AND status = 'pending' AND recipient_user_id IS NULL");
    $stmt_check_inv->bind_param("is", $requester_id, $recipient_email);
    $stmt_check_inv->execute();
    if ($stmt_check_inv->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'You have already sent an invitation to this email address.']);
        exit;
    }
    $stmt_check_inv->close();

    // Send email invitation and create a placeholder request
    if (sendInvitationEmail($recipient_email, $requester_name)) {
        $stmt_invite = $conn->prepare("INSERT INTO classmate_requests (requester_user_id, recipient_email, status) VALUES (?, ?, 'pending')");
        $stmt_invite->bind_param("is", $requester_id, $recipient_email);
        $stmt_invite->execute();
        $stmt_invite->close();

        echo json_encode(['status' => 'success', 'message' => 'Invitation sent successfully to ' . htmlspecialchars($recipient_email) . '!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Could not send the invitation email. Please check the server configuration.']);
    }
}

$stmt_find->close();
$conn->close();
?>