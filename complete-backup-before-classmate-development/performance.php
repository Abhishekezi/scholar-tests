<?php
// student/performance.php
// Displays the subject-wise test performance for a SINGLE subject.

session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

$student_id = $_SESSION['user_id'];
$subject_id = $_GET['subject_id'] ?? null;

// This page requires a subject_id to function.
if (!$subject_id) {
    $_SESSION['error_message'] = "No subject specified.";
    header("Location: index-student.php");
    exit();
}

// =================================================================================
// CORE PERFORMANCE CALCULATION FUNCTIONS (Same as before)
// =================================================================================

function get_chapter_performance($conn, $student_id, $subject_id) {
    $stmt_total = $conn->prepare("SELECT COUNT(chapter_id) as total_chapters FROM chapters WHERE subject_id = ? AND is_active = 1");
    $stmt_total->bind_param("i", $subject_id);
    $stmt_total->execute();
    $total_chapters = $stmt_total->get_result()->fetch_assoc()['total_chapters'];
    $stmt_total->close();

    if ($total_chapters == 0) return 0;

    $sql_scores = "SELECT (at.score / at.total_questions) * 100 as percentage_score
                   FROM attempted_tests at
                   JOIN (
                       SELECT t.chapter_id, MAX(at.attempt_id) as latest_attempt_id
                       FROM attempted_tests at
                       JOIN tests t ON at.test_id = t.test_id
                       WHERE at.student_id = ? AND t.subject_id = ? AND t.test_type = 'academic_chapter'
                       GROUP BY t.chapter_id
                   ) latest_attempts ON at.attempt_id = latest_attempts.latest_attempt_id";
    
    $stmt_scores = $conn->prepare($sql_scores);
    $stmt_scores->bind_param("ii", $student_id, $subject_id);
    $stmt_scores->execute();
    $result_scores = $stmt_scores->get_result();
    
    $total_percentage_sum = 0;
    while ($row = $result_scores->fetch_assoc()) {
        $total_percentage_sum += $row['percentage_score'];
    }
    $stmt_scores->close();

    return $total_percentage_sum / $total_chapters;
}

function get_subject_performance($conn, $student_id, $subject_id) {
    $sql = "SELECT (at.score / at.total_questions) * 100 as percentage_score
            FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id
            WHERE at.student_id = ? AND t.subject_id = ? AND t.test_type = 'academic_subject'
            ORDER BY at.attempt_id DESC LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $student_id, $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['percentage_score'];
    }
    return null;
}

// =================================================================================
// DATA FETCHING FOR THIS SPECIFIC SUBJECT
// =================================================================================

$subject_details = null;
$stmt_subject = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_id = ?");
$stmt_subject->bind_param("i", $subject_id);
$stmt_subject->execute();
$subject_details = $stmt_subject->get_result()->fetch_assoc();
$stmt_subject->close();

if (!$subject_details) {
    $_SESSION['error_message'] = "Subject not found.";
    header("Location: index-student.php");
    exit();
}

// Calculate the performance scores for this subject
$chapter_perf = get_chapter_performance($conn, $student_id, $subject_id);
$subject_perf = get_subject_performance($conn, $student_id, $subject_id);

// Calculate the final performance based on your logic
$final_performance = 0;
if ($subject_perf !== null) {
    $final_performance = ($chapter_perf + $subject_perf) / 2;
} else {
    $final_performance = $chapter_perf;
}


include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Performance: <?php echo htmlspecialchars($subject_details['subject_name']); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Your test performance analysis</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="subjects.php">My Subjects</a></li>
                <li class="breadcrumb-item active">Performance</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-8 offset-md-2 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Overall Performance for <?php echo htmlspecialchars($subject_details['subject_name']); ?></h5>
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
                                <h6>Chapter Tests Average</h6>
                                <h4><?php echo round($chapter_perf); ?>%</h4>
                                <small class="text-muted">Based on your latest attempt in each chapter.</small>
                            </div>
                            <div class="col-md-6">
                                <h6>Subject Test Score</h6>
                                <?php if ($subject_perf !== null): ?>
                                    <h4><?php echo round($subject_perf); ?>%</h4>
                                    <small class="text-muted">Your latest attempt on the full subject test.</small>
                                <?php else: ?>
                                    <h4>N/A</h4>
                                    <small class="text-muted">You have not attempted a subject-wide test yet.</small>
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