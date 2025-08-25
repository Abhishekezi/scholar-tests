<?php
// admin/view_attempts.php
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
include 'sidebar.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
}

$message = '';
$test_id = $_GET['test_id'] ?? null;

if (!$test_id) {
    $_SESSION['error_message'] = "No Test ID specified.";
    header("Location: test-list.php");
    exit();
}

// Fetch test details for the header
$stmt_test_info = mysqli_prepare($conn, "SELECT test_name FROM tests WHERE test_id = ?");
mysqli_stmt_bind_param($stmt_test_info, "i", $test_id);
mysqli_stmt_execute($stmt_test_info);
$result_test_info = mysqli_stmt_get_result($stmt_test_info);
$test_info = mysqli_fetch_assoc($result_test_info);
$test_name = $test_info['test_name'] ?? 'Unknown Test';
mysqli_stmt_close($stmt_test_info);


// --- PAGINATION LOGIC ---
$records_per_page = 15;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get total number of attempts for this test
$sql_count = "SELECT COUNT(*) FROM attempted_tests WHERE test_id = ?";
$stmt_count = mysqli_prepare($conn, $sql_count);
mysqli_stmt_bind_param($stmt_count, "i", $test_id);
mysqli_stmt_execute($stmt_count);
$total_records = mysqli_fetch_array(mysqli_stmt_get_result($stmt_count))[0];
mysqli_stmt_close($stmt_count);
$total_pages = ceil($total_records / $records_per_page);
// --- END PAGINATION LOGIC ---

// Fetch paginated list of attempts for this test
$sql_attempts = "SELECT
                    at.attempt_id,
                    u.name AS student_name,
                    at.score,
                    at.total_questions,
                    at.correct_answers,
                    at.incorrect_answers,
                    at.unanswered,
                    at.end_time AS attempt_date
                FROM
                    attempted_tests AS at
                JOIN
                    users AS u ON at.student_id = u.user_id
                WHERE
                    at.test_id = ?
                ORDER BY
                    at.end_time DESC
                LIMIT ? OFFSET ?";

$stmt_attempts = mysqli_prepare($conn, $sql_attempts);
mysqli_stmt_bind_param($stmt_attempts, "iii", $test_id, $records_per_page, $offset);
mysqli_stmt_execute($stmt_attempts);
$result_attempts = mysqli_stmt_get_result($stmt_attempts);
$attempts = mysqli_fetch_all($result_attempts, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_attempts);

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Test Attempts</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Viewing results for: <?php echo htmlspecialchars($test_name); ?></p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="test-list.php">Tests</a></li>
                <li class="breadcrumb-item active">View Attempts</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Student Attempts</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Date</th>
                                        <th>Score</th>
                                        <th>Correct</th>
                                        <th>Incorrect</th>
                                        <th>Unanswered</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($attempts)): ?>
                                        <?php foreach ($attempts as $attempt): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($attempt['student_name']); ?></td>
                                                <td><?php echo date('d M Y, h:i A', strtotime($attempt['attempt_date'])); ?></td>
                                                <td><strong><?php echo $attempt['score']; ?> / <?php echo $attempt['total_questions']; ?></strong></td>
                                                <td class="text-success"><?php echo $attempt['correct_answers']; ?></td>
                                                <td class="text-danger"><?php echo $attempt['incorrect_answers']; ?></td>
                                                <td class="text-warning"><?php echo $attempt['unanswered']; ?></td>
                                                <td>
                                                    <button class="btn btn-info btn-sm view-details-btn" 
                                                            data-attempt-id="<?php echo $attempt['attempt_id']; ?>"
                                                            data-student-name="<?php echo htmlspecialchars($attempt['student_name']); ?>"
                                                            data-toggle="modal" 
                                                            data-target="#detailsModal">
                                                        View Details
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No attempts found for this test yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination Controls -->
                        <?php if ($total_pages > 1): ?>
                        <nav>
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php if($current_page <= 1){ echo 'disabled'; } ?>">
                                    <a class="page-link" href="view_attempts.php?test_id=<?php echo $test_id; ?>&page=<?php echo $current_page - 1; ?>">Previous</a>
                                </li>
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php if($current_page == $i) {echo 'active'; } ?>">
                                    <a class="page-link" href="view_attempts.php?test_id=<?php echo $test_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                <li class="page-item <?php if($current_page >= $total_pages) { echo 'disabled'; } ?>">
                                    <a class="page-link" href="view_attempts.php?test_id=<?php echo $test_id; ?>&page=<?php echo $current_page + 1; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="detailsModalLabel">Detailed Results</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body" id="detailsModalBody" style="max-height: 70vh; overflow-y: auto;"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    $('.view-details-btn').on('click', function() {
        const attemptId = $(this).data('attempt-id');
        const studentName = $(this).data('student-name');
        const modalBody = $('#detailsModalBody');
        
        $('#detailsModalLabel').text(`Details for ${studentName}'s Attempt`);
        modalBody.html('<div class="text-center"><p>Loading...</p><div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div></div>');

        // Note: This reuses the student-facing AJAX endpoint. 
        // You might consider creating a separate admin-facing one if security needs differ.
        $.ajax({
            url: '../student/get_detailed_answers.php', // Assumes admin is in a subfolder relative to student
            type: 'GET',
            data: { attempt_id: attemptId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success' && response.data) {
                    modalBody.empty();
                    if(response.data.length === 0) {
                        modalBody.append('<p>No detailed answers available for this attempt.</p>');
                    } else {
                        response.data.forEach((d, index) => {
                            const isCorrect = d.is_correct == 1;
                            const userAnswer = d.user_answer ? d.user_answer : '<span class="text-muted">Not Answered</span>';
                            const detailHtml = `
                                <div class="mb-4 p-3 rounded ${isCorrect ? 'bg-success-light' : 'bg-danger-light'}">
                                    <p class="font-weight-bold">${index + 1}. ${d.question_text}</p>
                                    <p class="mb-1"><strong>Student's Answer:</strong> <span class="${isCorrect ? 'text-success' : 'text-danger'}">${userAnswer}</span></p>
                                    ${!isCorrect ? `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${d.correct_answer}</span></p>` : ''}
                                    ${d.detailed_answer_text ? `<hr><p class="mb-0"><strong>Explanation:</strong> ${d.detailed_answer_text}</p>` : ''}
                                </div>
                            `;
                            modalBody.append(detailHtml);
                        });
                    }
                } else {
                     modalBody.html('<p class="text-danger">Could not load details: ' + (response.message || 'Unknown error') + '</p>');
                }
            },
            error: function() {
                modalBody.html('<p class="text-danger">An error occurred while fetching the details.</p>');
            }
        });
    });
});
</script>
<style>
.bg-success-light { background-color: rgba(40, 167, 69, 0.1); border-left: 5px solid #28a745; }
.bg-danger-light { background-color: rgba(220, 53, 69, 0.1); border-left: 5px solid #dc3545; }
</style>
