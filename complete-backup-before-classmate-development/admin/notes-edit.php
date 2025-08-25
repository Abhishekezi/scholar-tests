<?php
// admin/chapter_notes/edit.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in edit.php: " . mysqli_connect_error());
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
$note_data = null;
$note_id = null;

// Fetch all active academic boards, classes, subjects, and chapters for the dropdowns
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

// Define the base path for uploaded notes files
$notes_upload_base_url = '/scholar-final/uploads/notes/';
$notes_upload_base_dir = $_SERVER['DOCUMENT_ROOT'] . $notes_upload_base_url;


// Get note ID from GET parameter
if (isset($_GET['id'])) {
    $note_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing note data along with its chapter's subject_id, class_id, and board_id for dropdown pre-selection
    $stmt_fetch = mysqli_prepare($conn, "SELECT cn.note_id, cn.chapter_id, cn.note_title, cn.note_content, cn.is_active, ch.subject_id, s.class_id, c.board_id
                                        FROM chapter_notes cn
                                        LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id
                                        LEFT JOIN subjects s ON ch.subject_id = s.subject_id
                                        LEFT JOIN classes c ON s.class_id = c.class_id
                                        WHERE cn.note_id = ?");
    mysqli_stmt_bind_param($stmt_fetch, "i", $note_id);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $note_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Chapter Note not found for editing.";
        header("Location: notes-list.php"); // Redirect back to list
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Chapter Note ID specified for editing.";
    header("Location: notes-list.php"); // Redirect back to list
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $note_data) {
    $note_id_post = mysqli_real_escape_string($conn, $_POST['note_id']); // Ensure ID is from POST
    $new_board_id = $_POST['board_id'] ?? null;
    $new_class_id = $_POST['class_id'] ?? null;
    $new_subject_id = $_POST['subject_id'] ?? null;
    $new_chapter_id = $_POST['chapter_id'] ?? null;
    $new_note_title = trim($_POST['note_title'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $remove_current_file = isset($_POST['remove_note_file']) ? 1 : 0; // Check if user wants to remove file
    $admin_id = getCurrentAdminId();

    $note_file_path = $note_data['note_content']; // Keep existing file path by default

    // Basic validation
    if (empty($new_board_id) || empty($new_class_id) || empty($new_subject_id) || empty($new_chapter_id) || empty($new_note_title)) {
        $message = '<div class="message error">All selections (Board, Class, Subject, Chapter) and Note Title are required.</div>';
    } else {
        // Validate hierarchy
        $stmt_check_parent = mysqli_prepare($conn, "SELECT ch.chapter_id FROM chapters ch LEFT JOIN subjects sub ON ch.subject_id = sub.subject_id LEFT JOIN classes cl ON sub.class_id = cl.class_id LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id WHERE ch.chapter_id = ? AND ch.subject_id = ? AND sub.class_id = ? AND cl.board_id = ? AND ch.is_active = 1 AND sub.is_active = 1 AND cl.is_active = 1 AND ab.is_active = 1");
        mysqli_stmt_bind_param($stmt_check_parent, "iiii", $new_chapter_id, $new_subject_id, $new_class_id, $new_board_id);
        mysqli_stmt_execute($stmt_check_parent);
        mysqli_stmt_store_result($stmt_check_parent);
        if (mysqli_stmt_num_rows($stmt_check_parent) == 0) {
            $message = '<div class="message error">Selected Academic Board, Class, Subject, or Chapter is invalid or inactive.</div>';
        } else {
            // Check if note title already exists under this chapter (excluding the current note being edited)
            $stmt_check_note = mysqli_prepare($conn, "SELECT note_id FROM chapter_notes WHERE chapter_id = ? AND note_title = ? AND note_id != ?");
            mysqli_stmt_bind_param($stmt_check_note, "isi", $new_chapter_id, $new_note_title, $note_id_post);
            mysqli_stmt_execute($stmt_check_note);
            mysqli_stmt_store_result($stmt_check_note);

            if (mysqli_stmt_num_rows($stmt_check_note) > 0) {
                $message = '<div class="message error">A note with this title already exists under the selected chapter.</div>';
            } else {
                // --- FILE UPLOAD LOGIC for update ---
                if (isset($_FILES['note_file']) && $_FILES['note_file']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp_name = $_FILES['note_file']['tmp_name'];
                    $file_name = basename($_FILES['note_file']['name']);
                    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];

                    if (in_array($file_extension, $allowed_extensions)) {
                        $new_file_name = uniqid('note_') . '.' . $file_extension;
                        $upload_path = $notes_upload_base_dir . $new_file_name;

                        if (move_uploaded_file($file_tmp_name, $upload_path)) {
                            // Delete old file if a new one was successfully uploaded
                            if (!empty($note_data['note_content']) && file_exists($notes_upload_base_dir . $note_data['note_content'])) {
                                unlink($notes_upload_base_dir . $note_data['note_content']);
                            }
                            $note_file_path = $new_file_name;
                        } else {
                            $message = '<div class="message error">Error uploading new file. Please try again.</div>';
                        }
                    } else {
                        $message = '<div class="message error">Invalid file type. Only PDF, Word (doc/docx), PPT (ppt/pptx) files are allowed.</div>';
                    }
                } elseif ($remove_current_file && !empty($note_data['note_content'])) { // User explicitly checked to remove file
                    if (file_exists($notes_upload_base_dir . $note_data['note_content'])) {
                        unlink($notes_upload_base_dir . $note_data['note_content']);
                    }
                    $note_file_path = NULL; // Set path to NULL in DB
                }
                // --- END FILE UPLOAD LOGIC ---

                if (empty($message)) { // Proceed only if no file upload errors
                    // Prepare old data for history
                    $old_data = json_encode([
                        'chapter_id' => $note_data['chapter_id'],
                        'note_title' => $note_data['note_title'],
                        'note_content' => $note_data['note_content'],
                        'is_active' => $note_data['is_active']
                    ]);

                    // Update note
                    $stmt_update = mysqli_prepare($conn, "UPDATE chapter_notes SET chapter_id = ?, note_title = ?, note_content = ?, is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE note_id = ?");
                    mysqli_stmt_bind_param($stmt_update, "issiii", $new_chapter_id, $new_note_title, $note_file_path, $new_is_active, $admin_id, $note_id_post);

                    if (mysqli_stmt_execute($stmt_update)) {
                        // Re-fetch updated data for form display
                        $stmt_fetch_updated = mysqli_prepare($conn, "SELECT cn.note_id, cn.chapter_id, cn.note_title, cn.note_content, cn.is_active, ch.subject_id, s.class_id, c.board_id
                                                                    FROM chapter_notes cn
                                                                    LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id
                                                                    LEFT JOIN subjects s ON ch.subject_id = s.subject_id
                                                                    LEFT JOIN classes c ON s.class_id = c.class_id
                                                                    WHERE cn.note_id = ?");
                        mysqli_stmt_bind_param($stmt_fetch_updated, "i", $note_id_post);
                        mysqli_stmt_execute($stmt_fetch_updated);
                        $result_fetch_updated = mysqli_stmt_get_result($stmt_fetch_updated);
                        $note_data = mysqli_fetch_assoc($result_fetch_updated); // Update the data shown on the form
                        mysqli_stmt_close($stmt_fetch_updated);

                        // Prepare new data for history
                        $new_data = json_encode([
                            'chapter_id' => $new_chapter_id,
                            'note_title' => $new_note_title,
                            'note_content' => $note_file_path,
                            'is_active' => $new_is_active
                        ]);

                        // Insert into history table
                        $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                        $table_name = 'chapter_notes';
                        $action_type = 'update';
                        mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $note_id_post, $action_type, $admin_id, $old_data, $new_data);
                        mysqli_stmt_execute($stmt_history);
                        mysqli_stmt_close($stmt_history);
                        
                        $_SESSION['success_message'] = "Note '" . htmlspecialchars($new_note_title) . "' updated successfully!";
                        header("Location: notes-list.php"); // Redirect to list page after successful update
                        exit();

                    } else {
                        $message = '<div class="message error">Error updating note: ' . mysqli_error($conn) . '</div>';
                    }
                    mysqli_stmt_close($stmt_update);
                }
            }
            mysqli_stmt_close($stmt_check_note);
        }
        mysqli_stmt_close($stmt_check_parent);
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