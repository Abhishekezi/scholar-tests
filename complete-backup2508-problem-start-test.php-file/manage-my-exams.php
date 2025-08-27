<?php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include_once 'includes/functions.php';

$student_id = $_SESSION['user_id'];
$message = '';

// Display success/error message from the selection page
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}


// Get all SAVED competitive exams for the student, along with stats
$sql = "SELECT 
            ce.exam_id, 
            ce.exam_name, 
            ce.description,
            (SELECT COUNT(*) FROM tests t WHERE t.exam_id = ce.exam_id AND t.is_active = 1) as test_count,
            (SELECT COUNT(DISTINCT at.attempt_id) FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id WHERE at.student_id = ? AND t.exam_id = ce.exam_id) as attempt_count
        FROM student_competitive_exams sce
        JOIN competitive_exams ce ON sce.exam_id = ce.exam_id
        WHERE sce.student_id = ? AND ce.is_active = 1
        ORDER BY ce.exam_name";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $student_id, $student_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Manage My Exams</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Start tests and track your performance</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">My Exams</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="box-title">Your Selected Exams</h5>
                            <a href="view-competitive-exams.php" class="btn btn-info btn-sm">Add / Remove Exams</a>
                        </div>
                        <hr>
                        <div class="row">
                             <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($exam = mysqli_fetch_assoc($result)): ?>
                                    <div class="col-md-12">
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <div class="row align-items-center">
                                                    <div class="col-md-5">
                                                        <h5 class="card-title"><?php echo htmlspecialchars($exam['exam_name']); ?></h5>
                                                        <p class="card-text text-muted"><?php echo htmlspecialchars($exam['description']); ?></p>
                                                    </div>
                                                    <div class="col-md-3 text-center">
                                                        <strong><?php echo $exam['test_count']; ?></strong> Tests Available<br>
                                                        
                                                        <?php if ($exam['attempt_count'] > 0): ?>
                                                            <a href="view-comp-test-attempts.php?exam_id=<?php echo $exam['exam_id']; ?>">
                                                                <strong><?php echo $exam['attempt_count']; ?></strong> Attempts Made
                                                            </a>
                                                        <?php else: ?>
                                                            <strong>0</strong> Attempts Made
                                                        <?php endif; ?>
                                                        </div>
                                                    <div class="col-md-4 text-right">
                                                        <button type="button" class="btn btn-success view-comp-tests-btn" 
                                                                data-toggle="modal" 
                                                                data-target="#compTestsModal" 
                                                                data-exam-id="<?php echo $exam['exam_id']; ?>"
                                                                data-exam-name="<?php echo htmlspecialchars($exam['exam_name']); ?>">
                                                            Start Test
                                                        </button>
                                                        <a href="performance-exam.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-outline-primary">View Performance</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-5">
                                    <p class="text-muted">You haven't selected any competitive exams yet.</p>
                                    <a href="view-competitive-exams.php" class="btn btn-primary">Click here to discover and select exams!</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="compTestsModal" tabindex="-1" role="dialog" aria-labelledby="compTestsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="compTestsModalLabel">Available Tests</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="comp-test-list-container">
                    <div class="text-center">Loading...</div>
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
    // Listen for clicks on the new button class
    $('.view-comp-tests-btn').on('click', function() {
        var examId = $(this).data('exam-id');
        var examName = $(this).data('exam-name');
        
        // Set the modal title and a loading message
        $('#compTestsModalLabel').text('Tests for: ' + examName);
        var testListContainer = $('#comp-test-list-container');
        testListContainer.html('<div class="text-center">Loading...</div>');
        
        // Make an AJAX call to our new file to get the tests
        $.ajax({
            url: 'comp-exam-tests.php',
            type: 'GET',
            data: { exam_id: examId },
            dataType: 'json',
            success: function(response) {
                testListContainer.empty(); // Clear the loading message
                
                if (response.status === 'success' && response.tests.length > 0) {
                    var testList = $('<ul class="list-group"></ul>');
                    $.each(response.tests, function(index, test) {
                        var listItem = `
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${test.test_name}</strong>
                                    <br>
                                    <small class="text-muted">Duration: ${test.duration_minutes} mins | Questions: ${test.num_questions_to_display}</small>
                                </div>
                                <a href="start-test-comp.php?test_id=${test.test_id}" class="btn btn-success btn-sm">Start</a>
                            </li>
                        `;
                        testList.append(listItem);
                    });
                    testListContainer.append(testList);
                } else {
                    // Handle case where no tests are found
                    testListContainer.html('<p class="text-center text-muted">No tests are currently available for this exam.</p>');
                }
            },
            error: function() {
                // Handle AJAX errors
                testListContainer.html('<p class="text-center text-danger">Could not load tests. Please try again later.</p>');
            }
        });
    });
});
</script>