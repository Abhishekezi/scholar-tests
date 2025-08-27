<?php  
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

// Get the logged-in student's ID for progress tracking
$student_id = $_SESSION['user_id'];

$message = '';
$subject_id = $_GET['subject_id'] ?? null;
$subject_name = 'N/A';
$class_name = 'N/A';
$board_name = 'N/A';
$chapters_data = [];
$tests_data = [];

if (!$subject_id) {
    header("Location: index-student.php");
    exit();
}

// Fetch subject, class, and board details for the header and breadcrumbs
$stmt_subject_info = mysqli_prepare($conn, "SELECT s.subject_name, c.class_name, ab.board_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.class_id LEFT JOIN academic_boards ab ON c.board_id = ab.board_id WHERE s.subject_id = ?");
mysqli_stmt_bind_param($stmt_subject_info, "i", $subject_id);
mysqli_stmt_execute($stmt_subject_info);
$result_subject_info = mysqli_stmt_get_result($stmt_subject_info);
if ($info = mysqli_fetch_assoc($result_subject_info)) {
    $subject_name = $info['subject_name'];
    $class_name = $info['class_name'];
    $board_name = $info['board_name'];
}
mysqli_stmt_close($stmt_subject_info);

// Fetch chapters for the selected subject
$sql_chapters = "SELECT 
            ch.chapter_id, 
            ch.chapter_name,
            ch.chapter_description,
            (SELECT COUNT(*) FROM chapter_notes cn WHERE cn.chapter_id = ch.chapter_id AND cn.is_active = 1) AS notes_count,
            (SELECT COUNT(*) FROM questions q WHERE q.chapter_id = ch.chapter_id AND q.is_active = 1) AS questions_count
        FROM chapters ch 
        WHERE ch.subject_id = ? AND ch.is_active = 1
        ORDER BY ch.chapter_id";
        
$stmt_chapters = mysqli_prepare($conn, $sql_chapters);
mysqli_stmt_bind_param($stmt_chapters, "i", $subject_id);
mysqli_stmt_execute($stmt_chapters);
$result_chapters = mysqli_stmt_get_result($stmt_chapters);
while ($row = mysqli_fetch_assoc($result_chapters)) {
    $chapters_data[] = $row;
}
mysqli_stmt_close($stmt_chapters);

// Fetch tests for all chapters of this subject and map them by chapter_id
$sql_tests = "SELECT test_id, test_name, duration_minutes, num_questions_to_display, chapter_id FROM tests WHERE subject_id = ? AND is_active = 1 ORDER BY test_name";
$stmt_tests = mysqli_prepare($conn, $sql_tests);
mysqli_stmt_bind_param($stmt_tests, "i", $subject_id);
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
                <div class="col-md-12 widget-holder widget-full-content border-all px-0">
                    <div class="widget-bg">
                        <div class="widget-body clearfix">
                            <div class="px-4 py-4"><h5 class="box-title">Chapters</h5></div>
                            <div class="px-4">
                                <table class="table table-striped table-responsive-sm">
                                    <thead>
                                        <tr>
                                            <th style="width: 30%;">Chapter Name</th>
                                            <th>Notes</th>
                                            <th>Questions</th>
                                            <th style="width: 20%;">Practice Progress</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($chapters_data)): ?>
                                            <?php foreach ($chapters_data as $chapter): ?>
                                                <?php
                                                    // NEW: PROGRESS CALCULATION LOGIC
                                                    $chapter_id = $chapter['chapter_id'];
                                                    $total_questions = $chapter['questions_count'];
                                                    $correct_count = 0;

                                                    if ($total_questions > 0) {
                                                        // Get student's correctly answered questions for this chapter
                                                        $stmt_progress = mysqli_prepare($conn, "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                                                        mysqli_stmt_bind_param($stmt_progress, "ii", $student_id, $chapter_id);
                                                        mysqli_stmt_execute($stmt_progress);
                                                        $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_progress))['correct_count'] ?? 0;
                                                        mysqli_stmt_close($stmt_progress);
                                                    }
                                                    
                                                    // Calculate percentage
                                                    $progress_percentage = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100) : 0;
                                                ?>
                                                <tr>
                                                    <td>
                                                        <a href="view-notes.php?chapter_id=<?php echo $chapter['chapter_id']; ?>" class="d-block fw-semibold"><?php echo htmlspecialchars($chapter['chapter_name']); ?></a>
                                                        <small class="text-muted"><?php echo htmlspecialchars($chapter['chapter_description'] ?? 'No description'); ?></small>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($chapter['notes_count']); ?></td>
                                                    <td><?php echo htmlspecialchars($chapter['questions_count']); ?></td>
                                                    <td>
                                                        <div class="progress" style="height: 20px;" title="<?php echo "$correct_count / $total_questions mastered"; ?>">
                                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $progress_percentage; ?>%;" aria-valuenow="<?php echo $progress_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                                                <?php echo $progress_percentage; ?>%
                                                            </div>
                                                        </div>
                                                        <small class="text-muted"><?php echo "$correct_count / $total_questions mastered"; ?></small>
                                                    </td>
                                                    <td class="text-nowrap">
                                                        <a href="start-practice.php?chapter_id=<?php echo $chapter['chapter_id']; ?>" class="btn btn-info btn-sm">Practice</a>
                                                        
                                                        <?php if (!empty($tests_map[$chapter['chapter_id']])): ?>
                                                            <button type="button" class="btn btn-primary btn-sm view-tests-btn" 
                                                                    data-toggle="modal" 
                                                                    data-target="#testsModal" 
                                                                    data-chapter-name="<?php echo htmlspecialchars($chapter['chapter_name']); ?>"
                                                                    data-tests='<?php echo json_encode($tests_map[$chapter['chapter_id']]); ?>'>
                                                                Tests
                                                            </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No chapters found for this subject.</td>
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
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="testsModalLabel">Available Tests for Chapter</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <ul class="list-group" id="test-list-container">
          </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
// This JavaScript for the modal remains unchanged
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