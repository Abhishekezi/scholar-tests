<?php  
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

$subject_id = $_GET['subject_id'] ?? null;
$student_id = $_SESSION['user_id'] ?? null;

if (!$subject_id || !$student_id) {
    $_SESSION['error_message'] = "Invalid request.";
    header("Location: index-student.php");
    exit();
}

// Fetch subject, class, and board details for the header
$stmt_subject_info = mysqli_prepare($conn, "SELECT s.subject_name, c.class_name, ab.board_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.class_id LEFT JOIN academic_boards ab ON c.board_id = ab.board_id WHERE s.subject_id = ?");
mysqli_stmt_bind_param($stmt_subject_info, "i", $subject_id);
mysqli_stmt_execute($stmt_subject_info);
$result_subject_info = mysqli_stmt_get_result($stmt_subject_info);
$info = mysqli_fetch_assoc($result_subject_info);
$subject_name = $info['subject_name'] ?? 'N/A';
$class_name = $info['class_name'] ?? 'N/A';
$board_name = $info['board_name'] ?? 'N/A';
mysqli_stmt_close($stmt_subject_info);

// --- PAGINATION LOGIC ---
$records_per_page = 10;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $records_per_page;

// Get the total number of attempts for pagination
$sql_count = "SELECT COUNT(*) FROM attempted_tests AS at JOIN tests AS t ON at.test_id = t.test_id WHERE at.student_id = ? AND t.subject_id = ?";
$stmt_count = mysqli_prepare($conn, $sql_count);
mysqli_stmt_bind_param($stmt_count, "ii", $student_id, $subject_id);
mysqli_stmt_execute($stmt_count);
$total_records = mysqli_fetch_array(mysqli_stmt_get_result($stmt_count))[0];
mysqli_stmt_close($stmt_count);
$total_pages = ceil($total_records / $records_per_page);
// --- END PAGINATION LOGIC ---


// Fetch a paginated list of attempted tests for this subject by the logged-in student
$sql_attempts = "SELECT
                    at.attempt_id,
                    t.test_name,
                    at.score,
                    at.total_questions,
                    at.correct_answers,
                    at.incorrect_answers,
                    at.unanswered,
                    at.end_time AS attempt_date
                FROM
                    attempted_tests AS at
                JOIN
                    tests AS t ON at.test_id = t.test_id
                WHERE
                    at.student_id = ? AND t.subject_id = ?
                ORDER BY
                    at.end_time DESC
                LIMIT ? OFFSET ?";

$stmt_attempts = mysqli_prepare($conn, $sql_attempts);
mysqli_stmt_bind_param($stmt_attempts, "iiii", $student_id, $subject_id, $records_per_page, $offset);
mysqli_stmt_execute($stmt_attempts);
$result_attempts = mysqli_stmt_get_result($stmt_attempts);
$attempts = mysqli_fetch_all($result_attempts, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_attempts);

include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Test Attempts for <?php echo htmlspecialchars($subject_name); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($class_name); ?>, <?php echo htmlspecialchars($board_name); ?></p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="view-chapters.php?subject_id=<?php echo $subject_id; ?>">Chapters</a></li>
                <li class="breadcrumb-item active">Test Attempts</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">My Test History</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Test Name</th>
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
                                                <td><?php echo htmlspecialchars($attempt['test_name']); ?></td>
                                                <td><?php echo date('d M Y, h:i A', strtotime($attempt['attempt_date'])); ?></td>
                                                <td><strong><?php echo $attempt['score']; ?> / <?php echo $attempt['total_questions']; ?></strong></td>
                                                <td class="text-success"><?php echo $attempt['correct_answers']; ?></td>
                                                <td class="text-danger"><?php echo $attempt['incorrect_answers']; ?></td>
                                                <td class="text-warning"><?php echo $attempt['unanswered']; ?></td>
                                                <td>
                                                    <button class="btn btn-info btn-sm view-details-btn" 
                                                            data-attempt-id="<?php echo $attempt['attempt_id']; ?>"
                                                            data-test-name="<?php echo htmlspecialchars($attempt['test_name']); ?>"
                                                            data-toggle="modal" 
                                                            data-target="#detailsModal">
                                                        View Details
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">You have not attempted any tests for this subject yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination Controls -->
                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php if($current_page <= 1){ echo 'disabled'; } ?>">
                                    <a class="page-link" href="view-test-attempts.php?subject_id=<?php echo $subject_id; ?>&page=<?php echo $current_page - 1; ?>">Previous</a>
                                </li>
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php if($current_page == $i) {echo 'active'; } ?>">
                                    <a class="page-link" href="view-test-attempts.php?subject_id=<?php echo $subject_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                <li class="page-item <?php if($current_page >= $total_pages) { echo 'disabled'; } ?>">
                                    <a class="page-link" href="view-test-attempts.php?subject_id=<?php echo $subject_id; ?>&page=<?php echo $current_page + 1; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        <!-- End Pagination Controls -->

                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-labelledby="detailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="detailsModalLabel">Detailed Results</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="detailsModalBody">
        <div class="text-center">
            <p>Loading details...</p>
            <div class="spinner-border" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
      </div>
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
        const testName = $(this).data('test-name');
        const modalBody = $('#detailsModalBody');
        
        $('#detailsModalLabel').text('Detailed Results for: ' + testName);
        modalBody.html('<div class="text-center"><p>Loading details...</p><div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div></div>');

        $.ajax({
            url: 'get_detailed_answers.php',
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
                                    <p class="mb-1"><strong>Your Answer:</strong> <span class="${isCorrect ? 'text-success' : 'text-danger'}">${userAnswer}</span></p>
                                    ${!isCorrect ? `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${d.correct_answer}</span></p>` : ''}
                                    ${d.detailed_answer_text ? `<hr><p class="mb-0"><strong>Explanation:</strong> ${d.detailed_answer_text}</p>` : ''}
                                </div>
                            `;
                            modalBody.append(detailHtml);
                        });
                    }
                } else {
                     modalBody.html('<p class="text-danger">Could not load detailed answers: ' + (response.message || 'Unknown error') + '</p>');
                }
            },
            error: function() {
                modalBody.html('<p class="text-danger">An error occurred while fetching the detailed answers.</p>');
            }
        });
    });
});
</script>
<style>
.bg-success-light { background-color: rgba(40, 167, 69, 0.1); border-left: 5px solid #28a745; }
.bg-danger-light { background-color: rgba(220, 53, 69, 0.1); border-left: 5px solid #dc3545; }
</style>
