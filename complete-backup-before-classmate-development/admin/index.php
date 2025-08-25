<?php
// admin/index.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- NEW: ROLE-BASED REDIRECTION ---
// This block will redirect Institutes and Teachers to their own dashboards.
// Super Admins and Sub Admins will continue on to view the main dashboard.
if (isInstitute()) {
    header("Location: institute-dashboard.php");
    exit();
}
if (isTeacher()) {
    header("Location: teacher-dashboard.php");
    exit();
}
// --- END REDIRECTION ---
// 3. Then include the header, which contains the HTML <head> and opening <body>/main-layout-wrapper
include 'header.php';

// 4. Include the sidebar, which opens the .content-area div
//include 'sidebar.php';
// In admin/index.php, after the 'auth.php' include

if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in index.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// --- Fetch all dashboard analytics data ---
$totalStudents = 0;
$resultStudents = mysqli_query($conn, "SELECT COUNT(*) AS total_students FROM users WHERE role = 'student'");
if ($resultStudents) {
    $dataStudents = mysqli_fetch_assoc($resultStudents);
    $totalStudents = $dataStudents['total_students'];
}

$totalBoards = 0;
$resultBoards = mysqli_query($conn, "SELECT COUNT(*) AS total_boards FROM academic_boards WHERE is_active = 1");
if ($resultBoards) {
    $dataBoards = mysqli_fetch_assoc($resultBoards);
    $totalBoards = $dataBoards['total_boards'];
}

$totalSubjects = 0;
$resultSubjects = mysqli_query($conn, "SELECT COUNT(*) AS total_subjects FROM subjects WHERE is_active = 1");
if ($resultSubjects) {
    $dataSubjects = mysqli_fetch_assoc($resultSubjects);
    $totalSubjects = $dataSubjects['total_subjects'];
}

$totalQuestions = 0;
$resultQuestions = mysqli_query($conn, "SELECT COUNT(*) AS total_questions FROM questions WHERE is_active = 1");
if ($resultQuestions) {
    $dataQuestions = mysqli_fetch_assoc($resultQuestions);
    $totalQuestions = $dataQuestions['total_questions'];
}

// NEW: Fetch total classes and total tests
$totalClasses = 0;
$resultClasses = mysqli_query($conn, "SELECT COUNT(*) AS total_classes FROM classes WHERE is_active = 1");
if ($resultClasses) {
    $dataClasses = mysqli_fetch_assoc($resultClasses);
    $totalClasses = $dataClasses['total_classes'];
}

$totalTests = 0;
$resultTests = mysqli_query($conn, "SELECT COUNT(*) AS total_tests FROM tests WHERE is_active = 1");
if ($resultTests) {
    $dataTests = mysqli_fetch_assoc($resultTests);
    $totalTests = $dataTests['total_tests'];
}
// --- END FETCH ---

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Dashboard</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">(<?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>)</p>
			<p class="page-title-description mr-0 d-none d-md-inline-block">statistics, charts and events</p>

        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a>
                </li>
                <li class="breadcrumb-item active">Home</li>
            </ol>
        </div>
        </div>
    <div class="widget-list row">
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Total Students</p><span class="counter-title color-primary">
                                <span class="counter"><?php echo htmlspecialchars($totalStudents); ?></span>
                            </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-student.php"><i class="list-icon feather feather-user-plus bg-primary"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Academic Boards</p><span class="counter-title color-info">
                                <span class="counter"><?php echo htmlspecialchars($totalBoards); ?></span>
                            </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-board.php"><i class="list-icon feather feather-award bg-info"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Total Subjects</p><span class="counter-title color-pink">&nbsp;<span class="counter"><?php echo htmlspecialchars($totalSubjects); ?></span> </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-subject.php"><i class="list-icon feather feather-briefcase bg-pink"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Total Questions</p><span class="counter-title"><span class="counter"><?php echo htmlspecialchars($totalQuestions); ?></span> </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-question.php"><i class="list-icon feather feather-clock bg-warning"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Total Classes</p><span class="counter-title color-blue">
                                <span class="counter"><?php echo htmlspecialchars($totalClasses); ?></span>
                            </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-class.php"><i class="list-icon feather feather-award bg-info"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-sm col-md-3 widget-full-height">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="counter-w-info media">
                        <div class="media-body">
                            <p class="text-muted mr-b-5">Total Tests</p><span class="counter-title color-red">
                                <span class="counter"><?php echo htmlspecialchars($totalTests); ?></span>
                            </span>
                        </div>
                        <div class="pull-right align-self-center">
                            <a href="add-test.php"><i class="list-icon feather feather-file-text bg-red"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-full-height widget-flex col-lg-6">
            <div class="widget-bg">
                <div class="widget-heading">
                    <h5 class="widget-title">New Users</h5>
                    <div class="widget-graph-info">
                        <div class="dropdown"><a href="javascript:void(0)" class="dropdown-toggle text-muted fs-16" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
                            <div class="dropdown-menu dropdown-menu-right"><a class="dropdown-item" href="#">Action</a>  <a class="dropdown-item" href="#">Another action</a>  <a class="dropdown-item" href="#">Something else here</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="widget-body">
                    <div class="mr-t-10 flex-1">
                        <div style="max-height: 270px; height: 270px">
                            <canvas id="chartJsNewUsers" style="height:100%"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="widget-holder widget-full-height widget-no-padding widget-flex col-lg-6 radius-5">
            <div class="widget-bg">
                <div class="widget-body">
                    <div class="row flex-1">
                        <div class="col-sm-9 pd-30">
                            <h6 class="mt-0 mb-4 text-uppercase fs-14 fw-bold">Total Visitors</h6>
                            <div class="" style="height: 200px">
                                <canvas id="chartJsBarDashboard"></canvas>
                            </div>
                        </div>
                        <div class="col-sm-3 p-0 text-inverse d-flex flex-column align-items-stretch" style="background: linear-gradient(#63a3e2,#1975d1)">
                            <div class="text-center pd-30 flex-1 d-flex flex-column justify-content-center">
                                <h3 class="mt-0 mb-1"><span class="counter">830</span></h3>
                                <h6 class="text-muted headings-font-family my-0 text-uppercase fs-11 fw-bold lh-16 d-block">Visitors Today</h6>
                            </div>
                            <hr class="light my-0 w-100">
                            <div class="text-center pd-30 flex-1 d-flex flex-column justify-content-center">
                                <h3 class="mt-0 mb-1"><span class="counter">9750</span></h3>
                                <h6 class="text-muted headings-font-family my-0 text-uppercase fs-11 fw-bold lh-16 d-block">Visitors This Week</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <hr>
    <hr>
    <hr>
</main>
<?php include 'footer.php'; ?>