<?php
// student/view-subject-tests.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include 'includes/functions.php';

$student_id = $_SESSION['user_id'];
$subject_id = $_GET['subject_id'] ?? null;

if (!$subject_id) {
    $_SESSION['error_message'] = "No subject specified.";
    header("Location: index-student.php");
    exit();
}

// Fetch subject details for the page title. This will fix the incorrect name issue.
$stmt_subject = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_id = ? AND is_active = 1");
$stmt_subject->bind_param("i", $subject_id);
$stmt_subject->execute();
$subject_result = $stmt_subject->get_result();
$subject = $subject_result->fetch_assoc();
$stmt_subject->close();

if (!$subject) {
    $_SESSION['error_message'] = "Subject not found or is inactive.";
    header("Location: index-student.php");
    exit();
}
$subject_name = $subject['subject_name'];

// --- Pagination Logic ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 5;
$offset = ($page - 1) * $items_per_page;

// Get total number of tests for pagination
$stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM tests WHERE subject_id = ? AND is_active = 1");
$stmt_count->bind_param("i", $subject_id);
$stmt_count->execute();
$total_tests = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_tests / $items_per_page);
$stmt_count->close();
// --- End Pagination Logic ---


// Fetch paginated active tests for this subject
$stmt_tests = $conn->prepare("
    SELECT t.test_id, t.test_name, t.duration_minutes
    FROM tests t
    WHERE t.subject_id = ? AND t.is_active = 1
    ORDER BY t.created_at ASC
    LIMIT ? OFFSET ?
");
$stmt_tests->bind_param("iii", $subject_id, $items_per_page, $offset);
$stmt_tests->execute();
$tests_result = $stmt_tests->get_result();

$tests_with_stats = [];
while ($test = $tests_result->fetch_assoc()) {
    // For each test, fetch all completed attempts by the student
    $stmt_attempts = $conn->prepare("
        SELECT attempt_id, score, total_questions, correct_answers, incorrect_answers
        FROM attempted_tests
        WHERE student_id = ? AND test_id = ? AND is_completed = 1
        ORDER BY start_time DESC
    ");
    $stmt_attempts->bind_param("ii", $student_id, $test['test_id']);
    $stmt_attempts->execute();
    $attempts_result = $stmt_attempts->get_result();
    
    $attempts = [];
    $total_percentage = 0;
    while ($attempt = $attempts_result->fetch_assoc()) {
        $percentage = ($attempt['total_questions'] > 0) 
                      ? ($attempt['correct_answers'] / $attempt['total_questions']) * 100 
                      : 0;
        $attempt['percentage'] = $percentage;
        $total_percentage += $percentage;
        $attempts[] = $attempt;
    }
    
    $test['attempts'] = $attempts;
    $test['attempt_count'] = count($attempts);
    $test['average_percentage'] = ($test['attempt_count'] > 0) ? $total_percentage / $test['attempt_count'] : 0;
    
    $tests_with_stats[] = $test;
    $stmt_attempts->close();
}
$stmt_tests->close();

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Tests for <?php echo htmlspecialchars($subject_name); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Review your performance and attempt tests</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="my-subjects.php">My Subjects</a></li>
                <li class="breadcrumb-item active">Tests</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="widget-list">
            <div class="row">
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body">
                            <h5 class="box-title">Available Tests</h5>
                            <?php if (!empty($tests_with_stats)): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Test Details</th>
                                                <th class="text-center">Attempts</th>
                                                <th class="text-center">Last Score</th>
                                                <th class="text-center">Wrong Answers</th>
                                                <th class="text-center">Average Score</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tests_with_stats as $test): ?>
                                                <?php $latest_attempt = $test['attempts'][0] ?? null; ?>
                                                <tr>
                                                    <td class="align-middle">
                                                        <strong><?php echo htmlspecialchars($test['test_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo $test['duration_minutes']; ?> Minutes</small>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <span class="badge badge-info" style="font-size: 14px;"><?php echo $test['attempt_count']; ?></span>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <?php if ($latest_attempt): ?>
                                                            <span class="font-weight-bold"><?php echo number_format($latest_attempt['percentage'], 2); ?>%</span>
                                                        <?php else: ?>
                                                            <span class="text-muted">N/A</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <?php if ($latest_attempt && $latest_attempt['incorrect_answers'] > 0): ?>
                                                            <a href="review-attempt.php?attempt_id=<?php echo $latest_attempt['attempt_id']; ?>" class="badge badge-danger" style="font-size: 14px;"><?php echo $latest_attempt['incorrect_answers']; ?></a>
                                                        <?php elseif ($latest_attempt): ?>
                                                            <span class="badge badge-success" style="font-size: 14px;">0</span>
                                                        <?php else: ?>
                                                            <span class="text-muted">N/A</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <?php if ($test['attempt_count'] > 1): ?>
                                                            <span class="font-weight-bold"><?php echo number_format($test['average_percentage'], 2); ?>%</span>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <a href="start-test.php?test_id=<?php echo $test['test_id']; ?>" class="btn btn-sm <?php echo ($test['attempt_count'] > 0) ? 'btn-success' : 'btn-primary'; ?>">
                                                            <?php echo ($test['attempt_count'] > 0) ? 'Re-attempt' : 'Start Now'; ?>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item"><a class="page-link" href="?subject_id=<?php echo $subject_id; ?>&page=<?php echo $page - 1; ?>">Previous</a></li>
                                        <?php endif; ?>
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?php if ($i == $page) echo 'active'; ?>"><a class="page-link" href="?subject_id=<?php echo $subject_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a></li>
                                        <?php endfor; ?>
                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item"><a class="page-link" href="?subject_id=<?php echo $subject_id; ?>&page=<?php echo $page + 1; ?>">Next</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php else: ?>
                                <div class="alert alert-info" role="alert">
                                    There are no active tests available for this subject right now. Please check back later.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>