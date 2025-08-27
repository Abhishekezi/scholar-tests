<?php
// student/index-student.php
// This is the student dashboard.

// 1. Start the session and include the database connection
session_start();
include 'includes/db.php';
// include 'includes/auth-student.php'; 

// Get the logged-in user's name from the session for the welcome message
$logged_in_username = $_SESSION['name'] ?? 'Student';
$student_id = $_SESSION['user_id'] ?? null;
$class_id_session = $_SESSION['class'] ?? null;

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
if ($class_id_session) {
    $stmt_class = mysqli_prepare($conn, "SELECT class_name FROM classes WHERE class_id = ?");
    mysqli_stmt_bind_param($stmt_class, "i", $class_id_session);
    mysqli_stmt_execute($stmt_class);
    $result_class = mysqli_stmt_get_result($stmt_class);
    $class_row = mysqli_fetch_assoc($result_class);
    $student_class_name = $class_row['class_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_class);
}

// --- Fetch analytics data for the dashboard ---
$total_notes = 0;
if ($class_id_session) {
    $stmt_notes = mysqli_prepare($conn, "SELECT COUNT(cn.note_id) AS total_notes FROM chapter_notes cn LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id LEFT JOIN subjects s ON ch.subject_id = s.subject_id WHERE s.class_id = ? AND cn.is_active = 1");
    if ($stmt_notes) {
        mysqli_stmt_bind_param($stmt_notes, "i", $class_id_session);
        mysqli_stmt_execute($stmt_notes);
        $notes_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_notes));
        $total_notes = $notes_data['total_notes'];
        mysqli_stmt_close($stmt_notes);
    }
}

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

// --- NEW REFINED LOGIC: OVERALL PROGRESS CALCULATION ---
$overall_progress_percentage = 0;
$chapters_completed = 0;
if ($student_id && $class_id_session) {
    // 1. Get the TOTAL number of active chapters for the student's class
    $stmt_total_chapters = mysqli_prepare($conn, "SELECT COUNT(c.chapter_id) as total_chapters FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
    mysqli_stmt_bind_param($stmt_total_chapters, "i", $class_id_session);
    mysqli_stmt_execute($stmt_total_chapters);
    $total_chapters_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total_chapters))['total_chapters'] ?? 0;
    mysqli_stmt_close($stmt_total_chapters);

    if ($total_chapters_count > 0) {
        // 2. Calculate the "weight" of each chapter
        $chapter_weight = 100 / $total_chapters_count;
        $total_progress_contribution = 0;

        // 3. Get all active chapters for the student's class
        $stmt_all_chapters = mysqli_prepare($conn, "SELECT c.chapter_id FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
        mysqli_stmt_bind_param($stmt_all_chapters, "i", $class_id_session);
        mysqli_stmt_execute($stmt_all_chapters);
        $result_all_chapters = mysqli_stmt_get_result($stmt_all_chapters);
        
        while ($chapter = mysqli_fetch_assoc($result_all_chapters)) {
            $chapter_id = $chapter['chapter_id'];

            // 4. For each chapter, get total questions
            $stmt_total_q = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM questions WHERE chapter_id = ? AND is_active = 1");
            mysqli_stmt_bind_param($stmt_total_q, "i", $chapter_id);
            mysqli_stmt_execute($stmt_total_q);
            $total_questions = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total_q))['total'] ?? 0;
            mysqli_stmt_close($stmt_total_q);

            if ($total_questions > 0) {
                // 5. Get student's correctly answered questions for this chapter
                $stmt_correct_q = mysqli_prepare($conn, "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                mysqli_stmt_bind_param($stmt_correct_q, "ii", $student_id, $chapter_id);
                mysqli_stmt_execute($stmt_correct_q);
                $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_correct_q))['correct_count'] ?? 0;
                mysqli_stmt_close($stmt_correct_q);
                
                // 6. Calculate progress percentage for THIS chapter
                $chapter_progress_percentage = ($correct_count / $total_questions) * 100;

                // 7. Add this chapter's weighted contribution to the total
                $total_progress_contribution += $chapter_weight * ($chapter_progress_percentage / 100);

                if ($chapter_progress_percentage >= 100) {
                    $chapters_completed++;
                }
            }
        }
        mysqli_stmt_close($stmt_all_chapters);
        $overall_progress_percentage = $total_progress_contribution;
    }
}
// --- END REFINED PROGRESS CALCULATION ---


// Include the header and sidebar
include_once __DIR__ . '/header1.php';
include_once __DIR__ . '/sidebar-student.php';
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Dashboard</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Your statistics and progress</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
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
                            <p class="text-muted mr-b-5">Overall Progress</p>
                            <span class="counter-title color-primary"><span class="counter"><?php echo round($overall_progress_percentage); ?></span>% </span>
                        </div>
                        <div class="pull-right align-self-center"><i class="list-icon feather feather-trending-up bg-primary"></i>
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
                            <p class="text-muted mr-b-5">Total Notes</p>
                            <span class="counter-title color-info"><span class="counter"><?php echo htmlspecialchars($total_notes); ?></span></span>
                        </div>
                        <div class="pull-right align-self-center"><i class="list-icon feather feather-file-text bg-info"></i>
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
                            <p class="text-muted mr-b-5">Chapters Completed</p>
                            <span class="counter-title color-pink"><span class="counter"><?php echo htmlspecialchars($chapters_completed); ?></span></span>
                        </div>
                        <div class="pull-right align-self-center"><i class="list-icon feather feather-check-square bg-pink"></i>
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
                            <p class="text-muted mr-b-5">No. of Test Given</p>
                            <span class="counter-title"><span class="counter"><?php echo htmlspecialchars($tests_given); ?></span></span>
                        </div>
                        <div class="pull-right align-self-center"><i class="list-icon feather feather-edit-2 bg-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    <hr>
</main>
<?php include 'footer.php'; ?>