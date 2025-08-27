<?php
// admin/institute-dashboard.php

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

// This page is for Institutes only.
if (!isInstitute()) {
    header("Location: index.php");
    exit();
}

include 'sidebar-institute.php';

$institute_id = $_SESSION['user_id'];
$institute_name = $_SESSION['username'];

// --- Fetch Scoped Analytics Data for the Institute ---

// Total teachers managed by this institute
$stmt_teachers = $conn->prepare("SELECT COUNT(*) AS total FROM users WHERE role = 'teacher' AND institute_id = ?");
$stmt_teachers->bind_param("i", $institute_id);
$stmt_teachers->execute();
$totalTeachers = $stmt_teachers->get_result()->fetch_assoc()['total'];
$stmt_teachers->close();

// Total students created by this institute
$stmt_students = $conn->prepare("SELECT COUNT(*) AS total FROM users WHERE role = 'student' AND created_by_user_id = ?");
$stmt_students->bind_param("i", $institute_id);
$stmt_students->execute();
$totalStudents = $stmt_students->get_result()->fetch_assoc()['total'];
$stmt_students->close();

// Total tests created by this institute
$stmt_tests = $conn->prepare("SELECT COUNT(*) AS total FROM tests WHERE owner_id = ?");
$stmt_tests->bind_param("i", $institute_id);
$stmt_tests->execute();
$totalTests = $stmt_tests->get_result()->fetch_assoc()['total'];
$stmt_tests->close();

// Total questions created by this institute
$stmt_questions = $conn->prepare("SELECT COUNT(*) AS total FROM questions WHERE owner_id = ?");
$stmt_questions->bind_param("i", $institute_id);
$stmt_questions->execute();
$totalQuestions = $stmt_questions->get_result()->fetch_assoc()['total'];
$stmt_questions->close();

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Institute Dashboard</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Welcome, <?php echo htmlspecialchars($institute_name); ?>!</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="institute-dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Home</li>
            </ol>
        </div>
    </div>

    <div class="widget-list row">
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Your Teachers</p><span class="counter-title color-primary"><span class="counter"><?php echo $totalTeachers; ?></span></span></div><div class="pull-right align-self-center"><a href="institute-add-teacher.php"><i class="list-icon feather feather-users bg-primary"></i></a></div></div></div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Your Students</p><span class="counter-title color-info"><span class="counter"><?php echo $totalStudents; ?></span></span></div><div class="pull-right align-self-center"><a href="add-student.php"><i class="list-icon feather feather-user-plus bg-info"></i></a></div></div></div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Your Tests</p><span class="counter-title color-pink"><span class="counter"><?php echo $totalTests; ?></span></span></div><div class="pull-right align-self-center"><a href="test-list.php"><i class="list-icon feather feather-file-text bg-pink"></i></a></div></div></div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body"><div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Your Questions</p><span class="counter-title"><span class="counter"><?php echo $totalQuestions; ?></span></span></div><div class="pull-right align-self-center"><a href="question-list.php"><i class="list-icon feather feather-help-circle bg-warning"></i></a></div></div></div>
            </div>
        </div>
    </div>
    </main>

<?php include 'footer.php'; ?>