<?php
// api_send_request.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; // Ensures only logged-in students can use this

header('Content-Type: application/json');

// --- Input Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['recipient_mobile']) || empty(trim($_POST['recipient_mobile']))) {
    echo json_encode(['status' => 'error', 'message' => 'Mobile number is required.']);
    exit;
}

$recipient_mobile = trim($_POST['recipient_mobile']);
if (!preg_match('/^[0-9]{10}$/', $recipient_mobile)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid mobile number format. Please enter 10 digits.']);
    exit;
}

// --- Logic ---
$requester_id = $_SESSION['user_id'];
$requester_class_id = $_SESSION['class'];

// MONU: FIX - Fetch the requester's mobile number directly from the database
// This is more reliable than assuming it exists in the session.
$stmt_requester = $conn->prepare("SELECT mobile_number FROM users WHERE user_id = ?");
$stmt_requester->bind_param("i", $requester_id);
$stmt_requester->execute();
$requester_data = $stmt_requester->get_result()->fetch_assoc();
$requester_mobile = $requester_data['mobile_number'];
$stmt_requester->close();

// Check if the user is trying to add themselves
if ($recipient_mobile == $requester_mobile) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot add yourself as a classmate.']);
    exit;
}

// Find the recipient user
$stmt = $conn->prepare("SELECT user_id, class FROM users WHERE mobile_number = ? AND role = 'student'");
$stmt->bind_param("s", $recipient_mobile);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'No student found with this mobile number. You can ask them to register first.']);
    exit;
}

$recipient = $result->fetch_assoc();
$recipient_id = $recipient['user_id'];
$recipient_class_id = $recipient['class'];

// Verify they are in the same class
if ($requester_class_id != $recipient_class_id) {
    echo json_encode(['status' => 'error', 'message' => 'You can only add students from your own class.']);
    exit;
}

// Check if they are already classmates (in either order)
$stmt = $conn->prepare("SELECT id FROM classmates WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
$stmt->bind_param("iiii", $requester_id, $recipient_id, $recipient_id, $requester_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'You are already classmates.']);
    exit;
}

// Check for an existing pending request
$stmt = $conn->prepare("SELECT request_id FROM classmate_requests WHERE ((requester_user_id = ? AND recipient_user_id = ?) OR (requester_user_id = ? AND recipient_user_id = ?)) AND status = 'pending'");
$stmt->bind_param("iiii", $requester_id, $recipient_id, $recipient_id, $requester_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'A request is already pending between you and this student.']);
    exit;
}

// All checks passed, create the request
$stmt = $conn->prepare("INSERT INTO classmate_requests (requester_user_id, recipient_user_id, recipient_mobile, status) VALUES (?, ?, ?, 'pending')");
$stmt->bind_param("iis", $requester_id, $recipient_id, $recipient_mobile);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Classmate request sent successfully!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error. Could not send request.']);
}

$stmt->close();
$conn->close();
?>