<?php
// admin/chapter_notes/add.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in add.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Ensure user is logged in and is an admin
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';

// Fetch all active academic boards, classes, subjects, and chapters for the dropdowns
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // *** FIX STARTS HERE: REFINED OWNERSHIP LOGIC ***
    $owner_id = NULL; // Default for admins
    $can_proceed = true;
    $current_user_id = $_SESSION['user_id'];
    $current_user_role = $_SESSION['role'];

    if ($current_user_role == 'institute') {
        // If the user is an institute, they are the owner.
        $owner_id = $current_user_id;
    } elseif ($current_user_role == 'teacher') {
        // If the user is a teacher, we need to find their institute.
        $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_teacher, "i", $current_user_id);
        mysqli_stmt_execute($stmt_teacher);
        $result_teacher = mysqli_stmt_get_result($stmt_teacher);
        $teacher_data = mysqli_fetch_assoc($result_teacher);
        mysqli_stmt_close($stmt_teacher);

        if ($teacher_data && !empty($teacher_data['institute_id'])) {
            // The owner is the teacher's institute.
            $owner_id = $teacher_data['institute_id'];
        } else {
            // This is a teacher not mapped to any institute. They cannot add notes.
            $message = '<div class="message error">Error: You are not associated with an institute and cannot add notes.</div>';
            $can_proceed = false;
        }
    }
    // For super_admin and sub_admin, $owner_id remains NULL as intended.
    // *** FIX ENDS HERE ***

    if ($can_proceed) {
        $board_id = $_POST['board_id'] ?? null;
        $class_id = $_POST['class_id'] ?? null;
        $subject_id = $_POST['subject_id'] ?? null;
        $chapter_id = $_POST['chapter_id'] ?? null;
        $note_title = trim($_POST['note_title'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $admin_id = getCurrentAdminId(); // This is the 'created_by_user_id'

        // File upload specific variable
        $note_file_path = null;

        // Basic validation
        if (empty($board_id) || empty($class_id) || empty($subject_id) || empty($chapter_id) || empty($note_title)) {
            $message = '<div class="message error">All selections (Board, Class, Subject, Chapter) and Note Title are required.</div>';
        } elseif (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] !== UPLOAD_ERR_OK) {
            $message = '<div class="message error">No file uploaded or file upload error.</div>';
        } else {
            // Validate chapter_id
            $stmt_check_chapter = mysqli_prepare($conn, "SELECT chapter_id FROM chapters WHERE chapter_id = ? AND is_active = 1");
            mysqli_stmt_bind_param($stmt_check_chapter, "i", $chapter_id);
            mysqli_stmt_execute($stmt_check_chapter);
            mysqli_stmt_store_result($stmt_check_chapter);
            if (mysqli_stmt_num_rows($stmt_check_chapter) == 0) {
                $message = '<div class="message error">Selected chapter is invalid or inactive.</div>';
            } else {
                // --- FILE UPLOAD LOGIC ---
                $file_tmp_name = $_FILES['note_file']['tmp_name'];
                $file_name = basename($_FILES['note_file']['name']);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('note_') . '.' . $file_extension;
                    $upload_dir = __DIR__ . '/scholar-final/uploads/notes/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $upload_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        $note_file_path = $new_file_name;
                    } else {
                        $message = '<div class="message error">Error moving uploaded file. Please try again.</div>';
                    }
                } else {
                    $message = '<div class="message error">Invalid file type. Only PDF, Word (doc/docx), PPT (ppt/pptx) files are allowed.</div>';
                }
                // --- END FILE UPLOAD LOGIC ---

                if (empty($message) && $note_file_path) {
                    $stmt_insert = mysqli_prepare($conn, "INSERT INTO chapter_notes (chapter_id, note_title, note_content, is_active, created_by_user_id, owner_id) VALUES (?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_insert, "issiii", $chapter_id, $note_title, $note_file_path, $is_active, $admin_id, $owner_id);

                    if (mysqli_stmt_execute($stmt_insert)) {
                        $new_note_id = mysqli_insert_id($conn);

                        $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                        $table_name = 'chapter_notes';
                        $action_type = 'create';
                        $new_data = json_encode([
                            'chapter_id' => $chapter_id,
                            'note_title' => $note_title,
                            'note_file' => $note_file_path,
                            'is_active' => $is_active,
                            'owner_id' => $owner_id
                        ]);
                        mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_note_id, $action_type, $admin_id, $new_data);
                        mysqli_stmt_execute($stmt_history);
                        mysqli_stmt_close($stmt_history);

                        $_SESSION['success_message'] = "Note '" . htmlspecialchars($note_title) . "' added successfully!";
                        header("Location: notes-list.php");
                        exit();

                    } else {
                        $message = '<div class="message error">Error adding note: ' . mysqli_error($conn) . '</div>';
                        if (file_exists($upload_path)) {
                            unlink($upload_path);
                        }
                    }
                    mysqli_stmt_close($stmt_insert);
                }
            }
            mysqli_stmt_close($stmt_check_chapter);
        }
    }
}
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Chapter Notes</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="notes-list.php">Chapter Notes</a></li>
                        <li class="breadcrumb-item active">Add Note</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Chapter Note</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST" enctype="multipart/form-data">
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="board_id" name="board_id" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['board_id'] ?? ''); ?>">
                                                <option value="">Select Board</option>
                                                <?php foreach ($all_boards as $board): ?>
                                                    <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                            <?php echo (isset($_POST['board_id']) && $_POST['board_id'] == $board['board_id']) ? 'selected' : ''; ?>>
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
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['class_id'] ?? ''); ?>">
                                                <option value="">Select Class</option>
                                                <?php foreach ($all_classes as $class_item): ?>
                                                    <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>"
                                                            data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"
                                                            <?php echo (isset($_POST['class_id']) && $_POST['class_id'] == $class_item['class_id']) ? 'selected' : ''; ?>>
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
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['subject_id'] ?? ''); ?>">
                                                <option value="">Select Subject</option>
                                                <?php foreach ($all_subjects as $subject_item): ?>
                                                    <option value="<?php echo htmlspecialchars($subject_item['subject_id']); ?>"
                                                            data-class-id="<?php echo htmlspecialchars($subject_item['class_id']); ?>"
                                                            <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $subject_item['subject_id']) ? 'selected' : ''; ?>>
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
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['chapter_id'] ?? ''); ?>">
                                                <option value="">Select Chapter</option>
                                                <?php foreach ($all_chapters as $chapter_item): ?>
                                                    <option value="<?php echo htmlspecialchars($chapter_item['chapter_id']); ?>"
                                                            data-subject-id="<?php echo htmlspecialchars($chapter_item['subject_id']); ?>"
                                                            <?php echo (isset($_POST['chapter_id']) && $_POST['chapter_id'] == $chapter_item['chapter_id']) ? 'selected' : ''; ?>>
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
                                                   value="<?php echo htmlspecialchars($_POST['note_title'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="note_file">Upload Note File</label>
                                        <div class="col-md-9">
                                            <input id="note_file" name="note_file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx" required>
                                            <br><small class="text-muted">Allowed formats: PDF, Word (doc/docx), PowerPoint (ppt/pptx)</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                        <div class="col-md-1.5">
                                            <input type="checkbox" id="is_active" name="is_active" value="1"
                                                <?php echo (($_POST['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>> Active
                                        </div>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Submit</button>
                                                <a href="notes-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            </div>
                        </div>
                </div>
                </div>
            </main>
        </div>
    <?php include 'footer.php'; ?>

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