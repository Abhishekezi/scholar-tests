<?php
// student/start-test.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

$test_id = $_GET['test_id'] ?? null;
if (!$test_id) {
    $_SESSION['error_message'] = "No test specified.";
    header("Location: index-student.php");
    exit();
}

// Fetch test data
$stmt_test = mysqli_prepare($conn, "SELECT t.*, s.subject_name FROM tests t JOIN subjects s ON t.subject_id = s.subject_id WHERE t.test_id = ? AND t.is_active = 1 LIMIT 1");
mysqli_stmt_bind_param($stmt_test, "i", $test_id);
mysqli_stmt_execute($stmt_test);
$test_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_test));
mysqli_stmt_close($stmt_test);

if (!$test_data) {
    $_SESSION['error_message'] = "Test not found or is not active.";
    header("Location: index-student.php");
    exit();
}

// Fetch questions for the test, including the question_type
$num_questions_to_display = $test_data['num_questions_to_display'];
$stmt_q = mysqli_prepare($conn, "SELECT q.question_id, q.question_text, q.question_type FROM test_questions tq JOIN questions q ON tq.question_id = q.question_id WHERE tq.test_id = ? ORDER BY RAND() LIMIT ?");
mysqli_stmt_bind_param($stmt_q, "ii", $test_id, $num_questions_to_display);
mysqli_stmt_execute($stmt_q);
$result_q = mysqli_stmt_get_result($stmt_q);
$questions_data = [];
while ($row = mysqli_fetch_assoc($result_q)) {
    $questions_data[$row['question_id']] = [
        'question_text' => $row['question_text'],
        'question_type' => $row['question_type'], // Store the question type
        'options' => []
    ];
}
mysqli_stmt_close($stmt_q);

if (!empty($questions_data)) {
    $question_ids = array_keys($questions_data);
    $placeholders = implode(',', array_fill(0, count($question_ids), '?'));
    $types = str_repeat('i', count($question_ids));
    
    $sql_options = "SELECT question_id, option_id, option_text FROM options WHERE question_id IN ($placeholders) ORDER BY question_id, RAND()";
    $stmt_options = mysqli_prepare($conn, $sql_options);
    mysqli_stmt_bind_param($stmt_options, $types, ...$question_ids);
    mysqli_stmt_execute($stmt_options);
    $result_options = mysqli_stmt_get_result($stmt_options);
    while ($row = mysqli_fetch_assoc($result_options)) {
        $questions_data[$row['question_id']]['options'][] = $row;
    }
    mysqli_stmt_close($stmt_options);
}

// **FIX:** Post-process to handle 'true_false' questions that might not have options in the DB
foreach ($questions_data as $qid => &$q_data) { // Use reference '&' to modify the array directly
    if ($q_data['question_type'] === 'true_false' && empty($q_data['options'])) {
        // Synthetically create options for True/False questions to ensure they are displayed
        // We use a text-based value for submission that the backend will need to handle.
        $q_data['options'][] = ['option_id' => $qid . '_true', 'option_text' => 'True'];
        $q_data['options'][] = ['option_id' => $qid . '_false', 'option_text' => 'False'];
    }
}
unset($q_data); // Unset the reference to avoid side effects

// Include header and sidebar
include 'header1.php';
include 'sidebar-student.php';
?>

