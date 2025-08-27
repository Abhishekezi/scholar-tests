<?php
// student/index-student.php
// This is the student dashboard.

// 1. Start the session and include the database connection
session_start();
// Corrected path for db.php from a sibling folder
include 'includes/db.php';
// Include student authentication file
// include_once __DIR__ . '/includes/auth-student.php'; 

// Get the logged-in user's name from the session for the welcome message
$logged_in_username = $_SESSION['name'] ?? 'Student';
$student_id = $_SESSION['user_id'] ?? null;

// Fetch the student's academic board and class names
$student_board_name = 'N/A';
$student_class_name = 'N/A';
if (isset($_SESSION['academic_board'])) {
    $stmt_board = mysqli_prepare($conn, "SELECT board_name FROM academic_boards WHERE board_id = ?");
    mysqli_stmt_bind_param($stmt_board, "i", $_SESSION['academic_board']);
    mysqli_stmt_execute($stmt_board);
    $result_board = mysqli_stmt_get_result($stmt_board);
    $board_row = mysqli_fetch_assoc($result_board);
    $student_board_name = $board_row['board_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_board);
}
if (isset($_SESSION['class'])) {
    $stmt_class = mysqli_prepare($conn, "SELECT class_name FROM classes WHERE class_id = ?");
    mysqli_stmt_bind_param($stmt_class, "i", $_SESSION['class']);
    mysqli_stmt_execute($stmt_class);
    $result_class = mysqli_stmt_get_result($stmt_class);
    $class_row = mysqli_fetch_assoc($result_class);
    $student_class_name = $class_row['class_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_class);
}

// --- CORRECTED: Fetch analytics data for the dashboard using prepared statements ---
$total_notes = 0;
if (isset($_SESSION['class'])) {
    $class_id_session = $_SESSION['class'];
    $stmt_notes = mysqli_prepare($conn, "SELECT COUNT(cn.note_id) AS total_notes FROM chapter_notes cn LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id LEFT JOIN subjects s ON ch.subject_id = s.subject_id WHERE s.class_id = ? AND cn.is_active = 1");
    if ($stmt_notes) {
        mysqli_stmt_bind_param($stmt_notes, "i", $class_id_session);
        mysqli_stmt_execute($stmt_notes);
        $notes_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_notes));
        $total_notes = $notes_data['total_notes'];
        mysqli_stmt_close($stmt_notes);
    }
}

$chapters_completed = 0; // Placeholder for now, would require a separate table for tracking student progress
$tests_given = 0;
if ($student_id) {
    $stmt_tests = mysqli_prepare($conn, "SELECT COUNT(*) AS total_tests FROM attempted_tests WHERE student_id = ?");
    if ($stmt_tests) {
        mysqli_stmt_bind_param($stmt_tests, "i", $student_id);
        mysqli_stmt_execute($stmt_tests);
        $tests_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tests));
        $tests_given = $tests_data['total_tests'];
        mysqli_stmt_close($stmt_tests);
    }
}
// --- END CORRECTED FETCH ---


// 3. Then include the header and sidebar
include_once __DIR__ . '/header1.php';
include_once __DIR__ . '/sidebar-student.php';
?>
               <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Dashboard</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">statistics, charts and events</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a>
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
                                    <p class="text-muted mr-b-5">Progress</p><span class="counter-title color-primary"><span class="counter">0</span>% </span>
                                    <span class="counter-difference text-success"><i class="feather feather-arrow-up"></i> 0%</span>
                                    <div class="mr-t-20"><span data-toggle="sparklines" data-height="15" data-width="70" data-line-color="#1976d2" data-line-width="3" data-spot-radius="1" data-fill-color="rgba(0,0,0,0)" data-spot-color="undefined" data-min-spot-color="undefined"
                                        data-max-spot-color="undefined" data-highlight-line-color="undefined"></span>
                                    </div>
                                </div>
                                <div class="pull-right align-self-center"><i class="list-icon feather feather-user-plus bg-primary"></i>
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
                                    <p class="text-muted mr-b-5">Total Notes</p><span class="counter-title color-info"><span class="counter"><?php echo htmlspecialchars($total_notes); ?></span></span>
                                    <div class="progress" style="width: 70%; position: relative; top: 25px">
                                        <div class="progress-bar bg-info" style="width: 66%" role="progressbar"><span class="sr-only">20% Complete</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="pull-right align-self-center"><i class="list-icon feather feather-award bg-info"></i>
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
                                    <p class="text-muted mr-b-5">Chapters Completed</p><span class="counter-title color-pink"><span class="counter"><?php echo htmlspecialchars($chapters_completed); ?></span></span>
                                    <div style="margin-top: 15px"><span data-toggle="sparklines" data-height="15" data-bar-width="3" data-type="bar" data-chart-range-min="0" data-bar-spacing="3" data-bar-color="#ff6b88"></span>
                                    </div>
                                </div>
                                <div class="pull-right align-self-center"><i class="list-icon feather feather-briefcase bg-pink"></i>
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
                                    <p class="text-muted mr-b-5">No. of Test Given</p><span class="counter-title"><span class="counter"><?php echo htmlspecialchars($tests_given); ?></span></span>
                                    <div class="progress" style="width: 70%; position: relative; top: 25px">
                                        <div class="progress-bar bg-warning" style="width: 66%" role="progressbar"><span class="sr-only">20% Complete</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="pull-right align-self-center"><i class="list-icon feather feather-clock bg-warning"></i>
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
        <?php  include 'footer.php'; ?>