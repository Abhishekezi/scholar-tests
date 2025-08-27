<?php
// student/submit-practice-answers.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

$student_id = $_POST['student_id'] ?? null;
$chapter_id = $_POST['chapter_id'] ?? null;
$total_questions = $_POST['total_questions'] ?? 0;
$correct_answers = $_POST['correct_answers'] ?? 0;

// Basic validation
if (!$student_id || !$chapter_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data.']);
    exit();
}

// Verify that the logged-in user is the one submitting
if ($student_id != $_SESSION['user_id']) {
     echo json_encode(['status' => 'error', 'message' => 'User ID mismatch.']);
    exit();
}

// Prepare and execute the insert statement
$stmt = mysqli_prepare($conn, "INSERT INTO student_practice_attempts (student_id, chapter_id, total_questions, correct_answers, start_time, end_time) VALUES (?, ?, ?, ?, NOW(), NOW())");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "iiii", $student_id, $chapter_id, $total_questions, $correct_answers);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['status' => 'success', 'message' => 'Practice attempt saved successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save practice attempt.']);
    }
    mysqli_stmt_close($stmt);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare the database statement.']);
}

mysqli_close($conn);
?>
