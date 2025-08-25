<?php
// admin/edit-video.php
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// --- PERMISSION CHECK ---
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';
$video_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

if (!$video_id) {
    $_SESSION['error_message'] = "Invalid video ID.";
    header("Location: video-list.php");
    exit();
}

// --- FETCH EXISTING VIDEO DATA ---
// We need to join all the way up to the board to pre-select the dropdowns
$sql_fetch = "SELECT v.*, ch.subject_id, s.class_id, c.board_id 
              FROM video_tutorials v
              JOIN chapters ch ON v.chapter_id = ch.chapter_id
              JOIN subjects s ON ch.subject_id = s.subject_id
              JOIN classes c ON s.class_id = c.class_id
              WHERE v.video_id = ?";
$stmt_fetch = mysqli_prepare($conn, $sql_fetch);
mysqli_stmt_bind_param($stmt_fetch, "i", $video_id);
mysqli_stmt_execute($stmt_fetch);
$result = mysqli_stmt_get_result($stmt_fetch);
$video_data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_fetch);

if (!$video_data) {
    $_SESSION['error_message'] = "Video not found.";
    header("Location: video-list.php");
    exit();
}

// --- SECURITY: OWNERSHIP CHECK ---
if ($logged_in_user_role === 'institute') {
    if ($video_data['owner_id'] !== $logged_in_user_id) {
        $_SESSION['error_message'] = "You do not have permission to edit this video.";
        header("Location: video-list.php");
        exit();
    }
} elseif ($logged_in_user_role === 'teacher') {
    $institute_id = getTeacherInstituteId($conn, $logged_in_user_id);
    if ($video_data['owner_id'] !== $institute_id) {
        $_SESSION['error_message'] = "You do not have permission to edit this video.";
        header("Location: video-list.php");
        exit();
    }
}

// --- Fetch data for dropdowns ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

