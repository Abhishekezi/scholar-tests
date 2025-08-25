<?php
// student/view-notes.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php'; 

// 1. Get and validate the chapter_id from the URL
$chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0;
if ($chapter_id === 0) {
    $_SESSION['error_message'] = "Invalid chapter specified.";
    header("Location: index-student.php");
    exit();
}

$student_id = $_SESSION['user_id']; // Get student_id for logging

// 2. Fetch details about the chapter and its parent subject for context
$chapter_details = null;
$stmt_details = $conn->prepare("SELECT c.chapter_name, s.subject_name, s.subject_id 
                                FROM chapters c 
                                JOIN subjects s ON c.subject_id = s.subject_id 
                                WHERE c.chapter_id = ?");
$stmt_details->bind_param("i", $chapter_id);
$stmt_details->execute();
$result_details = $stmt_details->get_result();
$chapter_details = $result_details->fetch_assoc();
$stmt_details->close();

if (!$chapter_details) {
    $_SESSION['error_message'] = "Chapter not found.";
    header("Location: index-student.php");
    exit();
}

// =============================================
// NEW: LOG THIS ACTIVITY FOR CONTINUE LEARNING
// =============================================
// Make sure you have created the includes/functions.php file with the log_student_activity function
include_once 'includes/functions.php'; 

$current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
// Note: The activity type is 'view_notes' for this page
log_student_activity($conn, $student_id, 'view_notes', $chapter_details['chapter_name'], $current_url);
// =============================================
// END OF NEW CODE
// =============================================


// 3. Fetch all active notes for the specified chapter
$notes = [];
$stmt_notes = $conn->prepare("SELECT note_title, note_content 
                              FROM chapter_notes 
                              WHERE chapter_id = ? AND is_active = 1 
                              ORDER BY note_id ASC");
$stmt_notes->bind_param("i", $chapter_id);
$stmt_notes->execute();
$notes = $stmt_notes->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_notes->close();

// Include header and sidebar
include 'header1.php'; 
include 'sidebar-student.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Chapter Notes</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($chapter_details['chapter_name']); ?></p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="subjects.php">Subjects</a></li>
                <li class="breadcrumb-item"><a href="view-chapters.php?subject_id=<?php echo $chapter_details['subject_id']; ?>"><?php echo htmlspecialchars($chapter_details['subject_name']); ?></a></li>
                <li class="breadcrumb-item active">Notes</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Available Notes for "<?php echo htmlspecialchars($chapter_details['chapter_name']); ?>"</h5>
                        
                        <div class="row">
                            <?php if (!empty($notes)): ?>
                                <?php foreach ($notes as $note): ?>
                                    <?php
                                        // IMPORTANT: Define the base path to your notes upload folder
                                        $note_file_path = '/scholar/uploads/notes/' . htmlspecialchars($note['note_content']);
                                    ?>
                                    <div class="col-md-4">
                                        <div class="card my-2">
                                            <div class="card-body text-center">
                                                <i class="feather feather-file-text" style="font-size: 48px; color: #5c6bc0;"></i>
                                                <h6 class="card-title mt-3"><?php echo htmlspecialchars($note['note_title']); ?></h6>
                                                <a href="<?php echo $note_file_path; ?>" class="btn btn-primary btn-sm" target="_blank" download>
                                                    <i class="feather feather-download"></i> Download Note
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-md-12">
                                    <div class="alert alert-info text-center" role="alert">
                                        There are currently no notes available for this chapter.
                                    </div>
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