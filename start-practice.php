<?php
// student/start-practice.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

// Get chapter_id from URL
$chapter_id = $_GET['chapter_id'] ?? null;
if (!$chapter_id) {
    $_SESSION['error_message'] = "No chapter specified for practice.";
    header("Location: index-student.php");
    exit();
}

// DEFINE STUDENT ID for use in PHP
$student_id = $_SESSION['user_id'] ?? null;

// Fetch chapter data FIRST
$stmt_chapter = mysqli_prepare($conn, "SELECT c.chapter_name, s.subject_name FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE c.chapter_id = ? AND c.is_active = 1");
mysqli_stmt_bind_param($stmt_chapter, "i", $chapter_id);
mysqli_stmt_execute($stmt_chapter);
$chapter_result = mysqli_stmt_get_result($stmt_chapter);
$chapter_data = mysqli_fetch_assoc($chapter_result);
mysqli_stmt_close($stmt_chapter);

// Check if chapter exists before proceeding
if (!$chapter_data) {
    $_SESSION['error_message'] = "Chapter not found or is inactive.";
    header("Location: index-student.php");
    exit();
}

// MOVED FROM TOP: The activity logging must happen AFTER chapter_data is confirmed to exist.
include_once 'includes/functions.php'; 
$current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
log_student_activity($conn, $student_id, 'practice_test', $chapter_data['chapter_name'], $current_url);


// 1. FETCH NUMBER OF QUESTIONS FROM SETTINGS
$practice_question_count = 15; // Default value
$result_settings = mysqli_query($conn, "SELECT setting_value FROM settings WHERE setting_key = 'practice_test_question_count'");
if ($row_settings = mysqli_fetch_assoc($result_settings)) {
    $practice_question_count = (int)$row_settings['setting_value'];
}

// 2. FETCH A RANDOM SUBSET OF QUESTION IDs FIRST
$stmt_ids = mysqli_prepare($conn, "SELECT question_id FROM questions WHERE chapter_id = ? AND is_active = 1 ORDER BY RAND() LIMIT ?");
mysqli_stmt_bind_param($stmt_ids, "ii", $chapter_id, $practice_question_count);
mysqli_stmt_execute($stmt_ids);
$result_ids = mysqli_stmt_get_result($stmt_ids);
$question_ids = [];
while ($row_id = mysqli_fetch_assoc($result_ids)) {
    $question_ids[] = $row_id['question_id'];
}
mysqli_stmt_close($stmt_ids);

$questions_map = [];
$questions_data = [];

// Only proceed if we have question IDs to fetch
if (!empty($question_ids)) {
    // 3. FETCH THE FULL DATA FOR THE SELECTED QUESTIONS
    $ids_placeholder = implode(',', array_fill(0, count($question_ids), '?'));
    $types_string = str_repeat('i', count($question_ids));

    $sql = "SELECT q.question_id, q.question_text, q.question_type, o.option_id, o.option_text, o.is_correct, da.answer_text AS detailed_answer, da.video_url
            FROM questions q
            LEFT JOIN options o ON q.question_id = o.question_id
            LEFT JOIN detailed_answers da ON q.question_id = da.question_id
            WHERE q.question_id IN ($ids_placeholder)";

    $stmt_questions = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt_questions, $types_string, ...$question_ids);
    mysqli_stmt_execute($stmt_questions);
    $result_questions = mysqli_stmt_get_result($stmt_questions);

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
        if ($row['option_id']) {
            $questions_map[$q_id]['options'][] = [
                'option_id' => $row['option_id'],
                'option_text' => $row['option_text'],
                'is_correct' => (bool)$row['is_correct']
            ];
        }
    }
    mysqli_stmt_close($stmt_questions);

    // Re-order the final array to match the initial random order of IDs
    foreach ($question_ids as $id) {
        if (isset($questions_map[$id])) {
            $questions_data[] = $questions_map[$id];
        }
    }
}


// This block robustly handles 'true_false' questions.
foreach ($questions_data as &$q_data) {
    if ($q_data['type'] === 'true_false' && empty($q_data['options'])) {
        $correct_tf_answer = strtolower(trim($q_data['detailed_answer']));
        $q_data['options'][] = [
            'option_id' => $q_data['question_id'].'_true', 
            'option_text' => 'True', 
            'is_correct' => ($correct_tf_answer === 'true')
        ];
        $q_data['options'][] = [
            'option_id' => $q_data['question_id'].'_false', 
            'option_text' => 'False', 
            'is_correct' => ($correct_tf_answer === 'false')
        ];
    }
}
unset($q_data); 

include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Practice Session</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Chapter: <?php echo htmlspecialchars($chapter_data['chapter_name']); ?></p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Practice</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="widget-list">
            <div class="row">
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body clearfix">

                            <div class="start-screen text-center" id="startScreen">
                                <h2>Practice: "<?php echo htmlspecialchars($chapter_data['chapter_name']); ?>"</h2>
                                <p>This practice set contains <strong><?php echo count($questions_data); ?></strong> random questions from the chapter.</p>
                                <p>There is no time limit. Click "Start Practice" to begin.</p>
                                <button class="btn btn-primary btn-lg" id="startBtn">Start Practice</button>
                            </div>

                            <div id="practice-area" style="display: none;">
                                <form id="practiceForm">
                                    <div id="questionsContainer">
                                        </div>
                                    <button type="submit" class="btn btn-success btn-lg mt-3">Submit Practice</button>
                                </form>
                            </div>

                            <div id="resultContainer" style="display: none;" class="text-center">
                                <h2 class="mb-3">Practice Complete!</h2>
                                <div class="row justify-content-center">
                                    <div class="col-6 col-md-3">
                                        <h4><span id="finalScore">0</span> / <span id="total_questions_in_set">0</span></h4>
                                        <p>Score</p>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <h4 id="percentageScore" class="text-info">0%</h4>
                                        <p>Percentage</p>
                                    </div>
                                </div>
                                <button id="viewDetailBtn" class="btn btn-info mt-3">View Detailed Solutions</button>
                                <button id="startAgainBtn" class="btn btn-primary mt-3">Start New Practice Set</button>
                            </div>

                            <div id="detailContainer" style="display: none;" class="mt-4">
                                <h5 class="mb-3">Detailed Solutions</h5>
                                <div id="detailedQuestions"></div>
                                <button id="backToResults" class="btn btn-secondary mt-3">← Back to Results</button>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
    
