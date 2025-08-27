<?php
// student/submit-test-ajax.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

$test_id = $_POST['test_id'] ?? null;
$student_id = $_SESSION['user_id'] ?? null;
$user_answers = $_POST['answers'] ?? [];

if (!$test_id || !$student_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing test or student ID.']);
    exit();
}

// 1. Get all questions for the test from the 'test_questions' table
$stmt_all_q = mysqli_prepare($conn, "SELECT question_id FROM test_questions WHERE test_id = ?");
mysqli_stmt_bind_param($stmt_all_q, "i", $test_id);
mysqli_stmt_execute($stmt_all_q);
$result_all_q = mysqli_stmt_get_result($stmt_all_q);
$all_question_ids = [];
while ($row = mysqli_fetch_assoc($result_all_q)) {
    $all_question_ids[] = $row['question_id'];
}
mysqli_stmt_close($stmt_all_q);
$total_questions = count($all_question_ids);

// 2. Get the correct answers for all questions in the test
$sql_correct = "SELECT q.question_id, o.option_id FROM questions q JOIN options o ON q.question_id = o.question_id WHERE q.question_id IN (" . implode(',', array_fill(0, count($all_question_ids), '?')) . ") AND o.is_correct = 1";
$stmt_correct = mysqli_prepare($conn, $sql_correct);
$types = str_repeat('i', count($all_question_ids));
mysqli_stmt_bind_param($stmt_correct, $types, ...$all_question_ids);
mysqli_stmt_execute($stmt_correct);
$result_correct = mysqli_stmt_get_result($stmt_correct);
$correct_answers_map = [];
while ($row = mysqli_fetch_assoc($result_correct)) {
    $correct_answers_map[$row['question_id']] = $row['option_id'];
}
mysqli_stmt_close($stmt_correct);


// 3. Calculate score
$correct_count = 0;
$incorrect_count = 0;

foreach ($all_question_ids as $qid) {
    // Check if the user provided an answer for this question
    if (isset($user_answers[$qid]) && !empty($user_answers[$qid])) {
        // Check if the provided answer is correct
        if (isset($correct_answers_map[$qid]) && $user_answers[$qid] == $correct_answers_map[$qid]) {
            $correct_count++;
        } else {
            $incorrect_count++;
        }
    }
}
$unanswered_count = $total_questions - ($correct_count + $incorrect_count);
$score = $correct_count; // 1 point per correct answer

// 4. Save the attempt to the database using your table 'attempted_tests'
mysqli_begin_transaction($conn);
try {
    $stmt_attempt = mysqli_prepare($conn, "INSERT INTO attempted_tests (test_id, student_id, score, total_questions, correct_answers, incorrect_answers, unanswered, is_completed, end_time) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())");
    mysqli_stmt_bind_param($stmt_attempt, "iiiiiii", $test_id, $student_id, $score, $total_questions, $correct_count, $incorrect_count, $unanswered_count);
    mysqli_stmt_execute($stmt_attempt);
    $attempt_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt_attempt);

    // 5. Save each individual answer to your table 'attempted_answers'
    $stmt_answer = mysqli_prepare($conn, "INSERT INTO attempted_answers (attempt_id, question_id, selected_option_id, is_correct) VALUES (?, ?, ?, ?)");
    foreach ($all_question_ids as $qid) {
        $selected_option_id = $user_answers[$qid] ?? null;
        $is_correct = 0;
        if ($selected_option_id && isset($correct_answers_map[$qid]) && $selected_option_id == $correct_answers_map[$qid]) {
            $is_correct = 1;
        }
        mysqli_stmt_bind_param($stmt_answer, "iiii", $attempt_id, $qid, $selected_option_id, $is_correct);
        mysqli_stmt_execute($stmt_answer);
    }
    mysqli_stmt_close($stmt_answer);

    mysqli_commit($conn);

    // 6. Send the results back to the frontend
    echo json_encode([
        'status' => 'success',
        'attempt_id' => $attempt_id,
        'score' => $score,
        'total_questions' => $total_questions,
        'correct_answers' => $correct_count,
        'incorrect_answers' => $incorrect_count,
        'unanswered' => $unanswered_count
    ]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save test results: ' . $e->getMessage()]);
}

mysqli_close($conn);
?>
