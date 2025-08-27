<?php  
// student/chapters.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

$student_id = $_SESSION['user_id'];

// Get subject_id from the URL, which is required for this page to work.
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
if ($subject_id === 0) {
    // Redirect if no subject is specified, or show an error.
    header("Location: subjects.php"); // Assuming you have a subjects.php page
    exit();
}

// Fetch details about the subject, class, and board for the page title
$sql_details = "SELECT s.subject_name, c.class_name, b.board_name 
                FROM subjects s 
                JOIN classes c ON s.class_id = c.class_id
                JOIN academic_boards b ON c.board_id = b.board_id
                WHERE s.subject_id = ?";
$stmt_details = mysqli_prepare($conn, $sql_details);
mysqli_stmt_bind_param($stmt_details, "i", $subject_id);
mysqli_stmt_execute($stmt_details);
$details = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_details));
mysqli_stmt_close($stmt_details);

// Fetch all active chapters for this subject
$stmt_chapters = mysqli_prepare($conn, "SELECT chapter_id, chapter_name FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY chapter_id");
mysqli_stmt_bind_param($stmt_chapters, "i", $subject_id);
mysqli_stmt_execute($stmt_chapters);
$result_chapters = mysqli_stmt_get_result($stmt_chapters);
$chapters = mysqli_fetch_all($result_chapters, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_chapters);


include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5"><?php echo htmlspecialchars($details['subject_name'] ?? 'Subject'); ?></h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($details['class_name'] ?? ''); ?>, <?php echo htmlspecialchars($details['board_name'] ?? ''); ?></p>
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
                        <div class="px-4 py-4">
                            <h5 class="box-title">Chapters</h5>
                        </div>
                        <div class="px-4">
                            <table class="table table-responsive-sm">
                                <thead>
                                    <tr>
                                        <th>Chapter Name</th>
                                        <th>Notes</th>
                                        <th>Questions</th>
                                        <th style="width: 20%;">Practice Progress</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($chapters)): ?>
                                        <?php foreach ($chapters as $chapter): ?>
                                            <?php
                                                $chapter_id = $chapter['chapter_id'];
                                                
                                                // Get counts for notes and questions
                                                $stmt_counts = mysqli_prepare($conn, "SELECT 
                                                    (SELECT COUNT(*) FROM chapter_notes WHERE chapter_id = ?) as notes_count,
                                                    (SELECT COUNT(*) FROM questions WHERE chapter_id = ?) as questions_count");
                                                mysqli_stmt_bind_param($stmt_counts, "ii", $chapter_id, $chapter_id);
                                                mysqli_stmt_execute($stmt_counts);
                                                $counts = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_counts));
                                                mysqli_stmt_close($stmt_counts);
                                                $total_questions = $counts['questions_count'];

                                                // Get student's correct answers for this chapter
                                                $stmt_progress = mysqli_prepare($conn, "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                                                mysqli_stmt_bind_param($stmt_progress, "ii", $student_id, $chapter_id);
                                                mysqli_stmt_execute($stmt_progress);
                                                $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_progress))['correct_count'] ?? 0;
                                                mysqli_stmt_close($stmt_progress);
                                                
                                                // Calculate percentage
                                                $progress_percentage = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100) : 0;
                                            ?>
                                            <tr>
                                                <td>
                                                    <a href="chapter-details.php?chapter_id=<?php echo $chapter_id; ?>" class="d-block fw-semibold"><?php echo htmlspecialchars($chapter['chapter_name']); ?></a>
                                                </td>
                                                <td><?php echo $counts['notes_count']; ?></td>
                                                <td><?php echo $total_questions; ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $progress_percentage; ?>%;" aria-valuenow="<?php echo $progress_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <?php echo $progress_percentage; ?>%
                                                        </div>
                                                    </div>
                                                    <small class="text-muted"><?php echo "$correct_count / $total_questions mastered"; ?></small>
                                                </td>
                                                <td>
                                                    <a href="start-practice.php?chapter_id=<?php echo $chapter_id; ?>" class="btn btn-primary btn-sm">Start Practice</a>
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
<?php include 'footer.php'; ?>