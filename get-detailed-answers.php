<?php
// get-detailed-answers.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$attempt_id = $_GET['attempt_id'] ?? null;
$student_id = $_SESSION['user_id'];

if (!$attempt_id) {
    echo json_encode(['status' => 'error', 'message' => 'Attempt ID not provided.']);
    exit;
}

// Verify this attempt belongs to the logged-in student
$stmt_verify = $conn->prepare("SELECT test_id FROM attempted_tests WHERE attempt_id = ? AND student_id = ?");
$stmt_verify->bind_param("ii", $attempt_id, $student_id);
$stmt_verify->execute();
if ($stmt_verify->get_result()->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'You are not authorized to view these results.']);
    exit;
}
$stmt_verify->close();

$sql = "SELECT 
            q.question_id,
            q.question_text,
            aa.selected_option_id,
            aa.is_correct,
            da.answer_text as detailed_answer
        FROM attempted_answers aa
        JOIN questions q ON aa.question_id = q.question_id
        LEFT JOIN detailed_answers da ON q.question_id = da.question_id
        WHERE aa.attempt_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $attempt_id);
$stmt->execute();
$result = $stmt->get_result();
$answers = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get all options for the questions in this attempt
if (!empty($answers)) {
    $question_ids = array_column($answers, 'question_id');
    $placeholders = implode(',', array_fill(0, count($question_ids), '?'));
    $types = str_repeat('i', count($question_ids));

    $sql_options = "SELECT option_id, question_id, option_text, is_correct FROM options WHERE question_id IN ($placeholders)";
    $stmt_options = $conn->prepare($sql_options);
    $stmt_options->bind_param($types, ...$question_ids);
    $stmt_options->execute();
    $options_result = $stmt_options->get_result();
    
    $options_by_question = [];
    while ($row = $options_result->fetch_assoc()) {
        $options_by_question[$row['question_id']][] = $row;
    }
    $stmt_options->close();

    // Attach options to each answer
    foreach ($answers as &$answer) {
        $answer['options'] = $options_by_question[$answer['question_id']] ?? [];
    }
}

echo json_encode(['status' => 'success', 'answers' => $answers]);
$conn->close();
?>