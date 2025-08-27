<?php  
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include_once 'includes/functions.php'; 

$student_id = $_SESSION['user_id'];
$subject_id = $_GET['subject_id'] ?? null;

if (!$subject_id) {
    header("Location: index-student.php");
    exit();
}

// ====================================================================
// START: NEW CONTENT VISIBILITY LOGIC
// ====================================================================

// 1. Find the student's owner(s) (creator and their parent institute, if any)
$owner_ids = [];
$stmt_owner = $conn->prepare("SELECT u.created_by_user_id, creator.institute_id 
                              FROM users u 
                              LEFT JOIN users creator ON u.created_by_user_id = creator.user_id 
                              WHERE u.user_id = ?");
$stmt_owner->bind_param("i", $student_id);
$stmt_owner->execute();
$owner_data = $stmt_owner->get_result()->fetch_assoc();
$stmt_owner->close();

// Add the student's direct creator (their Institute or Teacher)
if (!empty($owner_data['created_by_user_id'])) {
    $owner_ids[] = $owner_data['created_by_user_id'];
}
// If their creator is a Teacher, also add the Teacher's parent Institute
if (!empty($owner_data['institute_id'])) {
    $owner_ids[] = $owner_data['institute_id'];
}

// 2. Add the Super Admin (user_id = 1) for global content
$owner_ids[] = 1; 

// 3. Fetch all Sub Admin IDs and add them for global content
$stmt_sub_admins = $conn->prepare("SELECT user_id FROM users WHERE role = 'sub_admin'");
$stmt_sub_admins->execute();
$result_sub_admins = $stmt_sub_admins->get_result();
while ($sub_admin = $result_sub_admins->fetch_assoc()) {
    $owner_ids[] = $sub_admin['user_id'];
}
$stmt_sub_admins->close();

// 4. Get a clean, unique list of all permissible owner IDs
$owner_ids = array_unique(array_filter($owner_ids)); 

if (empty($owner_ids)) {
    $owner_ids = [-1]; // Failsafe to prevent errors if no owners are found
}

$owner_placeholders = implode(',', array_fill(0, count($owner_ids), '?'));
$owner_types = str_repeat('i', count($owner_ids));

// ====================================================================
// END: NEW CONTENT VISIBILITY LOGIC
// ====================================================================

// Fetch subject, class, and board details for the header
$stmt_subject_info = mysqli_prepare($conn, "SELECT s.subject_name, c.class_name, ab.board_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.class_id LEFT JOIN academic_boards ab ON c.board_id = ab.board_id WHERE s.subject_id = ?");
mysqli_stmt_bind_param($stmt_subject_info, "i", $subject_id);
mysqli_stmt_execute($stmt_subject_info);
$result_subject_info = mysqli_stmt_get_result($stmt_subject_info);
$info = mysqli_fetch_assoc($result_subject_info);
$subject_name = $info['subject_name'] ?? 'Subject';
$class_name = $info['class_name'] ?? 'Class';
$board_name = $info['board_name'] ?? 'Board';
mysqli_stmt_close($stmt_subject_info);

// Log activity (now that we have the subject name)
$current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
log_student_activity($conn, $student_id, 'view_chapters', $subject_name, $current_url);

// UPDATED QUERY: Fetch chapters for the subject, but get counts of PRIVATE content based on owner_ids
$sql_chapters = "SELECT 
            ch.chapter_id, 
            ch.chapter_name,
            ch.chapter_description,
            (SELECT COUNT(*) FROM chapter_notes cn WHERE cn.chapter_id = ch.chapter_id AND cn.is_active = 1 AND cn.owner_id IN ($owner_placeholders)) AS notes_count,
            (SELECT COUNT(*) FROM questions q WHERE q.chapter_id = ch.chapter_id AND q.is_active = 1 AND q.owner_id IN ($owner_placeholders)) AS questions_count
        FROM chapters ch 
        WHERE ch.subject_id = ? AND ch.is_active = 1
        ORDER BY ch.chapter_id";
        
$stmt_chapters = mysqli_prepare($conn, $sql_chapters);
$chapter_params = array_merge($owner_ids, $owner_ids, [$subject_id]);
$chapter_types = $owner_types . $owner_types . 'i';
mysqli_stmt_bind_param($stmt_chapters, $chapter_types, ...$chapter_params);
mysqli_stmt_execute($stmt_chapters);
$result_chapters = mysqli_stmt_get_result($stmt_chapters);
$chapters_data = mysqli_fetch_all($result_chapters, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_chapters);

// UPDATED QUERY: Fetch tests for all chapters of this subject, filtered by owner_ids
$sql_tests = "SELECT test_id, test_name, duration_minutes, num_questions_to_display, chapter_id FROM tests WHERE subject_id = ? AND is_active = 1 AND owner_id IN ($owner_placeholders) ORDER BY test_name";
$stmt_tests = mysqli_prepare($conn, $sql_tests);
$test_params = array_merge([$subject_id], $owner_ids);
$test_types = 'i' . $owner_types;
mysqli_stmt_bind_param($stmt_tests, $test_types, ...$test_params);
mysqli_stmt_execute($stmt_tests);
$result_tests = mysqli_stmt_get_result($stmt_tests);
$tests_map = [];
while ($row = mysqli_fetch_assoc($result_tests)) {
    $tests_map[$row['chapter_id']][] = $row;
}
mysqli_stmt_close($stmt_tests);

include 'header1.php'; 
include 'sidebar-student.php'; 
?>
    <main class="main-wrapper clearfix">
        <div class="row page-title clearfix">
            <div class="page-title-left">
                <h6 class="page-title-heading mr-0 mr-r-5"><?php echo htmlspecialchars($subject_name); ?></h6>
                <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($class_name); ?>, <?php echo htmlspecialchars($board_name); ?></p>
            </div>
            <div class="page-title-right d-none d-sm-inline-flex">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="subjects.php">Subjects</a></li>
                    <li class="breadcrumb-item active">Chapters</li>
                </ol>
            </div>
        </div>
        <div class="widget-list">
            <div class="row">
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body clearfix">
                            <h5 class="box-title">Chapters</h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th style="width: 30%;">Chapter Name</th>
                                            <th>Notes</th>
                                            <th>Questions</th>
                                            <th style="width: 25%;">Practice Progress</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($chapters_data)): ?>
                                            <?php foreach ($chapters_data as $chapter): ?>
                                                <?php
                                                    $chapter_id = $chapter['chapter_id'];
                                                    $total_questions = $chapter['questions_count'];
                                                    $correct_count = 0;

                                                    if ($total_questions > 0) {
                                                        // UPDATED QUERY: The progress calculation must also respect content ownership
                                                        $sql_progress = "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1 AND q.owner_id IN ($owner_placeholders)";
                                                        $stmt_progress = mysqli_prepare($conn, $sql_progress);
                                                        $progress_params = array_merge([$student_id, $chapter_id], $owner_ids);
                                                        $progress_types = 'ii' . $owner_types;
                                                        mysqli_stmt_bind_param($stmt_progress, $progress_types, ...$progress_params);
                                                        mysqli_stmt_execute($stmt_progress);
                                                        $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_progress))['correct_count'] ?? 0;
                                                        mysqli_stmt_close($stmt_progress);
                                                    }
                                                    
                                                    $progress_percentage = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100) : 0;
                                                ?>
                                                <tr>
                                                    <td>
                                                        <h6 class="my-0"><?php echo htmlspecialchars($chapter['chapter_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($chapter['chapter_description'] ?: 'No description'); ?></small>
                                                    </td>
                                                    <td class="text-center">
                                                        <a href="view-notes.php?chapter_id=<?php echo $chapter_id; ?>"><?php echo htmlspecialchars($chapter['notes_count']); ?></a>
                                                    </td>
                                                    <td class="text-center">
                                                        <a href="start-practice.php?chapter_id=<?php echo $chapter_id; ?>"><?php echo htmlspecialchars($chapter['questions_count']); ?></a>
                                                    </td>
                                                    <td>
                                                        <div class="progress" style="height: 20px;" title="<?php echo "$correct_count / $total_questions mastered"; ?>">
                                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $progress_percentage; ?>%;" aria-valuenow="<?php echo $progress_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                                                <?php echo $progress_percentage; ?>%
                                                            </div>
                                                        </div>
                                                        <small class="text-muted"><?php echo "$correct_count / $total_questions mastered"; ?></small>
                                                    </td>
                                                    <td class="text-nowrap">
                                                        <div class="btn-group" role="group">
                                                            <a href="start-practice.php?chapter_id=<?php echo $chapter_id; ?>" class="btn btn-info btn-sm">Practice</a>
                                                            <?php if (!empty($tests_map[$chapter_id])): ?>
                                                                <button type="button" class="btn btn-primary btn-sm view-tests-btn" 
                                                                        data-toggle="modal" 
                                                                        data-target="#testsModal" 
                                                                        data-chapter-name="<?php echo htmlspecialchars($chapter['chapter_name']); ?>"
                                                                        data-tests='<?php echo json_encode($tests_map[$chapter_id]); ?>'>
                                                                    Tests
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-5">
                                                    <p class="text-muted">No chapters have been added for this subject yet.</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

<div class="modal fade" id="testsModal" tabindex="-1" role="dialog" aria-labelledby="testsModalLabel" aria-hidden="true">
    </div>

<?php include 'footer.php'; ?>

<style>
/* Additional style for better progress bar text visibility */
.progress-bar {
    color: white;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
    font-weight: 500;
}
</style>

<script>
$(document).ready(function() {
    $('.view-tests-btn').on('click', function() {
        var chapterName = $(this).data('chapter-name');
        var tests = $(this).data('tests');
        
        $('#testsModalLabel').text('Available Tests for: ' + chapterName);
        
        var testListContainer = $('#test-list-container');
        testListContainer.empty();
        
        if (tests && tests.length > 0) {
            $.each(tests, function(index, test) {
                var listItem = `
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>${test.test_name}</strong>
                            <br>
                            <small class="text-muted">Duration: ${test.duration_minutes} mins | Questions: ${test.num_questions_to_display}</small>
                        </div>
                        <a href="start-test.php?test_id=${test.test_id}" class="btn btn-success btn-sm">Start Test</a>
                    </li>
                `;
                testListContainer.append(listItem);
            });
        } else {
            testListContainer.append('<li class="list-group-item">No tests found for this chapter.</li>');
        }
    });
});
</script>