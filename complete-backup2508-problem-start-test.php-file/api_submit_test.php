<?php
// api_submit_test.php
session_start();
include 'includes/db.php';
include 'includes/functions.php'; // For the award_badge function

// --- Basic Security and Input Validation ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(403); // Forbidden
    echo "Authentication Error.";
    exit();
}

if (!isset($_POST['attempt_id']) || !isset($_POST['test_id']) || !isset($_POST['answers'])) {
    http_response_code(400); // Bad Request
    echo "Missing required data for submission.";
    exit();
}

$attempt_id = (int)$_POST['attempt_id'];
$test_id = (int)$_POST['test_id'];
$student_answers = $_POST['answers']; // This will be an array like [question_id => selected_option_id]
$student_id = $_SESSION['user_id'];

// IMPORTANT: Use the question IDs stored in the session to prevent manipulation
$question_ids_in_test = $_SESSION['current_test_question_ids'] ?? [];
if (empty($question_ids_in_test)) {
    http_response_code(400);
    echo "Test session expired or question list not found.";
    exit();
}


// --- Fetch Correct Answers from Database ---
$correct_answers_map = [];
$ids_placeholder = implode(',', array_fill(0, count($question_ids_in_test), '?'));
$types_string = str_repeat('i', count($question_ids_in_test));

// For Multiple Choice / Fill-in-the-blanks
$stmt_options = $conn->prepare("SELECT question_id, option_id FROM options WHERE question_id IN ($ids_placeholder) AND is_correct = 1");
$stmt_options->bind_param($types_string, ...$question_ids_in_test);
$stmt_options->execute();
$result_options = $stmt_options->get_result();
while ($row = $result_options->fetch_assoc()) {
    $correct_answers_map[$row['question_id']] = $row['option_id'];
}
$stmt_options->close();

// For True/False questions (where answer is stored in detailed_answers)
$stmt_tf = $conn->prepare("
    SELECT q.question_id, da.answer_text
    FROM questions q
    JOIN detailed_answers da ON q.question_id = da.question_id
    WHERE q.question_type = 'true_false' AND q.question_id IN ($ids_placeholder)
");
$stmt_tf->bind_param($types_string, ...$question_ids_in_test);
$stmt_tf->execute();
$result_tf = $stmt_tf->get_result();
while ($row = $result_tf->fetch_assoc()) {
    // We store the synthetic option ID we created in start-test.php
    $correct_answers_map[$row['question_id']] = $row['question_id'] . '_' . strtolower(trim($row['answer_text']));
}
$stmt_tf->close();


// --- Calculate Score and Prepare for DB Insert ---
$correct_answers_count = 0;
$incorrect_answers_count = 0;
$answered_question_ids = array_keys($student_answers);

$insert_values = [];
$stmt_insert_answers = $conn->prepare("INSERT INTO attempted_answers (attempt_id, question_id, selected_option_id, is_correct) VALUES (?, ?, ?, ?)");

foreach ($question_ids_in_test as $question_id) {
    $is_correct = 0;
    $selected_option_id = null;

    if (isset($student_answers[$question_id])) { // If the student answered this question
        $selected_option_id = $student_answers[$question_id];
        if (isset($correct_answers_map[$question_id]) && $correct_answers_map[$question_id] == $selected_option_id) {
            $correct_answers_count++;
            $is_correct = 1;
        } else {
            $incorrect_answers_count++;
        }
    }
    
    // Bind and execute insert for each answer
    // Using is_numeric check for option_id to handle synthetic true/false IDs gracefully
    $option_id_to_db = is_numeric($selected_option_id) ? $selected_option_id : null;
    $stmt_insert_answers->bind_param("iiii", $attempt_id, $question_id, $option_id_to_db, $is_correct);
    $stmt_insert_answers->execute();
}
$stmt_insert_answers->close();


// --- Finalize and Update the Main Attempt Record ---
$total_questions = count($question_ids_in_test);
$unanswered_count = $total_questions - $correct_answers_count - $incorrect_answers_count;
$score = $correct_answers_count; // 1 point per correct answer

$stmt_update_attempt = $conn->prepare("
    UPDATE attempted_tests SET
        end_time = NOW(),
        score = ?,
        total_questions = ?,
        correct_answers = ?,
        incorrect_answers = ?,
        unanswered = ?,
        is_completed = 1
    WHERE attempt_id = ? AND student_id = ?
");
$stmt_update_attempt->bind_param("iiiiiii", $score, $total_questions, $correct_answers_count, $incorrect_answers_count, $unanswered_count, $attempt_id, $student_id);
$stmt_update_attempt->execute();
$stmt_update_attempt->close();

// Clear the session variable for the question list
unset($_SESSION['current_test_question_ids']);

// Award badges if applicable
if ($total_questions > 0 && $correct_answers_count === $total_questions) {
    award_badge($student_id, 'perfect_score', $conn);
}

// --- Generate and Output the HTML Result ---
$percentage = ($total_questions > 0) ? round(($correct_answers_count / $total_questions) * 100) : 0;
?>

<h2 class="mb-3">Test Results</h2>
<div class="row justify-content-center text-center">
    <div class="col-6 col-md-3 mb-3">
        <h4><?php echo $score; ?> / <?php echo $total_questions; ?></h4>
        <p class="text-muted">Score</p>
    </div>
    <div class="col-6 col-md-3 mb-3">
        <h4 class="text-primary"><?php echo $percentage; ?>%</h4>
        <p class="text-muted">Percentage</p>
    </div>
</div>
<div class="row justify-content-center text-center">
     <div class="col-4 col-md-2">
        <p class="font-weight-bold text-success mb-0"><?php echo $correct_answers_count; ?></p>
        <small class="text-muted">Correct</small>
    </div>
    <div class="col-4 col-md-2">
        <p class="font-weight-bold text-danger mb-0"><?php echo $incorrect_answers_count; ?></p>
        <small class="text-muted">Incorrect</small>
    </div>
    <div class="col-4 col-md-2">
        <p class="font-weight-bold text-warning mb-0"><?php echo $unanswered_count; ?></p>
        <small class="text-muted">Unanswered</small>
    </div>
</div>
<hr>
<div class="text-center mt-4">
    <a href="view-subject-tests.php?subject_id=<?php echo (int)$_POST['subject_id_for_redirect'] ?? ''; ?>" class="btn btn-info">Attempt Another Test</a>
    <a href="index-student.php" class="btn btn-secondary">Back to Dashboard</a>
</div>