<?php include 'footer.php'; ?>

<script>
// The JavaScript remains the same, it does not need any changes.
$(document).ready(function() {
    const questions = <?php echo json_encode($questions_data); ?>;
    const chapterId = <?php echo json_encode($chapter_id); ?>;
    const studentId = <?php echo json_encode($_SESSION['user_id']); ?>;

    function renderQuestions() {
        $('#questionsContainer').empty();
        if (questions.length === 0) {
            $('#questionsContainer').html('<p class="text-center text-muted">There are no active questions in this chapter.</p>');
            $('button[type="submit"]').hide();
            return;
        }

        questions.forEach((q, index) => {
            let optionsHtml = '';
            if (q.options && q.options.length > 0) {
                q.options.forEach(opt => {
                    optionsHtml += `
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="answers[${q.question_id}]" id="option_${opt.option_id}" value="${opt.option_id}" required>
                            <label class="form-check-label" for="option_${opt.option_id}">${opt.option_text}</label>
                        </div>
                    `;
                });
            } else {
                 optionsHtml = '<p class="text-danger">Error: No options found for this question.</p>';
            }

            const questionHtml = `
                <div class="card mb-3">
                    <div class="card-body">
                        <p class="font-weight-bold">${index + 1}. ${q.question}</p>
                        ${optionsHtml}
                    </div>
                </div>
            `;
            $('#questionsContainer').append(questionHtml);
        });
    }

    $('#startBtn').on('click', function() {
        $('#startScreen').hide();
        $('#practice-area').show();
        renderQuestions();
    });

    $('#practiceForm').on('submit', function(e) {
        e.preventDefault();
        
        let correctCount = 0;
        let answersToSubmit = []; 

        questions.forEach(q => {
            const selectedOptionId = $(`input[name="answers[${q.question_id}]"]:checked`).val();
            const correctOption = q.options.find(option => option.is_correct);
            const isCorrect = correctOption && selectedOptionId && correctOption.option_id == selectedOptionId;
            
            if (isCorrect) {
                correctCount++;
            }
            
            const selectedOption = selectedOptionId ? q.options.find(option => option.option_id == selectedOptionId) : null;
            answersToSubmit.push({
                question_id: q.question_id,
                is_correct: isCorrect ? 1 : 0,
                // Data for detailed results view
                question_text: q.question,
                user_answer: selectedOption ? selectedOption.option_text : 'Not Answered',
                correct_answer: correctOption ? correctOption.option_text : 'N/A',
                detailed_answer_text: q.detailed_answer,
                video_url: q.video_url
            });
        });

        // Save progress to the database
        $.post('submit_practice_session.php', {
            student_id: studentId,
            chapter_id: chapterId,
            answers: answersToSubmit,
            total_questions_in_set: questions.length,
            correct_answers_in_set: correctCount
        }).done(function(response) {
            console.log("Practice session saved.", response);
        }).fail(function() {
            console.error("AJAX error while saving practice session.");
        });

        // Display results
        const totalQuestions = questions.length;
        const percentage = totalQuestions > 0 ? Math.round((correctCount / totalQuestions) * 100) : 0;
        $('#finalScore').text(correctCount);
        $('#total_questions_in_set').text(totalQuestions);
        $('#percentageScore').text(`${percentage}%`);

        // Populate detailed answers view
        $('#detailedQuestions').empty();
        answersToSubmit.forEach((answer, index) => {
            const detailHtml = `
                <div class="mb-4 p-3 rounded ${answer.is_correct ? 'bg-success-light' : 'bg-danger-light'}">
                    <p class="font-weight-bold">${index + 1}. ${answer.question_text}</p>
                    <p class="mb-1"><strong>Your Answer:</strong> <span class="${answer.is_correct ? 'text-success' : 'text-danger'}">${answer.user_answer}</span></p>
                    ${!answer.is_correct ? `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${answer.correct_answer}</span></p>` : ''}
                    ${answer.detailed_answer_text ? `<hr><p class="mb-0"><strong>Explanation:</strong> ${answer.detailed_answer_text}</p>` : ''}
                    ${answer.video_url ? `<p class="mt-2"><a href="${answer.video_url}" class="btn btn-sm btn-outline-primary" target="_blank">Watch Video Explanation</a></p>` : ''}
                </div>`;
            $('#detailedQuestions').append(detailHtml);
        });

        $('#practice-area').hide();
        $('#resultContainer').show();
    });
    
    $('#startAgainBtn').on('click', function() {
        location.reload();
    });

    $('#viewDetailBtn').on('click', function() {
        $('#resultContainer').hide();
        $('#detailContainer').show();
    });

    $('#backToResults').on('click', function() {
        $('#detailContainer').hide();
        $('#resultContainer').show();
    });
});
</script>

<style>
.bg-success-light { background-color: rgba(40, 167, 69, 0.1); border-left: 5px solid #28a745; }
.bg-danger-light { background-color: rgba(220, 53, 69, 0.1); border-left: 5px solid #dc3545; }
.start-screen { padding: 40px; border: 1px solid #ddd; border-radius: 5px; background-color: #f9f9f9; }
</style>