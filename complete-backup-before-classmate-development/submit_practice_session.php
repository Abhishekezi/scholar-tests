<?php
// student/submit_practice_session.php
session_start();
include 'includes/db.php';
header('Content-Type: application/json');

// Basic validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request or not logged in.']);
    exit();
}

$student_id = $_POST['student_id'] ?? null;
$chapter_id = $_POST['chapter_id'] ?? null;
$answers = $_POST['answers'] ?? [];

if ($student_id != $_SESSION['user_id'] || empty($chapter_id) || empty($answers)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data.']);
    exit();
}

// 1. Log the overall attempt in the old table for historical record
$total_in_set = $_POST['total_questions_in_set'] ?? 0;
$correct_in_set = $_POST['correct_answers_in_set'] ?? 0;

$stmt_log = $conn->prepare("INSERT INTO student_practice_attempts (student_id, chapter_id, total_questions, correct_answers, end_time) VALUES (?, ?, ?, ?, NOW())");
$stmt_log->bind_param("iiii", $student_id, $chapter_id, $total_in_set, $correct_in_set);
$stmt_log->execute();
$stmt_log->close();


// 2. Update the mastery progress for each question
// This is the core logic for the new progress tracking
$sql_update_progress = "INSERT INTO student_question_progress (student_id, question_id, is_correct) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        is_correct = IF(VALUES(is_correct) = 1, 1, student_question_progress.is_correct)";

$stmt_progress = $conn->prepare($sql_update_progress);

foreach ($answers as $answer) {
    $q_id = $answer['question_id'];
    $is_correct = $answer['is_correct'];
    $stmt_progress->bind_param("iii", $student_id, $q_id, $is_correct);
    $stmt_progress->execute();
}
$stmt_progress->close();

echo json_encode(['status' => 'success', 'message' => 'Progress saved.']);

?>