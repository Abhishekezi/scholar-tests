<?php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include_once 'includes/functions.php';

$student_id = $_SESSION['user_id'];

// --- AJAX Handler for Adding/Removing a single exam (No changes needed here) ---
if (isset($_POST['action']) && $_POST['action'] === 'toggle_my_exam' && isset($_POST['exam_id'])) {
    header('Content-Type: application/json');
    $exam_id = intval($_POST['exam_id']);
    
    // Check if the student already has this exam
    $stmt_check = mysqli_prepare($conn, "SELECT COUNT(*) FROM student_competitive_exams WHERE student_id = ? AND exam_id = ?");
    mysqli_stmt_bind_param($stmt_check, "ii", $student_id, $exam_id);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    $count = mysqli_fetch_row($result_check)[0];
    mysqli_stmt_close($stmt_check);

    if ($count > 0) {
        // Exam exists, so remove it
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM student_competitive_exams WHERE student_id = ? AND exam_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "ii", $student_id, $exam_id);
        if (mysqli_stmt_execute($stmt_delete)) {
            echo json_encode(['status' => 'success', 'result' => 'removed']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to remove exam.']);
        }
        mysqli_stmt_close($stmt_delete);
    } else {
        // Exam doesn't exist, so add it
        $stmt_insert = mysqli_prepare($conn, "INSERT INTO student_competitive_exams (student_id, exam_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt_insert, "ii", $student_id, $exam_id);
        if (mysqli_stmt_execute($stmt_insert)) {
            echo json_encode(['status' => 'success', 'result' => 'added']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add exam.']);
        }
        mysqli_stmt_close($stmt_insert);
    }
    exit();
}


// --- Fetch Data for Display ---
// Try to get class_id from session first
$student_class_id = $_SESSION['class_id'] ?? null;

// --- MONU: START FIX ---
// If class_id is not in the session, fetch it directly from the database as a fallback
if (empty($student_class_id) && !empty($student_id)) {
    $stmt_get_class = mysqli_prepare($conn, "SELECT class FROM users WHERE user_id = ?");
    if ($stmt_get_class) {
        mysqli_stmt_bind_param($stmt_get_class, "i", $student_id);
        mysqli_stmt_execute($stmt_get_class);
        $result_get_class = mysqli_stmt_get_result($stmt_get_class);
        $user_data = mysqli_fetch_assoc($result_get_class);
        mysqli_stmt_close($stmt_get_class);

        if ($user_data && !empty($user_data['class'])) {
            // Found the class ID, update the variable and also save it to the session for future pages
            $student_class_id = $user_data['class'];
            $_SESSION['class_id'] = $student_class_id;
        }
    }
}
// --- MONU: END FIX ---

$message = '';
$result = false;

if ($student_class_id) {
    // Get exams the student has already selected
    $my_exams = [];
    $stmt_my_exams = mysqli_prepare($conn, "SELECT exam_id FROM student_competitive_exams WHERE student_id = ?");
    mysqli_stmt_bind_param($stmt_my_exams, "i", $student_id);
    mysqli_stmt_execute($stmt_my_exams);
    $result_my_exams = mysqli_stmt_get_result($stmt_my_exams);
    while ($row = mysqli_fetch_assoc($result_my_exams)) {
        $my_exams[] = $row['exam_id'];
    }
    mysqli_stmt_close($stmt_my_exams);

    // Get all recommended competitive exams for the student's class
    $sql = "SELECT 
                ce.exam_id, 
                ce.exam_name, 
                ce.description,
                (SELECT COUNT(*) FROM subjects s WHERE s.exam_id = ce.exam_id AND s.is_active = 1) as subject_count,
                (SELECT COUNT(*) FROM chapters ch JOIN subjects s ON ch.subject_id = s.subject_id WHERE s.exam_id = ce.exam_id AND ch.is_active = 1) as chapter_count,
                (SELECT COUNT(*) FROM questions q JOIN chapters ch ON q.chapter_id = ch.chapter_id JOIN subjects s ON ch.subject_id = s.subject_id WHERE s.exam_id = ce.exam_id AND q.is_active = 1) as question_count,
                (SELECT COUNT(*) FROM tests t WHERE t.exam_id = ce.exam_id AND t.is_active = 1) as test_count,
                (SELECT COUNT(*) FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id WHERE t.exam_id = ce.exam_id) as total_attempt_count
            FROM competitive_exams ce
            JOIN competitive_exam_classes cec ON ce.exam_id = cec.exam_id
            WHERE ce.is_active = 1 AND cec.class_id = ?
            GROUP BY ce.exam_id
            ORDER BY ce.exam_name";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $student_class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $message = '<div class="alert alert-warning">Could not load exams. Your student profile is not assigned to a class. Please contact support to get this corrected.</div>';
}

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Discover Competitive Exams</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Add exams to your profile for quick access</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Discover Exams</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <?php if ($message) echo $message; ?>
                        <h5 class="box-title">Recommended for You</h5>
                        <hr>
                        <div class="row">
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($exam = mysqli_fetch_assoc($result)): 
                                    $is_added = in_array($exam['exam_id'], $my_exams);
                                ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="card-title my-0"><?php echo htmlspecialchars($exam['exam_name']); ?></h6>
                                            </div>
                                            <div class="card-body">
                                                <p><?php echo htmlspecialchars($exam['description'] ?? 'No description available.'); ?></p>
                                                <ul class="list-group list-group-flush">
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">Subjects<span class="badge badge-primary badge-pill"><?php echo $exam['subject_count']; ?></span></li>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">Chapters<span class="badge badge-info badge-pill"><?php echo $exam['chapter_count']; ?></span></li>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">Questions<span class="badge badge-secondary badge-pill"><?php echo $exam['question_count']; ?></span></li>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">Tests Available<span class="badge badge-success badge-pill"><?php echo $exam['test_count']; ?></span></li>
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">Total Attempts<span class="badge badge-warning badge-pill"><?php echo $exam['total_attempt_count']; ?></span></li>
                                                </ul>
                                            </div>
                                            <div class="card-footer">
                                                 <button type="button" 
                                                         class="btn btn-sm btn-block toggle-my-exam-btn <?php echo $is_added ? 'btn-danger' : 'btn-primary'; ?>" 
                                                         data-exam-id="<?php echo $exam['exam_id']; ?>">
                                                     <?php echo $is_added ? '<i class="feather feather-minus-circle"></i> Remove from My Exams' : '<i class="feather feather-plus-circle"></i> Add to My Exams'; ?>
                                                 </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php elseif ($student_class_id): ?>
                                <div class="col-12 text-center py-5">
                                    <p class="text-muted">No competitive exams have been assigned to your class yet. Please check back later.</p>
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

<script>
$(document).ready(function() {
    $('.toggle-my-exam-btn').on('click', function() {
        var button = $(this);
        var examId = button.data('exam-id');
        
        button.prop('disabled', true);

        $.ajax({
            url: 'view-competitive-exams.php',
            type: 'POST',
            data: {
                action: 'toggle_my_exam',
                exam_id: examId
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    if (response.result === 'added') {
                        button.removeClass('btn-primary').addClass('btn-danger');
                        button.html('<i class="feather feather-minus-circle"></i> Remove from My Exams');
                    } else {
                        button.removeClass('btn-danger').addClass('btn-primary');
                        button.html('<i class="feather feather-plus-circle"></i> Add to My Exams');
                    }
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('An unexpected error occurred. Please try again.');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
});
</script>