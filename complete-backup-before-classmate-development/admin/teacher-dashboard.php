<?php
// admin/teacher-dashboard.php

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

// This page is for Teachers only.
if (!isTeacher()) {
    header("Location: index.php");
    exit();
}

include 'sidebar-institute.php';

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['username'];

// --- Fetch Scoped Analytics Data for the Teacher ---

// Total tests created by this teacher
$stmt_tests = $conn->prepare("SELECT COUNT(*) AS total FROM tests WHERE owner_id = ?");
$stmt_tests->bind_param("i", $teacher_id);
$stmt_tests->execute();
$totalTests = $stmt_tests->get_result()->fetch_assoc()['total'];
$stmt_tests->close();

// Total questions created by this teacher
$stmt_questions = $conn->prepare("SELECT COUNT(*) AS total FROM questions WHERE owner_id = ?");
$stmt_questions->bind_param("i", $teacher_id);
$stmt_questions->execute();
$totalQuestions = $stmt_questions->get_result()->fetch_assoc()['total'];
$stmt_questions->close();

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Teacher Dashboard</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Welcome, <?php echo htmlspecialchars($teacher_name); ?>!</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="teacher-dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Home</li>
            </ol>
        </div>
    </div>

    <div class="widget-list row">
        <div class="widget-holder widget-sm col-md-4 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">My Tests</p><span class="counter-title color-pink"><span class="counter"><?php echo $totalTests; ?></span></span></div><div class="pull-right align-self-center"><a href="test-list.php"><i class="list-icon feather feather-file-text bg-pink"></i></a></div></div></div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-4 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">My Questions</p><span class="counter-title"><span class="counter"><?php echo $totalQuestions; ?></span></span></div><div class="pull-right align-self-center"><a href="question-list.php"><i class="list-icon feather feather-help-circle bg-warning"></i></a></div></div></div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-4 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Quick Actions</p><span class="counter-title"><a href="add-test.php" class="btn btn-sm btn-primary">Create Test</a></span></div><div class="pull-right align-self-center"><i class="list-icon feather feather-plus-square bg-success"></i></div></div></div>
            </div>
        </div>
    </div>
    </main>

<?php include 'footer.php'; ?>