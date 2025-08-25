<?php
// student/index-student.php
// This is the student dashboard.

// 1. Start the session and include the database connection
session_start();
include 'includes/db.php';
// This include should contain the log_student_activity function if you created it
include 'includes/functions.php'; 
// include 'includes/auth-student.php'; 

// Get the logged-in user's name from the session for the welcome message
$logged_in_username = $_SESSION['name'] ?? 'Student';
$student_id = $_SESSION['user_id'] ?? null;
$class_id_session = $_SESSION['class'] ?? null;

// --- NEW: FETCH LATEST ACTIVITY ---
$last_activity = null;
if ($student_id) {
    $stmt_activity = mysqli_prepare($conn, "SELECT activity_type, context_name, activity_url FROM student_activity_log WHERE student_id = ? ORDER BY activity_timestamp DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_activity, "i", $student_id);
    mysqli_stmt_execute($stmt_activity);
    $result_activity = mysqli_stmt_get_result($stmt_activity);
    $last_activity = mysqli_fetch_assoc($result_activity);
    mysqli_stmt_close($stmt_activity);
}
// --- END NEW LOGIC ---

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

// --- REFINED LOGIC: OVERALL PROGRESS CALCULATION (RESTORED) ---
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
        $chapter_weight = 100 / $total_chapters_count;
        $total_progress_contribution = 0;

        $stmt_all_chapters = mysqli_prepare($conn, "SELECT c.chapter_id FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
        mysqli_stmt_bind_param($stmt_all_chapters, "i", $class_id_session);
        mysqli_stmt_execute($stmt_all_chapters);
        $result_all_chapters = mysqli_stmt_get_result($stmt_all_chapters);
        
        while ($chapter = mysqli_fetch_assoc($result_all_chapters)) {
            $chapter_id = $chapter['chapter_id'];
            $stmt_total_q = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM questions WHERE chapter_id = ? AND is_active = 1");
            mysqli_stmt_bind_param($stmt_total_q, "i", $chapter_id);
            mysqli_stmt_execute($stmt_total_q);
            $total_questions = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total_q))['total'] ?? 0;
            mysqli_stmt_close($stmt_total_q);

            if ($total_questions > 0) {
                $stmt_correct_q = mysqli_prepare($conn, "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                mysqli_stmt_bind_param($stmt_correct_q, "ii", $student_id, $chapter_id);
                mysqli_stmt_execute($stmt_correct_q);
                $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_correct_q))['correct_count'] ?? 0;
                mysqli_stmt_close($stmt_correct_q);
                
                $chapter_progress_percentage = ($correct_count / $total_questions) * 100;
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
// --- END PROGRESS CALCULATION ---

// --- NEW: Competitive Exams Box Data ---
$saved_exams_count = 0;
if ($student_id) {
    $stmt_comp_exams = mysqli_prepare($conn, "SELECT COUNT(*) AS total_saved FROM student_competitive_exams WHERE student_id = ?");
    if($stmt_comp_exams) {
        mysqli_stmt_bind_param($stmt_comp_exams, "i", $student_id);
        mysqli_stmt_execute($stmt_comp_exams);
        $saved_exams_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_comp_exams));
        $saved_exams_count = $saved_exams_data['total_saved'] ?? 0;
        mysqli_stmt_close($stmt_comp_exams);
    }
}
// --- END Competitive Exams Box Data ---