<!-- This is the main content area where the quiz will be displayed -->
<main class="main-wrapper clearfix">
    <!-- Page Title Area -->
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5"><?php echo htmlspecialchars($test_data['test_name']); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Subject: <?php echo htmlspecialchars($test_data['subject_name']); ?></p>
        </div>
        <!-- /.page-title-left -->
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Test</li>
            </ol>
        </div>
        <!-- /.page-title-right -->
    </div>
    <!-- /.page-title -->

    <div class="container-fluid">
        <div class="widget-list">
            <div class="row">
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body clearfix">
                            
                            <!-- Start Screen -->
                            <div class="start-screen" id="startScreen">
                                <h2 class="text-center"><?php echo htmlspecialchars($test_data['test_name']); ?></h2>
                                <p class="text-center">This test contains <?php echo count($questions_data); ?> questions with a time limit of <?php echo (int)$test_data['duration_minutes']; ?> minutes.</p>
                                <p class="text-center">All questions are mandatory. The timer will start when you click the "Start Test" button.</p>
                                <div class="text-center">
                                    <button class="btn btn-primary" id="startBtn">Start Test</button>
                                </div>
                            </div>

                            <!-- Test Area (Initially Hidden) -->
                            <div id="test-area" style="display: none;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Questions</h5>
                                    <div id="timer" class="h5 mb-0 text-danger font-weight-bold"></div>
                                </div>
                                <form id="test-form">
                                    <input type="hidden" name="test_id" value="<?php echo $test_id; ?>">
                                    <?php if (empty($questions_data)): ?>
                                        <p>No questions found for this test.</p>
                                    <?php else: ?>
                                        <?php $q_num = 1; foreach ($questions_data as $qid => $q_data): ?>
                                            <div class="card mb-3">
                                                <div class="card-body">
                                                    <p class="font-weight-bold"><?php echo $q_num++; ?>. <?php echo htmlspecialchars($q_data['question_text']); ?></p>
                                                    <?php if (!empty($q_data['options'])): ?>
                                                        <?php foreach ($q_data['options'] as $option): ?>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="answers[<?php echo $qid; ?>]" id="option_<?php echo $option['option_id']; ?>" value="<?php echo $option['option_id']; ?>" required>
                                                                <label class="form-check-label" for="option_<?php echo $option['option_id']; ?>">
                                                                    <?php echo htmlspecialchars($option['option_text']); ?>
                                                                </label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <p class="text-muted">No options available for this question. Please add them in the admin panel.</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        <button type="submit" class="btn btn-success">Submit Test</button>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <!-- Result Container (Initially Hidden) -->
                            <div id="result-container" style="display: none;" class="text-center">
                                <h2 class="mb-3">Test Complete!</h2>
                                <div class="row">
                                    <div class="col-md-3"><h4><span id="score"></span> / <span id="total_questions"></span></h4><p>Score</p></div>
                                    <div class="col-md-3"><h4 class="text-success" id="correct_answers"></h4><p>Correct</p></div>
                                    <div class="col-md-3"><h4 class="text-danger" id="incorrect_answers"></h4><p>Incorrect</p></div>
                                    <div class="col-md-3"><h4 class="text-warning" id="unanswered"></h4><p>Unanswered</p></div>
                                </div>
                                <button id="view-details-btn" class="btn btn-info mt-3">View Detailed Answers</button>
                            </div>

                            <!-- Detailed Answers Container (Initially Hidden) -->
                            <div id="detailed-answers-container" style="display: none;" class="mt-4">
                                <h5 class="mb-3">Detailed Answers</h5>
                                <div id="detailed-questions"></div>
                            </div>

                        </div><!-- /.widget-body -->
                    </div><!-- /.widget-bg -->
                </div><!-- /.widget-holder -->
            </div><!-- /.row -->
        </div><!-- /.widget-list -->
    </div><!-- /.container-fluid -->
</main><!-- /.main-wrapper -->

