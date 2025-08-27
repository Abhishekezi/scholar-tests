<?php
// student/submit_test_answers.php
// This file handles the AJAX request from the timed test to save results.

session_start();
header('Content-Type: application/json');

// Check if a student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

include 'includes/db.php';

if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

// Get and validate POST data
$student_id = $_SESSION['user_id'];
$test_id = $_POST['test_id'] ?? null;
$total_questions = $_POST['total_questions'] ?? null;

if (empty($test_id) || empty($total_questions)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid test data.']);
    exit();
}

$correct_answers_count = 0;
$user_answers = [];

// Fetch correct answers for the test questions
$sql_correct_answers = "SELECT q.question_id, o.option_id, o.is_correct, o.option_text AS correct_option_text, q.question_type
                        FROM test_questions tq
                        JOIN questions q ON tq.question_id = q.question_id
                        JOIN options o ON q.question_id = o.question_id
                        WHERE tq.test_id = ? AND o.is_correct = 1";
$stmt_correct = mysqli_prepare($conn, $sql_correct_answers);
mysqli_stmt_bind_param($stmt_correct, "i", $test_id);
mysqli_stmt_execute($stmt_correct);
$result_correct = mysqli_stmt_get_result($stmt_correct);

$correct_answers_map = [];
while ($row = mysqli_fetch_assoc($result_correct)) {
    $correct_answers_map[$row['question_id']] = [
        'correct_option_id' => $row['option_id'],
        'correct_option_text' => $row['correct_option_text'],
        'question_type' => $row['question_type']
    ];
}
mysqli_stmt_close($stmt_correct);

// Score the test and collect answers
foreach ($_POST as $key => $value) {
    if (strpos($key, 'q') === 0 && is_numeric(substr($key, 1))) {
        $question_id = substr($key, 1);
        $is_correct = false;
        $user_answer_text = '';

        $correct_data = $correct_answers_map[$question_id] ?? null;
        if ($correct_data) {
            if ($correct_data['question_type'] === 'multiple_choice' || $correct_data['question_type'] === 'fill_in_the_blanks') {
                if ($value == $correct_data['correct_option_id']) {
                    $is_correct = true;
                }
                // Fetch the text for the user's selected option
                $stmt_user_answer_text = mysqli_prepare($conn, "SELECT option_text FROM options WHERE option_id = ?");
                mysqli_stmt_bind_param($stmt_user_answer_text, "i", $value);
                mysqli_stmt_execute($stmt_user_answer_text);
                $user_answer_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user_answer_text));
                $user_answer_text = $user_answer_row['option_text'] ?? 'N/A';
                mysqli_stmt_close($stmt_user_answer_text);
                
            } elseif ($correct_data['question_type'] === 'true_false') {
                 if (strtolower($value) == strtolower($correct_data['correct_option_text'])) {
                    $is_correct = true;
                }
                $user_answer_text = ucwords($value);
            }
        }
        
        if ($is_correct) {
            $correct_answers_count++;
        }
        
        $user_answers[$question_id] = [
            'selected_option_id' => ($correct_data['question_type'] !== 'true_false' ? $value : null),
            'student_answer_text' => ($correct_data['question_type'] === 'true_false' ? $value : null),
            'is_correct' => $is_correct
        ];
    }
}

// Insert test attempt into attempted_tests table
$stmt_insert_attempt = mysqli_prepare($conn, "INSERT INTO attempted_tests (student_id, test_id, total_questions, correct_answers, end_time, is_completed) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, 1)");
mysqli_stmt_bind_param($stmt_insert_attempt, "iiii", $student_id, $test_id, $total_questions, $correct_answers_count);
mysqli_stmt_execute($stmt_insert_attempt);
$attempt_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt_insert_attempt);

// Insert individual answers into attempted_answers table
foreach ($user_answers as $question_id => $answer_data) {
    $stmt_insert_answer = mysqli_prepare($conn, "INSERT INTO attempted_answers (attempt_id, question_id, selected_option_id, student_answer_text, is_correct) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt_insert_answer, "iiisi", $attempt_id, $question_id, $answer_data['selected_option_id'], $answer_data['student_answer_text'], $answer_data['is_correct']);
    mysqli_stmt_execute($stmt_insert_answer);
    mysqli_stmt_close($stmt_insert_answer);
}

$percentage = ($total_questions > 0) ? round(($correct_answers_count / $total_questions) * 100) : 0;

echo json_encode([
    'status' => 'success',
    'total_questions' => $total_questions,
    'correct_answers' => $correct_answers_count,
    'percentage' => $percentage,
    'attempt_id' => $attempt_id // Return the attempt ID for getting detailed solutions
]);

mysqli_close($conn);
?>