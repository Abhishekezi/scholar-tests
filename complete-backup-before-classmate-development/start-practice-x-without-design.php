<?php  
// student/start-test.php
// This file is the main page for starting a new test.

session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

// Check if the user is a logged-in student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: student-login.php");
    exit();
}

$message = '';
$chapter_id = $_GET['chapter_id'] ?? null;
$test_data = null;
$questions_data = [];

if (!$chapter_id) {
    $_SESSION['error_message'] = "No chapter specified to start a test.";
    header("Location: index-student.php");
    exit();
}

// Fetch test data for the specified chapter
$stmt_test = mysqli_prepare($conn, "SELECT t.*, c.chapter_name, s.subject_name FROM tests t LEFT JOIN chapters c ON t.chapter_id = c.chapter_id LEFT JOIN subjects s ON t.subject_id = s.subject_id WHERE t.chapter_id = ? AND t.is_active = 1 LIMIT 1");
mysqli_stmt_bind_param($stmt_test, "i", $chapter_id);
mysqli_stmt_execute($stmt_test);
$result_test = mysqli_stmt_get_result($stmt_test);
$test_data = mysqli_fetch_assoc($result_test);
mysqli_stmt_close($stmt_test);

if (!$test_data) {
    $_SESSION['error_message'] = "No active test found for this chapter.";
    header("Location: index-student.php");
    exit();
}

// Fetch questions and options for the selected chapter
$sql = "SELECT q.question_id, q.question_text, q.question_type, o.option_id, o.option_text, o.is_correct, da.answer_text AS detailed_answer, da.video_url
        FROM questions q
        LEFT JOIN options o ON q.question_id = o.question_id
        LEFT JOIN detailed_answers da ON q.question_id = da.question_id
        WHERE q.chapter_id = ? AND q.is_active = 1
        ORDER BY q.question_id, o.option_id";
        
$stmt_questions = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt_questions, "i", $chapter_id);
mysqli_stmt_execute($stmt_questions);
$result_questions = mysqli_stmt_get_result($stmt_questions);

$questions_map = [];
while ($row = mysqli_fetch_assoc($result_questions)) {
    $q_id = $row['question_id'];
    if (!isset($questions_map[$q_id])) {
        $questions_map[$q_id] = [
            'question_id' => $row['question_id'],
            'question' => $row['question_text'],
            'type' => $row['question_type'],
            'detailed_answer' => $row['detailed_answer'],
            'video_url' => $row['video_url'],
            'options' => []
        ];
    }
    // Add option if it exists
    if ($row['option_id']) {
        $questions_map[$q_id]['options'][] = [
            'option_id' => $row['option_id'],
            'option_text' => $row['option_text'],
            'is_correct' => (bool)$row['is_correct']
        ];
    }
}
mysqli_stmt_close($stmt_questions);

$questions_data = array_values($questions_map);
// Randomize questions
shuffle($questions_data);
// Limit to number of questions to display
$questions_to_display = array_slice($questions_data, 0, $test_data['num_questions_to_display']);


