<?php
// admin/ajax-add-ot-question.php
// NOW HANDLES BOTH ADD AND EDIT

include 'includes/db.php';
include 'includes/auth.php';

header('Content-Type: application/json');

// --- Security and Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}
if (!isAdmin()) {
    echo json_encode(['status' => 'error', 'message' => 'You do not have permission to perform this action.']);
    exit();
}

$ot_question_id = $_POST['ot_question_id'] ?? null;
$is_edit_mode = !empty($ot_question_id);

$open_test_id = $_POST['open_test_id'] ?? null;
$question_text = trim($_POST['question_text'] ?? '');
$question_type = $_POST['question_type'] ?? '';

if (empty($open_test_id) || empty($question_text) || empty($question_type)) {
    echo json_encode(['status' => 'error', 'message' => 'Test ID, Question Text, and Type are required.']);
    exit();
}

// --- Database Transaction ---
mysqli_begin_transaction($conn);

try {
    if ($is_edit_mode) {
        // --- UPDATE LOGIC ---
        // 1. Update the main question
        $stmt_q = $conn->prepare("UPDATE open_test_questions SET question_text = ?, question_type = ? WHERE ot_question_id = ?");
        $stmt_q->bind_param("ssi", $question_text, $question_type, $ot_question_id);
        $stmt_q->execute();
        $stmt_q->close();

        // 2. Delete old options before inserting new ones
        $stmt_del_o = $conn->prepare("DELETE FROM open_test_options WHERE ot_question_id = ?");
        $stmt_del_o->bind_param("i", $ot_question_id);
        $stmt_del_o->execute();
        $stmt_del_o->close();
    } else {
        // --- INSERT LOGIC ---
        // 1. Insert the new question
        $stmt_q = $conn->prepare("INSERT INTO open_test_questions (open_test_id, question_text, question_type) VALUES (?, ?, ?)");
        $stmt_q->bind_param("iss", $open_test_id, $question_text, $question_type);
        $stmt_q->execute();
        $ot_question_id = $stmt_q->insert_id; // Get the new ID
        $stmt_q->close();
    }

    // 3. Insert options (this logic works for both add and edit)
    if ($question_type === 'multiple_choice' || $question_type === 'fill_in_the_blanks') {
        $options = $_POST['options'] ?? [];
        $correct_option_index = $_POST['correct_option'] ?? null;
        if ($correct_option_index === null) throw new Exception("Please select a correct option.");
        
        $stmt_o = $conn->prepare("INSERT INTO open_test_options (ot_question_id, option_text, is_correct) VALUES (?, ?, ?)");
        foreach ($options as $index => $option_text) {
            $trimmed_option = trim($option_text);
            if (!empty($trimmed_option)) {
                $is_correct = ((string)$index === (string)$correct_option_index) ? 1 : 0;
                $stmt_o->bind_param("isi", $ot_question_id, $trimmed_option, $is_correct);
                $stmt_o->execute();
            }
        }
        $stmt_o->close();
    } elseif ($question_type === 'true_false') {
        $correct_answer = $_POST['correct_option_tf'] ?? null;
        if ($correct_answer === null) throw new Exception("Please select 'True' or 'False'.");

        $stmt_o = $conn->prepare("INSERT INTO open_test_options (ot_question_id, option_text, is_correct) VALUES (?, ?, ?)");
        // Insert "True"
        $option_text_true = 'True';
        $is_correct_true = ($correct_answer === 'true') ? 1 : 0;
        $stmt_o->bind_param("isi", $ot_question_id, $option_text_true, $is_correct_true);
        $stmt_o->execute();
        // Insert "False"
        $option_text_false = 'False';
        $is_correct_false = ($correct_answer === 'false') ? 1 : 0;
        $stmt_o->bind_param("isi", $ot_question_id, $option_text_false, $is_correct_false);
        $stmt_o->execute();
        $stmt_o->close();
    }

    mysqli_commit($conn);
    $success_message = $is_edit_mode ? 'Question updated successfully!' : 'Question added successfully!';
    echo json_encode(['status' => 'success', 'message' => $success_message]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['status' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()]);
}

exit();