<?php
// student/start-practice.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

$chapter_id = $_GET['chapter_id'] ?? null;
if (!$chapter_id) {
    $_SESSION['error_message'] = "No chapter specified for practice.";
    header("Location: index-student.php");
    exit();
}

// Fetch chapter data
$stmt_chapter = mysqli_prepare($conn, "SELECT c.chapter_name, s.subject_name FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE c.chapter_id = ? AND c.is_active = 1");
mysqli_stmt_bind_param($stmt_chapter, "i", $chapter_id);
mysqli_stmt_execute($stmt_chapter);
$chapter_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_chapter));
mysqli_stmt_close($stmt_chapter);

if (!$chapter_data) {
    $_SESSION['error_message'] = "Chapter not found or is inactive.";
    header("Location: index-student.php");
    exit();
}

// Fetch all questions and options for the practice session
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

// This block robustly handles 'true_false' questions.
foreach ($questions_data as &$q_data) {
    if ($q_data['type'] === 'true_false') {
        $has_correct_option_in_db = false;
        if (!empty($q_data['options'])) {
            foreach ($q_data['options'] as $option) {
                if ($option['is_correct']) {
                    $has_correct_option_in_db = true;
                    break;
                }
            }
        }

        if (!$has_correct_option_in_db) {
            $q_data['options'] = []; 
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

                            <!-- Start Screen -->
                            <div class="start-screen text-center" id="startScreen">
                                <h2>Practice: "<?php echo htmlspecialchars($chapter_data['chapter_name']); ?>"</h2>
                                <p>This session contains <?php echo count($questions_data); ?> questions.</p>
                                <p>There is no time limit. Click "Start Practice" to begin.</p>
                                <button class="btn btn-primary" id="startBtn">Start Practice</button>
                            </div>

                            <!-- Practice Area -->
                            <div id="practice-area" style="display: none;">
                                <form id="practiceForm">
                                    <div id="questionsContainer">
                                        <!-- Questions will be rendered here by JavaScript -->
                                    </div>
                                    <div id="pagination-container" class="text-center my-4"></div>
                                    <button type="submit" class="btn btn-success">Submit Practice</button>
                                </form>
                            </div>

                            <!-- Result Container -->
                            <div id="resultContainer" style="display: none;" class="text-center">
                                <h2 class="mb-3">Practice Complete!</h2>
                                <div class="row">
                                    <div class="col-md-6"><h4><span id="finalScore">0</span> / <?php echo count($questions_data); ?></h4><p>Score</p></div>
                                    <div class="col-md-6"><h4 id="percentageScore" class="text-info">0%</h4><p>Percentage</p></div>
                                </div>
                                <button id="viewDetailBtn" class="btn btn-info mt-3">View Detailed Solutions</button>
                            </div>

                            <!-- Detailed Answers Container -->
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
$(document).ready(function() {
    const questions = <?php echo json_encode($questions_data); ?>;
    const questionsPerPage = 5;
    let currentPage = 1;
    const totalPages = Math.ceil(questions.length / questionsPerPage);
    let userSelections = {}; 

    function renderQuestions(page) {
        $('#questionsContainer').empty();
        const start = (page - 1) * questionsPerPage;
        const end = start + questionsPerPage;
        const paginatedQuestions = questions.slice(start, end);

        paginatedQuestions.forEach((q, index) => {
            const questionNumber = start + index + 1;
            let optionsHtml = '';

            if (q.options && q.options.length > 0) {
                q.options.forEach(opt => {
                    const isChecked = userSelections[q.question_id] == opt.option_id ? 'checked' : '';
                    optionsHtml += `
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="answers[${q.question_id}]" id="option_${opt.option_id}" value="${opt.option_id}" ${isChecked}>
                            <label class="form-check-label" for="option_${opt.option_id}">${opt.option_text}</label>
                        </div>
                    `;
                });
            } else {
                optionsHtml = '<p class="text-muted">No options available for this question. Please add them in the admin panel.</p>';
            }

            const questionHtml = `
                <div class="card mb-3">
                    <div class="card-body">
                        <p class="font-weight-bold">${questionNumber}. ${q.question}</p>
                        ${optionsHtml}
                    </div>
                </div>
            `;
            $('#questionsContainer').append(questionHtml);
        });
    }

    $('#questionsContainer').on('change', 'input[type="radio"]', function() {
        const questionId = $(this).attr('name').match(/\[(\d+)\]/)[1];
        const optionId = $(this).val();
        userSelections[questionId] = optionId;
    });

    function renderPagination() {
        $('#pagination-container').empty();
        if (totalPages <= 1) return;

        let paginationHtml = '<nav><ul class="pagination justify-content-center">';
        paginationHtml += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage - 1}">Previous</a></li>`;
        for (let i = 1; i <= totalPages; i++) {
            paginationHtml += `<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
        }
        paginationHtml += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage + 1}">Next</a></li>`;
        paginationHtml += '</ul></nav>';
        $('#pagination-container').html(paginationHtml);
    }

    $('#pagination-container').on('click', 'a.page-link', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page > 0 && page <= totalPages) {
            currentPage = page;
            renderQuestions(currentPage);
            renderPagination();
        }
    });

    $('#startBtn').on('click', function() {
        $('#startScreen').hide();
        $('#practice-area').show();
        renderQuestions(currentPage);
        renderPagination();
    });

    $('#practiceForm').on('submit', function(e) {
        e.preventDefault();
        
        let correctCount = 0;
        let userAnswersForSubmission = [];

        questions.forEach(q => {
            const selectedOptionId = userSelections[q.question_id];
            
            // **FIX:** Use a more robust check for the correct option that handles both numbers and booleans.
            const correctOption = q.options.find(option => option.is_correct == true);
            const correctAnswerText = correctOption ? correctOption.option_text : 'Not specified';

            const selectedOption = selectedOptionId ? q.options.find(option => option.option_id == selectedOptionId) : null;
            const userAnswerText = selectedOption ? selectedOption.option_text : 'Not Answered';

            const isCorrect = correctOption && selectedOptionId && correctOption.option_id == selectedOptionId;

            if (isCorrect) {
                correctCount++;
            }

            userAnswersForSubmission.push({
                question_text: q.question,
                user_answer: userAnswerText,
                correct_answer: correctAnswerText,
                is_correct: isCorrect,
                detailed_answer_text: q.detailed_answer,
                video_url: q.video_url
            });
        });

        const totalQuestions = questions.length;
        const percentage = totalQuestions > 0 ? Math.round((correctCount / totalQuestions) * 100) : 0;

        $('#finalScore').text(correctCount);
        $('#percentageScore').text(`${percentage}%`);

        $.post('submit-practice-answers.php', {
            student_id: <?php echo json_encode($_SESSION['user_id']); ?>,
            chapter_id: <?php echo json_encode($chapter_id); ?>,
            total_questions: totalQuestions,
            correct_answers: correctCount
        }).done(function(response) {
            if(response.status !== 'success') {
                console.error("Failed to save practice attempt:", response.message);
            }
        }).fail(function() {
            console.error("AJAX error while saving practice attempt.");
        });

        $('#detailedQuestions').empty();
        userAnswersForSubmission.forEach((answer, index) => {
            const detailHtml = `
                <div class="mb-4 p-3 rounded ${answer.is_correct ? 'bg-success-light' : 'bg-danger-light'}">
                    <p class="font-weight-bold">${index + 1}. ${answer.question_text}</p>
                    <p class="mb-1"><strong>Your Answer:</strong> <span class="${answer.is_correct ? 'text-success' : 'text-danger'}">${answer.user_answer}</span></p>
                    ${!answer.is_correct ? `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${answer.correct_answer}</span></p>` : ''}
                    ${answer.detailed_answer_text ? `<hr><p class="mb-0"><strong>Explanation:</strong> ${answer.detailed_answer_text}</p>` : ''}
                    ${answer.video_url ? `<p class="mt-2"><a href="${answer.video_url}" class="btn btn-sm btn-outline-primary" target="_blank">Watch Video Explanation</a></p>` : ''}
                </div>
            `;
            $('#detailedQuestions').append(detailHtml);
        });

        $('#practice-area').hide();
        $('#resultContainer').show();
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
.pagination .page-item.active .page-link { z-index: 1; }
</style>
