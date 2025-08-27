<?php
// student/submit_practice_answers.php
// This file handles the AJAX request from the practice session to save results.

session_start();
header('Content-Type: application/json'); // Crucial: Tell the browser to expect JSON

// Check if a student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

// Corrected include path. Assumes this file is in 'student/' and 'admin/' is a sibling.
include 'includes/db.php';

// Ensure database connection is valid
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

// Process POST data from the AJAX call
$student_id = $_POST['student_id'] ?? null;
$chapter_id = $_POST['chapter_id'] ?? null;
$total_questions = $_POST['total_questions'] ?? null;
$correct_answers = $_POST['correct_answers'] ?? null;

// Basic validation
if (empty($student_id) || empty($chapter_id) || !is_numeric($total_questions) || !is_numeric($correct_answers)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or incomplete data received.']);
    exit();
}

// Perform database insertion to save the practice attempt
$stmt_insert_attempt = mysqli_prepare($conn, "INSERT INTO student_practice_attempts (student_id, chapter_id, total_questions, correct_answers, end_time) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");

if (!$stmt_insert_attempt) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare statement.']);
    exit();
}

mysqli_stmt_bind_param($stmt_insert_attempt, "iiii", $student_id, $chapter_id, $total_questions, $correct_answers);

if (mysqli_stmt_execute($stmt_insert_attempt)) {
    echo json_encode(['status' => 'success', 'message' => 'Practice attempt saved successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error saving practice session: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt_insert_attempt);
mysqli_close($conn);