// --- Practice Box Data ---
$last_practice = null;
if ($student_id) {
    $stmt_last_practice = mysqli_prepare($conn, "SELECT spa.chapter_id, c.chapter_name FROM student_practice_attempts spa JOIN chapters c ON spa.chapter_id = c.chapter_id WHERE spa.student_id = ? ORDER BY spa.start_time DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_last_practice, "i", $student_id);
    mysqli_stmt_execute($stmt_last_practice);
    $result_last_practice = mysqli_stmt_get_result($stmt_last_practice);
    $last_practice = mysqli_fetch_assoc($result_last_practice);
    mysqli_stmt_close($stmt_last_practice);
}

// --- Test Box Data ---
$last_test = null;
if ($student_id) {
    $stmt_last_test = mysqli_prepare($conn, "SELECT at.test_id, t.test_name FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id WHERE at.student_id = ? ORDER BY at.start_time DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_last_test, "i", $student_id);
    mysqli_stmt_execute($stmt_last_test);
    $result_last_test = mysqli_stmt_get_result($stmt_last_test);
    $last_test = mysqli_fetch_assoc($result_last_test);
    mysqli_stmt_close($stmt_last_test);
}

$latest_test = null;
if ($class_id_session) {
    $stmt_latest_test = mysqli_prepare($conn, "SELECT test_id, test_name FROM tests WHERE class_id = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_latest_test, "i", $class_id_session);
    mysqli_stmt_execute($stmt_latest_test);
    $result_latest_test = mysqli_stmt_get_result($stmt_latest_test);
    $latest_test = mysqli_fetch_assoc($result_latest_test);
    mysqli_stmt_close($stmt_latest_test);
}


// Fetch subjects for the student's class
$subjects = [];
if ($class_id_session) {
    $stmt_subjects = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE class_id = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt_subjects, "i", $class_id_session);
    mysqli_stmt_execute($stmt_subjects);
    $result_subjects = mysqli_stmt_get_result($stmt_subjects);
    while ($row = mysqli_fetch_assoc($result_subjects)) {
        $subjects[] = get_subject_stats($conn, $row['subject_id'], $student_id, $class_id_session);
    }
    mysqli_stmt_close($stmt_subjects);
}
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
        </div>

    <div class="row">

        <div class="col-lg-8">
            <h5>Your Subjects</h5>
            <div class="row">
                <?php if (!empty($subjects)): ?>
                    <?php foreach ($subjects as $subject): ?>
                    <div class="col-md-6 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body">
                                <h5 class="box-title"><?php echo htmlspecialchars($subject['subject_name']); ?></h5>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="mb-1">Chapters: <?php echo $subject['total_chapters']; ?></p>
                                        <p class="mb-1">Notes: <?php echo $subject['total_notes']; ?></p>
                                        <p class="mb-1">Videos: <?php echo $subject['total_videos']; ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="mb-1">Progress: <?php echo round($subject['progress']); ?>%</p>
                                        <p class="mb-1">Performance: <?php echo round($subject['performance']); ?>%</p>
                                    </div>
                                </div>
                                <a href="<?php echo htmlspecialchars($subject['continue_url']); ?>" class="btn btn-primary btn-sm mt-2">Continue</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <p>No subjects have been assigned to your class yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Practice Zone</h5>
                        <?php if ($last_practice): ?>
                            <p>Last: <strong><?php echo htmlspecialchars($last_practice['chapter_name']); ?></strong></p>
                            <a href="start-practice.php?chapter_id=<?php echo $last_practice['chapter_id']; ?>" class="btn btn-info btn-sm">Continue Practice</a>
                            <a href="#" class="btn btn-secondary btn-sm">Next Chapter</a>
                        <?php else: ?>
                            <p>You haven't practiced any chapters yet.</p>
                            <a href="subjects.php" class="btn btn-primary btn-sm">Start Practicing</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Test Center</h5>
                         <?php if ($last_test): ?>
                            <p>Last Attempted: <strong><?php echo htmlspecialchars($last_test['test_name']); ?></strong></p>
                            <a href="view-result.php?test_id=<?php echo $last_test['test_id']; ?>" class="btn btn-info btn-sm">View Result</a>
                         <?php endif; ?>
                         <?php if ($latest_test): ?>
                             <p class="mt-2">New Test: <strong><?php echo htmlspecialchars($latest_test['test_name']); ?></strong></p>
                             <a href="start-test.php?test_id=<?php echo $latest_test['test_id']; ?>" class="btn btn-success btn-sm">Start New Test</a>
                         <?php endif; ?>
                         <?php if (!$last_test && !$latest_test): ?>
                            <p>No tests available for your class yet.</p>
                         <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Competitive Exams</h5>
                        <?php if ($saved_exams_count > 0): ?>
                            <p>You have selected <strong><?php echo $saved_exams_count; ?></strong> exams.</p>
                            <a href="manage-my-exams.php" class="btn btn-primary btn-sm">Manage My Exams</a>
                            <a href="view-competitive-exams.php" class="btn btn-secondary btn-sm">Discover More</a>
                        <?php else: ?>
                            <p>You haven't selected any exams yet.</p>
                            <a href="view-competitive-exams.php" class="btn btn-success btn-sm">Discover Exams</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Overall Stats</h5>
                         <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">Overall Progress</p>
                                <span class="counter-title color-primary"><span class="counter"><?php echo round($overall_progress_percentage); ?></span>%</span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-trending-up bg-primary"></i></div>
                        </div>
                        <hr class="my-2">
                        <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">Chapters Completed</p>
                                <span class="counter-title color-pink"><span class="counter"><?php echo htmlspecialchars($chapters_completed); ?></span></span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-check-square bg-pink"></i></div>
                        </div>
                        <hr class="my-2">
                        <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">No. of Tests Given</p>
                                <span class="counter-title"><span class="counter"><?php echo htmlspecialchars($tests_given); ?></span></span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-edit-2 bg-warning"></i></div>
                        </div>
                    </div>
                </div>
            </div>

        </div> 
    </div> 
</main>
<?php include 'footer.php'; ?>