<?php
// admin/questions/view_options.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in view_options.php: " . mysqli_connect_error());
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
$options_data = [];

if ($question_id) {
    // Fetch question details
    $stmt_question = mysqli_prepare($conn, "SELECT question_id, question_text, question_type FROM questions WHERE question_id = ?");
    mysqli_stmt_bind_param($stmt_question, "i", $question_id);
    mysqli_stmt_execute($stmt_question);
    $result_question = mysqli_stmt_get_result($stmt_question);
    $question_data = mysqli_fetch_assoc($result_question);
    mysqli_stmt_close($stmt_question);

    if ($question_data) {
        // Fetch options for the question
        $stmt_options = mysqli_prepare($conn, "SELECT option_id, option_text, is_correct FROM options WHERE question_id = ? ORDER BY option_id");
        mysqli_stmt_bind_param($stmt_options, "i", $question_id);
        mysqli_stmt_execute($stmt_options);
        $result_options = mysqli_stmt_get_result($stmt_options);
        while ($row = mysqli_fetch_assoc($result_options)) {
            $options_data[] = $row;
        }
        mysqli_stmt_close($stmt_options);
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Question Details</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">View Options and Correct Answer</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="question-list.php">Questions</a></li>
                <li class="breadcrumb-item active">View Options</li>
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
                            <p><strong>Type:</strong> <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $question_data['question_type']))); ?></p>
                            
                            <h6 class="box-title mr-t-30">Options:</h6>
                            <ul class="list-unstyled">
                                <?php if (!empty($options_data)): ?>
                                    <?php foreach ($options_data as $option): ?>
                                        <li class="mb-2">
                                            <?php if ($option['is_correct']): ?>
                                                <i class="material-icons list-icon" style="color: green;">check_circle</i>
                                                <span style="font-weight: bold; color: green;"><?php echo htmlspecialchars($option['option_text']); ?></span>
                                                <span style="color: green;">(Correct Answer)</span>
                                            <?php else: ?>
                                                <i class="material-icons list-icon" style="color: red;">cancel</i>
                                                <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>No options found for this question (or not applicable for this type).</li>
                                <?php endif; ?>
                            </ul>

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