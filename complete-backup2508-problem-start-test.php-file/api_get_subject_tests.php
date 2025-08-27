<?php
// api_get_subject_tests.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$subject_id = $_GET['subject_id'] ?? null;
if (!$subject_id) {
    echo json_encode(['status' => 'error', 'message' => 'Subject ID not provided.']);
    exit;
}

$class_id = $_SESSION['class'];

// Fetch all active tests for the given subject and student's class
$stmt = $conn->prepare(
    "SELECT test_id, test_name 
     FROM tests 
     WHERE subject_id = ? AND class_id = ? AND is_active = 1 
     ORDER BY test_name ASC"
);
$stmt->bind_param("ii", $subject_id, $class_id);
$stmt->execute();
$result = $stmt->get_result();
$tests = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

echo json_encode(['status' => 'success', 'tests' => $tests]);
?>