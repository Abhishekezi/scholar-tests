<?php
// student/comp-exam-tests.php
// This is an AJAX backend file that fetches tests for a specific competitive exam.

session_start();
header('Content-Type: application/json');

// Security: Ensure a student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

include 'includes/db.php';

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

$exam_id = $_GET['exam_id'] ?? null;

if (empty($exam_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Exam ID not provided.']);
    exit();
}

$tests_data = [];

// Fetch all active tests associated with the given competitive exam ID
$sql = "SELECT test_id, test_name, duration_minutes, num_questions_to_display 
        FROM tests 
        WHERE exam_id = ? AND is_active = 1 
        ORDER BY test_name";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $exam_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $tests_data[] = $row;
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success', 'tests' => $tests_data]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare the database query.']);
}

mysqli_close($conn);
?>