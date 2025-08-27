<?php
// submit-open-test1.php
session_start();
include 'admin/includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit();
}

// 1. Collect all data
$test_id = $_POST['test_id'] ?? 0;
$creator_id = $_POST['creator_id'] ?? 0;
$registered_user_id = !empty($_POST['registered_user_id']) ? $_POST['registered_user_id'] : null;
$student_name = trim($_POST['student_name'] ?? '');
$student_email = trim($_POST['student_email'] ?? '');
$student_mobile = trim($_POST['mobile_number'] ?? '');
$student_city = trim($_POST['student_city'] ?? '');
$student_board = trim($_POST['student_board'] ?? '');
$student_class = trim($_POST['student_class'] ?? '');
$answers = $_POST['answers'] ?? [];

// 2. Validate
if (empty($test_id) || empty($creator_id) || empty($student_mobile)) {
    echo json_encode(['status' => 'error', 'message' => 'Incomplete data submitted.']);
    exit();
}

// 3. Get correct answers from DB
$question_ids = array_keys($answers);
if (empty($question_ids)) {
     echo json_encode(['status' => 'error', 'message' => 'No answers were submitted.']);
    exit();
}
$placeholders = implode(',', array_fill(0, count($question_ids), '?'));
$sql_correct = "SELECT ot_question_id, ot_option_id FROM open_test_options WHERE ot_question_id IN ($placeholders) AND is_correct = 1";
$stmt_correct = $conn->prepare($sql_correct);
$stmt_correct->bind_param(str_repeat('i', count($question_ids)), ...$question_ids);
$stmt_correct->execute();
$result_correct = $stmt_correct->get_result();
$correct_answers = [];
while ($row = $result_correct->fetch_assoc()) {
    $correct_answers[$row['ot_question_id']] = $row['ot_option_id'];
}
$stmt_correct->close();

// 4. Calculate score
$score = 0;
foreach ($answers as $q_id => $selected_opt_id) {
    if (isset($correct_answers[$q_id]) && $correct_answers[$q_id] == $selected_opt_id) {
        $score++;
    }
}
$total_questions = count($question_ids);
$percentage = ($total_questions > 0) ? ($score / $total_questions) * 100 : 0;

// 5. Determine remark
$remark = '';
if ($percentage >= 80) $remark = 'Excellent';
elseif ($percentage >= 60) $remark = 'Good Performance';
elseif ($percentage >= 45) $remark = 'Average';
else $remark = 'Poor';

// 6. Save the attempt
$sql_save = "INSERT INTO open_test_attempts (open_test_id, test_creator_id, student_name, student_email, student_mobile, student_city, student_board, student_class, registered_user_id, score, total_questions, percentage, remark) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt_save = $conn->prepare($sql_save);
$stmt_save->bind_param("iissssssiiids", $test_id, $creator_id, $student_name, $student_email, $student_mobile, $student_city, $student_board, $student_class, $registered_user_id, $score, $total_questions, $percentage, $remark);

if ($stmt_save->execute()) {
    echo json_encode(['status' => 'success', 'remark' => $remark, 'score' => $score, 'total_questions' => $total_questions]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Could not save your test results. Error: ' . $stmt_save->error]);
}
$stmt_save->close();
?>