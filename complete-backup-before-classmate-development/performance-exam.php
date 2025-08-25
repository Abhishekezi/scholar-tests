<?php
// student/performance-exam.php
// Displays the exam-wise test performance for a SINGLE competitive exam.

session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

$student_id = $_SESSION['user_id'];
$exam_id = $_GET['exam_id'] ?? null;

// This page requires an exam_id to function.
if (!$exam_id) {
    $_SESSION['error_message'] = "No competitive exam specified.";
    header("Location: manage-my-exams.php");
    exit();
}

// =================================================================================
// CORE PERFORMANCE CALCULATION FUNCTIONS (Adapted for Competitive Exams)
// =================================================================================

/**
 * Calculates the average performance across all individual subject tests within a competitive exam.
 * It considers only the latest attempt for each subject.
 */
function get_exam_subject_performance_avg($conn, $student_id, $exam_id) {
    // First, find the total number of subjects linked to this exam.
    $stmt_total = $conn->prepare("SELECT COUNT(subject_id) as total_subjects FROM subjects WHERE exam_id = ? AND is_active = 1");
    $stmt_total->bind_param("i", $exam_id);
    $stmt_total->execute();
    $total_subjects = $stmt_total->get_result()->fetch_assoc()['total_subjects'];
    $stmt_total->close();

    if ($total_subjects == 0) return 0;

    // Get the percentage score from the latest attempt for each subject within the exam.
    // 'competitive_chapter' is assumed to be the test type for a single subject within an exam.
    $sql_scores = "SELECT (at.score / at.total_questions) * 100 as percentage_score
                   FROM attempted_tests at
                   JOIN (
                       SELECT t.subject_id, MAX(at.attempt_id) as latest_attempt_id
                       FROM attempted_tests at
                       JOIN tests t ON at.test_id = t.test_id
                       WHERE at.student_id = ? AND t.exam_id = ? AND t.test_type = 'competitive_chapter'
                       GROUP BY t.subject_id
                   ) latest_attempts ON at.attempt_id = latest_attempts.latest_attempt_id";
    
    $stmt_scores = $conn->prepare($sql_scores);
    $stmt_scores->bind_param("ii", $student_id, $exam_id);
    $stmt_scores->execute();
    $result_scores = $stmt_scores->get_result();
    
    $total_percentage_sum = 0;
    while ($row = $result_scores->fetch_assoc()) {
        $total_percentage_sum += $row['percentage_score'];
    }
    $stmt_scores->close();

    // Average the scores across all subjects for the exam.
    return $total_percentage_sum / $total_subjects;
}

/**
 * Gets the performance from the single latest attempt on a full mock test for the competitive exam.
 */
function get_full_exam_performance($conn, $student_id, $exam_id) {
    // 'competitive_exam' is assumed to be the test type for a full mock test.
    $sql = "SELECT (at.score / at.total_questions) * 100 as percentage_score
            FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id
            WHERE at.student_id = ? AND t.exam_id = ? AND t.test_type = 'competitive_exam'
            ORDER BY at.attempt_id DESC LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $student_id, $exam_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['percentage_score'];
    }
    return null; // Return null if no full exam test has been attempted.
}

// =================================================================================
// DATA FETCHING FOR THIS SPECIFIC EXAM
// =================================================================================

$exam_details = null;
$stmt_exam = $conn->prepare("SELECT exam_name FROM competitive_exams WHERE exam_id = ?");
$stmt_exam->bind_param("i", $exam_id);
$stmt_exam->execute();
$exam_details = $stmt_exam->get_result()->fetch_assoc();
$stmt_exam->close();

if (!$exam_details) {
    $_SESSION['error_message'] = "Competitive exam not found.";
    header("Location: manage-my-exams.php");
    exit();
}

// Calculate the performance scores for this exam
$subject_perf_avg = get_exam_subject_performance_avg($conn, $student_id, $exam_id);
$full_exam_perf = get_full_exam_performance($conn, $student_id, $exam_id);

// Calculate the final performance. If a full exam is taken, it's an average; otherwise, it's just the subject average.
$final_performance = 0;
if ($full_exam_perf !== null) {
    $final_performance = ($subject_perf_avg + $full_exam_perf) / 2;
} else {
    $final_performance = $subject_perf_avg;
}


include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Performance: <?php echo htmlspecialchars($exam_details['exam_name']); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Your test performance analysis for this exam</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="manage-my-exams.php">My Exams</a></li>
                <li class="breadcrumb-item active">Performance</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-8 offset-md-2 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Overall Performance for <?php echo htmlspecialchars($exam_details['exam_name']); ?></h5>
                        <div class="text-center my-4">
                            <h1 style="font-size: 4rem;"><?php echo round($final_performance); ?><small>%</small></h1>
                        </div>
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo round($final_performance); ?>%;" 
                                 aria-valuenow="<?php echo round($final_performance); ?>" 
                                 aria-valuemin="0" aria-valuemax="100">
                                <strong><?php echo round($final_performance); ?>%</strong>
                            </div>
                        </div>
                        <hr>
                        <div class="row mt-4 text-center">
                            <div class="col-md-6">
                                <h6>Subject Tests Average</h6>
                                <h4><?php echo round($subject_perf_avg); ?>%</h4>
                                <small class="text-muted">Based on your latest attempt in each subject of the exam.</small>
                            </div>
                            <div class="col-md-6">
                                <h6>Full Exam Test Score</h6>
                                <?php if ($full_exam_perf !== null): ?>
                                    <h4><?php echo round($full_exam_perf); ?>%</h4>
                                    <small class="text-muted">Your latest attempt on the full mock test.</small>
                                <?php else: ?>
                                    <h4>N/A</h4>
                                    <small class="text-muted">You have not attempted a full mock test for this exam yet.</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<style>
.progress-bar {
    color: white;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
    font-weight: 500;
    font-size: 16px;
}
</style>
<?php include 'footer.php'; ?>