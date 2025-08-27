<?php
// student/get_detailed_answers.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$attempt_id = $_GET['attempt_id'] ?? null;
$student_id = $_SESSION['user_id'] ?? null;

if (!$attempt_id || !$student_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing attempt or student ID.']);
    exit();
}

// Verify the student owns this attempt by checking your 'attempted_tests' table
$stmt_verify = mysqli_prepare($conn, "SELECT attempt_id FROM attempted_tests WHERE attempt_id = ? AND student_id = ?");
mysqli_stmt_bind_param($stmt_verify, "ii", $attempt_id, $student_id);
mysqli_stmt_execute($stmt_verify);
$result_verify = mysqli_stmt_get_result($stmt_verify);
if (mysqli_num_rows($result_verify) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access to this attempt.']);
    exit();
}
mysqli_stmt_close($stmt_verify);

// Fetch details from your 'attempted_answers' table and join with questions/options
$sql = "SELECT 
            q.question_text,
            da.answer_text AS detailed_answer_text,
            aa.is_correct,
            (SELECT option_text FROM options WHERE option_id = aa.selected_option_id) as user_answer,
            (SELECT option_text FROM options WHERE question_id = q.question_id AND is_correct = 1) as correct_answer
        FROM attempted_answers aa
        JOIN questions q ON aa.question_id = q.question_id
        LEFT JOIN detailed_answers da ON q.question_id = da.question_id
        WHERE aa.attempt_id = ?
        ORDER BY q.question_id";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $attempt_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$details = [];
while ($row = mysqli_fetch_assoc($result)) {
    $details[] = $row;
}
mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode(['status' => 'success', 'data' => $details]);
?>