// --- FORM SUBMISSION (UPDATE LOGIC) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_id = (int)$_POST['chapter_id'];
    $video_title = trim($_POST['video_title']);
    $video_type = $_POST['video_type'];
    $video_source = $video_data['video_source']; // Default to old source

    if (empty($chapter_id) || empty($video_title) || empty($video_type)) {
        $message = '<div class="alert alert-danger">Chapter, Title, and Video Type are required.</div>';
    } else {
        if ($video_type === 'youtube') {
            $video_source = trim($_POST['video_url']);
        } elseif ($video_type === 'upload' && isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            // New file was uploaded, process it
            $upload_dir = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/scholar-test-new/admin/uploads/videos/';
            $filename = uniqid('video_') . '.' . strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            
            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $upload_dir . $filename)) {
                // Delete old file if it exists
                if (!empty($video_data['video_source']) && $video_data['video_type'] === 'upload' && file_exists($upload_dir . $video_data['video_source'])) {
                    unlink($upload_dir . $video_data['video_source']);
                }
                $video_source = $filename; // Update source to new filename
            } else {
                $message = '<div class="alert alert-danger">Failed to upload new video file.</div>';
            }
        }

        if (empty($message)) {
            $sql = "UPDATE video_tutorials SET chapter_id = ?, video_title = ?, video_type = ?, video_source = ?, edited_by_user_id = ? WHERE video_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isssii", $chapter_id, $video_title, $video_type, $video_source, $logged_in_user_id, $video_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_message'] = "Video tutorial updated successfully!";
                header("Location: video-list.php");
                exit();
            } else {
                $message = '<div class="alert alert-danger">Database error: Failed to update video.</div>';
            }
        }
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Chapter Notes</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Edit Chapter Note</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="notes-list.php">Chapter Notes</a></li>
                <li class="breadcrumb-item active">Edit Note</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Chapter Note</h5>
                        <?php echo $message; ?>

                        <?php if ($note_data): ?>
                            <form action="" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="note_id" value="<?php echo htmlspecialchars($note_data['note_id']); ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="board_id" name="board_id" required
                                                data-previous-value="<?php echo htmlspecialchars($note_data['board_id'] ?? ''); ?>">
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                        <?php echo ($board['board_id'] == ($note_data['board_id'] ?? ($_POST['board_id'] ?? ''))) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($board['board_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="class_id" name="class_id" required
                                                data-previous-value="<?php echo htmlspecialchars($note_data['class_id'] ?? ''); ?>">
                                            <option value="">Select Class</option>
                                            <?php foreach ($all_classes as $class_item): ?>
                                                <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>"
                                                        data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"
                                                        <?php echo ($class_item['class_id'] == ($note_data['class_id'] ?? ($_POST['class_id'] ?? ''))) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small>Classes will filter based on selected board.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="subject_id">Select Subject</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="subject_id" name="subject_id" required
                                                data-previous-value="<?php echo htmlspecialchars($note_data['subject_id'] ?? ''); ?>">
                                            <option value="">Select Subject</option>
                                            <?php foreach ($all_subjects as $subject_item): ?>
                                                <option value="<?php echo htmlspecialchars($subject_item['subject_id']); ?>"
                                                        data-class-id="<?php echo htmlspecialchars($subject_item['class_id']); ?>"
                                                        <?php echo ($subject_item['subject_id'] == ($note_data['subject_id'] ?? ($_POST['subject_id'] ?? ''))) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($subject_item['subject_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small>Subjects will filter based on selected class.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="chapter_id">Select Chapter</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="chapter_id" name="chapter_id" required
                                                data-previous-value="<?php echo htmlspecialchars($note_data['chapter_id'] ?? ''); ?>">
                                            <option value="">Select Chapter</option>
                                            <?php foreach ($all_chapters as $chapter_item): ?>
                                                <option value="<?php echo htmlspecialchars($chapter_item['chapter_id']); ?>"
                                                        data-subject-id="<?php echo htmlspecialchars($chapter_item['subject_id']); ?>"
                                                        <?php echo ($chapter_item['chapter_id'] == ($note_data['chapter_id'] ?? ($_POST['chapter_id'] ?? ''))) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($chapter_item['chapter_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small>Chapters will filter based on selected subject.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="note_title">Note Title</label>
                                    <div class="col-md-9">
                                        <input class="form-control" id="note_title" name="note_title" placeholder="e.g., Chapter 1 Summary" type="text"
                                               value="<?php echo htmlspecialchars($note_data['note_title'] ?? ($_POST['note_title'] ?? '')); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Current Note File:</label>
                                    <div class="col-md-9">
                                        <?php if (!empty($note_data['note_content']) && file_exists($notes_upload_base_dir . $note_data['note_content'])): ?>
                                            <p class="mb-2">
                                                <a href="<?php echo htmlspecialchars($notes_upload_base_url . $note_data['note_content']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="feather feather-file-text"></i> View Current File (<?php echo htmlspecialchars($note_data['note_content']); ?>)
                                                </a>
                                            </p>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_note_file" name="remove_note_file" value="1">
                                                <label class="form-check-label" for="remove_note_file">Remove current file</label>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted">No file currently uploaded.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="note_file">Upload New Note File (Optional):</label>
                                    <div class="col-md-9">
                                        <input id="note_file" name="note_file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx">
                                        <br><small class="text-muted">Upload a new file to replace the current one. Allowed formats: PDF, Word (doc/docx), PowerPoint (ppt/pptx)</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            <?php echo ($note_data['is_active'] ?? ($_POST['is_active'] ?? 1)) ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Note</button>
                                            <a href="notes-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="text-center">No note data available for editing.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// 5. Finally, include the footer
include 'footer.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Call for Board -> Class dependency
    setupDependentDropdown('board_id', 'class_id', 'boardId');
    // Call for Class -> Subject dependency
    setupDependentDropdown('class_id', 'subject_id', 'classId');
    // Call for Subject -> Chapter dependency
    setupDependentDropdown('subject_id', 'chapter_id', 'subjectId');

    // Manually trigger change on board_id after initial load to filter cascading dropdowns
    const boardSelect = document.getElementById('board_id');
    if(boardSelect) {
        boardSelect.dispatchEvent(new Event('change'));
    }
});
</script>