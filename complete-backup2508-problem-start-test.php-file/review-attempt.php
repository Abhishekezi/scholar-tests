<?php
// student/review-attempt.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include 'includes/functions.php';

$student_id = $_SESSION['user_id'];
$attempt_id = $_GET['attempt_id'] ?? null;

if (!$attempt_id) {
    $_SESSION['error_message'] = "No test attempt specified.";
    header("Location: index-student.php");
    exit();
}

// 1. Fetch the main attempt details and verify ownership
$stmt_attempt = $conn->prepare("
    SELECT
        at.attempt_id, at.student_id, at.test_id, at.score, at.total_questions,
        at.correct_answers, at.incorrect_answers, at.unanswered,
        t.test_name,
        s.subject_name, s.subject_id
    FROM attempted_tests AS at
    JOIN tests AS t ON at.test_id = t.test_id
    LEFT JOIN subjects AS s ON t.subject_id = s.subject_id
    WHERE at.attempt_id = ? AND at.student_id = ? AND at.is_completed = 1
");
$stmt_attempt->bind_param("ii", $attempt_id, $student_id);
$stmt_attempt->execute();
$attempt_result = $stmt_attempt->get_result();
$attempt_details = $attempt_result->fetch_assoc();
$stmt_attempt->close();

if (!$attempt_details) {
    $_SESSION['error_message'] = "Attempt not found or you do not have permission to view it.";
    header("Location: my-subjects.php");
    exit();
}

// --- Pagination Logic ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 6; // 6 questions per page
$offset = ($page - 1) * $items_per_page;
$total_questions = $attempt_details['total_questions'];
$total_pages = ceil($total_questions / $items_per_page);
// --- End Pagination Logic ---


// 2. Fetch paginated questions, student answers, and detailed answers
$stmt_review = $conn->prepare("
    SELECT
        q.question_id, q.question_text, q.question_type,
        aa.selected_option_id, aa.is_correct AS was_student_correct,
        da.answer_text AS detailed_answer_text, da.video_url AS detailed_answer_video
    FROM questions AS q
    JOIN attempted_answers AS aa ON q.question_id = aa.question_id
    LEFT JOIN detailed_answers AS da ON q.question_id = da.question_id
    WHERE aa.attempt_id = ?
    ORDER BY q.question_id ASC
    LIMIT ? OFFSET ?
");
$stmt_review->bind_param("iii", $attempt_id, $items_per_page, $offset);
$stmt_review->execute();
$review_result = $stmt_review->get_result();

$review_data = [];
$question_ids = [];
while ($row = $review_result->fetch_assoc()) {
    $review_data[$row['question_id']] = $row;
    $question_ids[] = $row['question_id'];
}
$stmt_review->close();

// 3. Fetch all options for the paginated questions
if (!empty($question_ids)) {
    $placeholders = implode(',', array_fill(0, count($question_ids), '?'));
    $types = str_repeat('i', count($question_ids));
    
    $stmt_options = $conn->prepare("
        SELECT question_id, option_id, option_text, is_correct
        FROM options
        WHERE question_id IN ($placeholders)
    ");
    $stmt_options->bind_param($types, ...$question_ids);
    $stmt_options->execute();
    $options_result = $stmt_options->get_result();
    
    while ($option = $options_result->fetch_assoc()) {
        $review_data[$option['question_id']]['options'][] = $option;
    }
    $stmt_options->close();
}

$percentage = ($total_questions > 0) ? ($attempt_details['correct_answers'] / $total_questions) * 100 : 0;

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Review: <?php echo htmlspecialchars($attempt_details['test_name']); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Review your answers and learn</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="my-subjects.php">My Subjects</a></li>
                <li class="breadcrumb-item"><a href="view-subject-tests.php?subject_id=<?php echo $attempt_details['subject_id']; ?>">Tests</a></li>
                <li class="breadcrumb-item active">Review</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="widget-list">
            <div class="row">
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body">
                            <h5 class="box-title">Attempt Summary</h5>
                            <div class="row">
                                <div class="col-6 col-md-3 text-center mb-3">
                                    <h6>Score</h6>
                                    <h4><?php echo $attempt_details['correct_answers']; ?> / <?php echo $total_questions; ?></h4>
                                </div>
                                <div class="col-6 col-md-3 text-center mb-3">
                                    <h6>Percentage</h6>
                                    <h4><?php echo number_format($percentage, 2); ?>%</h4>
                                </div>
                                <div class="col-6 col-md-3 text-center mb-3">
                                    <h6>Incorrect</h6>
                                    <h4 class="text-danger"><?php echo $attempt_details['incorrect_answers']; ?></h4>
                                </div>
                                <div class="col-6 col-md-3 text-center mb-3">
                                    <h6>Unanswered</h6>
                                    <h4 class="text-muted"><?php echo $attempt_details['unanswered']; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
        <?php $q_num = $offset + 1; foreach ($review_data as $question): ?>
            <div class="col-md-6 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Question <?php echo $q_num++; ?>
                            <?php if($question['was_student_correct'] === 1): ?>
                                <span class="badge badge-success float-right">Correct</span>
                            <?php elseif($question['was_student_correct'] === 0): ?>
                                <span class="badge badge-danger float-right">Incorrect</span>
                            <?php else: ?>
                                <span class="badge badge-secondary float-right">Unanswered</span>
                            <?php endif; ?>
                        </h5>
                        <p style="font-size: 1.1rem; min-height: 60px;"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
                        
                        <div class="list-group mt-3">
                            <?php if (!empty($question['options'])): ?>
                                <?php foreach ($question['options'] as $option): ?>
                                    <?php
                                    $li_class = '';
                                    $icon = '';
                                    if ($option['is_correct']) {
                                        $li_class = 'list-group-item-success';
                                        $icon = '<i class="fa fa-check-circle text-success mr-2"></i>';
                                    }
                                    if ($option['option_id'] == $question['selected_option_id'] && !$option['is_correct']) {
                                        $li_class = 'list-group-item-danger';
                                        $icon = '<i class="fa fa-times-circle text-danger mr-2"></i>';
                                    }
                                    ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center <?php echo $li_class; ?>">
                                        <span><?php echo $icon; ?><?php echo htmlspecialchars($option['option_text']); ?></span>
                                        <?php if ($option['option_id'] == $question['selected_option_id']): ?>
                                            <span class="badge badge-primary">Your Answer</span>
                                        <?php endif; ?>
                                        <?php if ($option['is_correct']): ?>
                                            <span class="badge badge-success d-none d-sm-inline">Correct Answer</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <?php if(!empty($question['detailed_answer_text']) || !empty($question['detailed_answer_video'])): ?>
                        <div class="mt-4">
                            <p>
                                <a class="btn btn-outline-info btn-sm" data-toggle="collapse" href="#collapseAnswer<?php echo $question['question_id']; ?>" role="button">
                                    Show Detailed Answer
                                </a>
                            </p>
                            <div class="collapse" id="collapseAnswer<?php echo $question['question_id']; ?>">
                                <div class="card card-body">
                                    <?php if(!empty($question['detailed_answer_text'])): ?>
                                        <p><strong>Explanation:</strong></p>
                                        <p><?php echo nl2br(htmlspecialchars($question['detailed_answer_text'])); ?></p>
                                    <?php endif; ?>
                                    <?php if(!empty($question['detailed_answer_video'])): ?>
                                        <p><strong>Video Tutorial:</strong></p>
                                        <a href="<?php echo htmlspecialchars($question['detailed_answer_video']); ?>" target="_blank"><?php echo htmlspecialchars($question['detailed_answer_video']); ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item"><a class="page-link" href="?attempt_id=<?php echo $attempt_id; ?>&page=<?php echo $page - 1; ?>">Previous</a></li>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php if ($i == $page) echo 'active'; ?>"><a class="page-link" href="?attempt_id=<?php echo $attempt_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
                <?php endfor; ?>
                <?php if ($page < $total_pages): ?>
                    <li class="page-item"><a class="page-link" href="?attempt_id=<?php echo $attempt_id; ?>&page=<?php echo $page + 1; ?>">Next</a></li>
                <?php endif; ?>
            </ul>
        </nav>

    </div>
</main>

<?php include 'footer.php'; ?>