<!-- Custom Modal for Alerts -->
<div id="custom-alert-overlay" class="custom-modal-overlay">
    <div class="custom-modal">
        <p id="custom-alert-message"></p>
        <button id="custom-alert-close" class="btn btn-primary custom-modal-close-btn">OK</button>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    let timer;
    const durationMinutes = <?php echo (int)$test_data['duration_minutes']; ?>;
    let timeLeft = durationMinutes * 60;
    let testSubmitted = false;

    // --- Custom Modal Logic ---
    function showModal(message) {
        $('#custom-alert-message').text(message);
        $('#custom-alert-overlay').css('display', 'flex');
    }
    $('#custom-alert-close').on('click', function() {
        $('#custom-alert-overlay').hide();
    });

    // --- Start Test ---
    $('#startBtn').on('click', function() {
        $('#startScreen').fadeOut(function() {
            $('#test-area').fadeIn();
            if (durationMinutes > 0) {
                startTimer();
            }
        });
    });

    function startTimer() {
        timer = setInterval(function() {
            if (testSubmitted) {
                clearInterval(timer);
                return;
            }
            timeLeft--;
            const minutes = Math.floor(timeLeft / 60);
            let seconds = timeLeft % 60;
            seconds = seconds < 10 ? '0' + seconds : seconds;
            $('#timer').text(minutes + ":" + seconds);
            if (timeLeft <= 0) {
                clearInterval(timer);
                showModal('Time is up! Your test will be submitted automatically.');
                submitTest();
            }
        }, 1000);
    }

    function submitTest() {
        if (testSubmitted) return;
        testSubmitted = true;
        clearInterval(timer);
        var formData = $('#test-form').serialize();

        $.ajax({
            url: 'submit-test-ajax.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(result) {
                if (result.status === 'success') {
                    $('#test-area').hide();
                    $('#result-container').show();
                    $('#score').text(result.score);
                    $('#total_questions').text(result.total_questions);
                    $('#correct_answers').text(result.correct_answers);
                    $('#incorrect_answers').text(result.incorrect_answers);
                    $('#unanswered').text(result.unanswered);
                    $('#view-details-btn').data('attempt-id', result.attempt_id);
                } else {
                    showModal('Error: ' + result.message);
                    testSubmitted = false;
                }
            },
            error: function() {
                showModal('An unexpected error occurred while submitting. Please try again.');
                testSubmitted = false;
            }
        });
    }

    $('#test-form').on('submit', function(e) {
        e.preventDefault();
        submitTest();
    });

    $('#view-details-btn').on('click', function() {
        const attemptId = $(this).data('attempt-id');
        if (!attemptId) return;
        $.ajax({
            url: 'get_detailed_answers.php',
            type: 'GET',
            data: { attempt_id: attemptId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    const details = response.data;
                    const detailedQuestions = $('#detailed-questions');
                    detailedQuestions.empty();
                    if(details.length === 0) {
                        detailedQuestions.append('<p>No detailed answers available for this attempt.</p>');
                    } else {
                        details.forEach((d, index) => {
                            const isCorrect = d.is_correct == 1;
                            const userAnswer = d.user_answer ? d.user_answer : '<span class="text-muted">Not Answered</span>';
                            const detailHtml = `
                                <div class="mb-4 p-3 rounded ${isCorrect ? 'bg-success-light' : 'bg-danger-light'}">
                                    <p class="font-weight-bold">${index + 1}. ${d.question_text}</p>
                                    <p class="mb-1"><strong>Your Answer:</strong> <span class="${isCorrect ? 'text-success' : 'text-danger'}">${userAnswer}</span></p>
                                    ${!isCorrect ? `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${d.correct_answer}</span></p>` : ''}
                                    ${d.detailed_answer_text ? `<hr><p class="mb-0"><strong>Explanation:</strong> ${d.detailed_answer_text}</p>` : ''}
                                </div>
                            `;
                            detailedQuestions.append(detailHtml);
                        });
                    }
                    $('#detailed-answers-container').slideDown();
                } else {
                     showModal('Could not load detailed answers: ' + response.message);
                }
            },
            error: function() {
                showModal('An error occurred while fetching the detailed answers.');
            }
        });
    });
});
</script>

<style>
/* Custom styles for result feedback */
.bg-success-light {
    background-color: rgba(40, 167, 69, 0.1);
    border-left: 5px solid #28a745;
}
.bg-danger-light {
    background-color: rgba(220, 53, 69, 0.1);
    border-left: 5px solid #dc3545;
}
.start-screen {
    padding: 40px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background-color: #f9f9f9;
}
/* Custom Modal Styles */
.custom-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.6);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1050;
}
.custom-modal {
    background-color: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    width: 90%;
    max-width: 400px;
    text-align: center;
}
.custom-modal p {
    margin-bottom: 20px;
    font-size: 1rem;
    color: #333;
}
.custom-modal-close-btn {
    padding: 8px 25px;
}
</style>