include 'header1.php'; 
include 'sidebar-student.php'; 
?>
    <main class="main-wrapper clearfix">
        <div class="row page-title clearfix">
            <div class="page-title-left">
                <h6 class="page-title-heading mr-0 mr-r-5">Test</h6>
                <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($test_data['test_name']); ?> </p>
            </div>
            <div class="page-title-right d-none d-sm-inline-flex">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a>
                    </li>
                    <li class="breadcrumb-item active">Start Test</li>
                </ol>
            </div>
            </div>
        <hr>
        <div class="container">
            <div class="container header-content">
                <h1><?php echo htmlspecialchars($test_data['test_name']); ?></h1>
                <div class="timer-container" id="timerContainer" style="display: none;">
                    <span class="timer-icon">⏱️</span>
                    <span id="timer"><?php echo sprintf('%02d', $test_data['duration_minutes']); ?>:00</span>
                </div>
            </div>
            <div class="start-screen" id="startScreen">
                <h2><?php echo htmlspecialchars($test_data['test_name']); ?></h2>
                <p>This test contains <?php echo htmlspecialchars($test_data['num_questions_to_display']); ?> questions with a time limit of <?php echo htmlspecialchars($test_data['duration_minutes']); ?> minutes.</p>
                <p>All questions are mandatory. The timer will start when you click the "Start Test" button.</p>
                <button class="start-btn" id="startBtn">Start Test</button>
            </div>
            
            <div class="progress-bar" id="progressBar">
                <div class="progress" id="progress"></div>
            </div>
            
            <form id="testForm" action="submit_test_answers.php" method="POST">
                <input type="hidden" name="test_id" value="<?php echo htmlspecialchars($test_data['test_id']); ?>">
                <input type="hidden" name="total_questions" value="<?php echo htmlspecialchars($test_data['num_questions_to_display']); ?>">
                <div class="test-container" id="questionsContainer">
                    </div>
                
                <button type="submit" class="submit-btn">Submit Test</button>
            </form>
            
            <div class="result-container" id="resultContainer">
                <h2 class="result-title">Test Results</h2>
                <div class="score">Your Score: <span id="finalScore">0</span>/<?php echo htmlspecialchars($test_data['num_questions_to_display']); ?></div>
                <div>Correct Answers: <span class="correct-answers" id="correctCount">0</span></div>
                <div>Wrong Answers: <span class="wrong-answers" id="wrongCount">0</span></div>
                <div id="percentageScore" style="margin-top: 15px; font-size: 1.2rem;"></div>
                <button class="view-detail-btn" id="viewDetailBtn">View Detailed Solutions</button>
            </div>
            
            <div class="detail-container" id="detailContainer">
                <h2 style="text-align: center; color: var(--primary-color); margin-bottom: 20px;">Detailed Solutions</h2>
                <div id="detailedQuestions">
                    </div>
                <a class="back-to-results" id="backToResults">← Back to Results</a>
            </div>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function() {
            // PHP-generated questions data
            const questions = <?php echo json_encode($questions_to_display); ?>;
            const questionsContainer = $('#questionsContainer');

            function renderQuestions() {
                questionsContainer.empty();
                if (questions.length === 0) {
                    questionsContainer.html('<p class="text-muted">No questions available for this test.</p>');
                    return;
                }
                
                questions.forEach((q, index) => {
                    let questionHtml = '';
                    
                    if (q.type === 'multiple_choice') {
                        questionHtml = `
                            <div class="question" data-question-id="${q.question_id}" data-type="mcq">
                                <div class="question-text">${index + 1}. ${q.question}</div>
                                <div class="options">
                                    ${q.options.map((opt) => `
                                        <div class="option">
                                            <input type="radio" id="q${q.question_id}_opt${opt.option_id}" name="q${q.question_id}" value="${opt.option_id}" required>
                                            <label for="q${q.question_id}_opt${opt.option_id}">${opt.option_text}</label>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    } else if (q.type === 'fill_in_the_blanks') {
                        questionHtml = `
                            <div class="question" data-question-id="${q.question_id}" data-type="fill">
                                <div class="question-text">${index + 1}. ${q.question}</div>
                                <div class="fill-blank">
                                    <label>Answer:</label>
                                    <input type="text" name="q${q.question_id}" required>
                                </div>
                            </div>
                        `;
                    } else if (q.type === 'true_false') {
                         questionHtml = `
                            <div class="question" data-question-id="${q.question_id}" data-type="tf">
                                <div class="question-text">${index + 1}. ${q.question}</div>
                                <div class="options">
                                    <div class="option">
                                        <input type="radio" id="q${q.question_id}_opt_true" name="q${q.question_id}" value="true" required>
                                        <label for="q${q.question_id}_opt_true">True</label>
                                    </div>
                                    <div class="option">
                                        <input type="radio" id="q${q.question_id}_opt_false" name="q${q.question_id}" value="false" required>
                                        <label for="q${q.question_id}_opt_false">False</label>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                    questionsContainer.append(questionHtml);
                });
            }

            // Call render questions to display them
            renderQuestions();


            // Timer functionality
            let timeLeft = <?php echo $test_data['duration_minutes']; ?> * 60; // Duration in seconds
            const totalTime = timeLeft;
            const timer = $('#timer');
            let timerInterval;
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timer.text(`${minutes}:${seconds < 10 ? '0' : ''}${seconds}`);
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    $('#testForm').submit(); // Auto-submit on time out
                } else {
                    timeLeft--;
                    const progress = ((totalTime - timeLeft) / totalTime) * 100;
                    $('#progress').css('width', `${progress}%`);
                }
            }
            
            // Start test button
            $('#startBtn').on('click', function() {
                $(this).prop('disabled', true);
                $('#startScreen').fadeOut(function() {
                    $('#progressBar').fadeIn();
                    $('#timerContainer').fadeIn();
                    $('#questionsContainer').fadeIn();
                    $('#testForm .submit-btn').fadeIn();
                    timerInterval = setInterval(updateTimer, 1000);
                    updateTimer();
                });
            });
            
            // Form submission
            $('#testForm').on('submit', function(e) {
                e.preventDefault();
                // We'll handle the submission via AJAX to a new file, submit_test.php
                const formData = $(this).serialize();
                $.ajax({
                    url: 'submit_test_answers.php',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        // Display results from the server response
                        $('#questionsContainer').hide();
                        $('#testForm .submit-btn').hide();
                        $('#timerContainer').hide();
                        $('#progressBar').hide();
                        
                        const result = JSON.parse(response);
                        $('#finalScore').text(result.correct_answers);
                        $('#correctCount').text(result.correct_answers);
                        $('#wrongCount').text(result.total_questions - result.correct_answers);
                        $('#percentageScore').text(`You scored ${result.percentage}%`);
                        
                        $('#resultContainer').fadeIn();
                        
                        // Populate detailed solutions
                        const detailedQuestions = $('#detailedQuestions');
                        detailedQuestions.empty();
                        
                        // AJAX call to get detailed answers from a separate endpoint
                        $.ajax({
                            url: 'get_detailed_answers.php',
                            type: 'GET',
                            data: {attempt_id: result.attempt_id},
                            success: function(detailResponse) {
                                const details = JSON.parse(detailResponse);
                                details.forEach((d, index) => {
                                    const detailHtml = `
                                        <div class="detail-question ${d.is_correct ? 'correct' : 'incorrect'}">
                                            <div class="question-text">${index + 1}. ${d.question_text}</div>
                                            <div class="user-answer">Your answer: ${d.user_answer}</div>
                                            <div class="correct-answer">Correct answer: ${d.correct_answer}</div>
                                            <div class="solution">Solution: ${d.detailed_answer_text}</div>
                                        </div>
                                    `;
                                    detailedQuestions.append(detailHtml);
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>