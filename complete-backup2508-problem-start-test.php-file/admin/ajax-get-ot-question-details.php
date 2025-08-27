<?php
// admin/ajax-get-ot-question-details.php
include 'includes/db.php';
include 'includes/auth.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$question_id = $_GET['question_id'] ?? null;
if (!$question_id) {
    echo json_encode(['status' => 'error', 'message' => 'No question ID provided.']);
    exit();
}

// Fetch question details
$stmt_q = $conn->prepare("SELECT * FROM open_test_questions WHERE ot_question_id = ?");
$stmt_q->bind_param("i", $question_id);
$stmt_q->execute();
$question = $stmt_q->get_result()->fetch_assoc();
$stmt_q->close();

if (!$question) {
    echo json_encode(['status' => 'error', 'message' => 'Question not found.']);
    exit();
}

// Fetch options for the question
$stmt_o = $conn->prepare("SELECT * FROM open_test_options WHERE ot_question_id = ? ORDER BY ot_option_id ASC");
$stmt_o->bind_param("i", $question_id);
$stmt_o->execute();
$options = $stmt_o->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_o->close();

$question['options'] = $options;

echo json_encode(['status' => 'success', 'data' => $question]);
?>