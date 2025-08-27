<?php
// api_start_test_session.php
session_start();
include 'includes/db.php';

// Set the content type to JSON for the response
header('Content-Type: application/json');

// --- Basic Security and Input Validation ---

// Check if the user is logged in as a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Authentication failed. Please log in again.']);
    exit();
}

// Check if test_id was sent
if (!isset($_POST['test_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Test ID not provided.']);
    exit();
}

$student_id = $_SESSION['user_id'];
$test_id = (int)$_POST['test_id'];

// --- Create the Test Attempt in the Database ---

// Prepare the INSERT statement to create a new test attempt
$stmt = $conn->prepare("INSERT INTO attempted_tests (student_id, test_id, start_time, is_completed) VALUES (?, ?, NOW(), 0)");
if ($stmt === false) {
    // This catches errors in the SQL syntax itself
    echo json_encode(['status' => 'error', 'message' => 'Database prepare failed: ' . $conn->error]);
    exit();
}

$stmt->bind_param("ii", $student_id, $test_id);

if ($stmt->execute()) {
    // If the insert is successful, get the ID of the new row
    $new_attempt_id = $conn->insert_id;

    // Send a success response back to the JavaScript
    echo json_encode([
        'status' => 'success',
        'message' => 'Test session started successfully.',
        'attempt_id' => $new_attempt_id
    ]);
} else {
    // If the insert fails for any reason
    echo json_encode(['status' => 'error', 'message' => 'Failed to create a new test session in the database.']);
}

$stmt->close();
$conn->close();

?>