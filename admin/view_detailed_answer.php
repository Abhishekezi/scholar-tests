<?php
// admin/questions/view_detailed_answer.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in view_detailed_answer.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// Ensure user is logged in and is an admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
}

$question_id = $_GET['id'] ?? null;
$question_data = null;
$detailed_answer_data = null;

if ($question_id) {
    // Fetch question text for context
    $stmt_question = mysqli_prepare($conn, "SELECT question_id, question_text FROM questions WHERE question_id = ?");
    mysqli_stmt_bind_param($stmt_question, "i", $question_id);
    mysqli_stmt_execute($stmt_question);
    $result_question = mysqli_stmt_get_result($stmt_question);
    $question_data = mysqli_fetch_assoc($result_question);
    mysqli_stmt_close($stmt_question);

    if ($question_data) {
        // Fetch detailed answer
        $stmt_detailed_answer = mysqli_prepare($conn, "SELECT answer_text, video_url FROM detailed_answers WHERE question_id = ?");
        mysqli_stmt_bind_param($stmt_detailed_answer, "i", $question_id);
        mysqli_stmt_execute($stmt_detailed_answer);
        $result_detailed_answer = mysqli_stmt_get_result($stmt_detailed_answer);
        $detailed_answer_data = mysqli_fetch_assoc($result_detailed_answer);
        mysqli_stmt_close($stmt_detailed_answer);
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Question Details</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">View Detailed Answer and Video</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="question-list.php">Questions</a></li>
                <li class="breadcrumb-item active">View Details</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <?php if ($question_data): ?>
                            <h5 class="box-title mr-b-20">Question: <?php echo htmlspecialchars($question_data['question_text']); ?></h5>
                            
                            <?php if ($detailed_answer_data): ?>
                                <h6 class="box-title mr-t-30">Detailed Answer:</h6>
                                <p><?php echo nl2br(htmlspecialchars($detailed_answer_data['answer_text'] ?? 'No detailed answer text provided.')); ?></p>
                                
                                <?php if (!empty($detailed_answer_data['video_url'])): ?>
                                    <h6 class="box-title mr-t-30">Explanation Video:</h6>
                                    <p><a href="<?php echo htmlspecialchars($detailed_answer_data['video_url']); ?>" target="_blank" class="btn btn-info btn-sm">Watch Video Explanation <i class="feather feather-external-link"></i></a></p>
                                    <?php else: ?>
                                    <p class="text-muted">No video explanation provided.</p>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="message info">No detailed answer or video explanation found for this question.</div>
                            <?php endif; ?>

                            <div class="form-actions mr-t-30">
                                <a href="question-list.php" class="btn btn-outline-default btn-rounded">Back to Questions List</a>
                            </div>

                        <?php else: ?>
                            <div class="message error">Question details not found.</div>
                            <div class="form-actions mr-t-30">
                                <a href="question-list.php" class="btn btn-outline-default btn-rounded">Back to Questions List</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// 5. Finally, include the footer
include 'footer.php';
?>