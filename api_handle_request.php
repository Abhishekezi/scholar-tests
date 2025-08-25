<?php
// api_handle_request.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['request_id'], $_POST['action'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters.']);
    exit;
}

$request_id = (int)$_POST['request_id'];
$action = $_POST['action'];
$student_id = $_SESSION['user_id'];

// Fetch the request to verify the current user is the recipient
$stmt = $conn->prepare("SELECT requester_user_id, recipient_user_id FROM classmate_requests WHERE request_id = ? AND status = 'pending'");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'This request is no longer valid or does not exist.']);
    exit;
}

$request = $result->fetch_assoc();

if ($request['recipient_user_id'] != $student_id) {
    echo json_encode(['status' => 'error', 'message' => 'Authorization error. You cannot respond to this request.']);
    exit;
}

// In api_handle_request.php

if ($action === 'accept') {
    // Start a transaction
    $conn->begin_transaction();
    try {
        // 1. Update request status
        $stmt_update = $conn->prepare("UPDATE classmate_requests SET status = 'accepted' WHERE request_id = ?");
        $stmt_update->bind_param("i", $request_id);
        $stmt_update->execute();
        $stmt_update->close();

        // 2. Add to classmates table
        $user1 = min($request['requester_user_id'], $request['recipient_user_id']);
        $user2 = max($request['requester_user_id'], $request['recipient_user_id']);
        
        $stmt_insert = $conn->prepare("INSERT INTO classmates (user1_id, user2_id) VALUES (?, ?)");
        $stmt_insert->bind_param("ii", $user1, $user2);
        $stmt_insert->execute();
        $stmt_insert->close();

        // If both queries were successful, commit the transaction
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Request accepted! You are now classmates.']);

    } catch (mysqli_sql_exception $exception) {
        // If anything went wrong, roll back the transaction
        $conn->rollback();
        // You might want to log the actual exception for debugging
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
    }

} elseif ($action === 'decline') {
    // ... (no changes needed for decline logic)
   // Update request status
    $stmt_update = $conn->prepare("UPDATE classmate_requests SET status = 'declined' WHERE request_id = ?");
    $stmt_update->bind_param("i", $request_id);
    if ($stmt_update->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Request declined.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to decline request.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
}

$stmt->close();
$conn->close();
?>