<?php
// admin/subjects/edit.php

include 'includes/db.php';
include 'includes/auth.php';

if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    die('Database connection error.');
}

include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php';
}

$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';
$subject_data = null;
$subject_id = $_GET['id'] ?? null;

// --- Fetch data for all dropdowns ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);

if (!$subject_id) {
    $_SESSION['error_message'] = "No Subject ID specified for editing.";
    header("Location: subject-list.php");
    exit();
}

// --- Fetch existing subject data (including exam_id and board_id) ---
$stmt_fetch = mysqli_prepare($conn, "SELECT s.subject_id, s.class_id, s.exam_id, s.subject_name, s.is_active, c.board_id
                                    FROM subjects s
                                    LEFT JOIN classes c ON s.class_id = c.class_id
                                    WHERE s.subject_id = ?");
mysqli_stmt_bind_param($stmt_fetch, "i", $subject_id);
mysqli_stmt_execute($stmt_fetch);
$result_fetch = mysqli_stmt_get_result($stmt_fetch);

if (mysqli_num_rows($result_fetch) > 0) {
    $subject_data = mysqli_fetch_assoc($result_fetch);
} else {
    $_SESSION['error_message'] = "Subject not found for editing.";
    header("Location: subject-list.php");
    exit();
}
mysqli_stmt_close($stmt_fetch);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $subject_data) {
    $subject_id_post = $_POST['subject_id'];
    $subject_type = $_POST['subject_type'] ?? 'academic';
    $new_subject_name = trim($_POST['subject_name'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();
    
    $new_class_id = null;
    $new_exam_id = null;
    $new_data_context = [];

    // Validation
    if ($subject_type === 'academic') {
        $new_class_id = $_POST['class_id'] ?? null;
        if (empty($new_class_id) || empty($new_subject_name)) {
            $message = '<div class="message error">Class and Subject Name are required for academic subjects.</div>';
        } else {
            $stmt_check_subject = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE class_id = ? AND subject_name = ? AND subject_id != ?");
            mysqli_stmt_bind_param($stmt_check_subject, "isi", $new_class_id, $new_subject_name, $subject_id_post);
            $new_data_context = ['class_id' => $new_class_id];
        }
    } else { // competitive
        $new_exam_id = $_POST['exam_id'] ?? null;
        if (empty($new_exam_id) || empty($new_subject_name)) {
            $message = '<div class="message error">Exam and Subject Name are required for competitive subjects.</div>';
        } else {
            $stmt_check_subject = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE exam_id = ? AND subject_name = ? AND subject_id != ?");
            mysqli_stmt_bind_param($stmt_check_subject, "isi", $new_exam_id, $new_subject_name, $subject_id_post);
            $new_data_context = ['exam_id' => $new_exam_id];
        }
    }

    if (empty($message)) {
        mysqli_stmt_execute($stmt_check_subject);
        mysqli_stmt_store_result($stmt_check_subject);

        if (mysqli_stmt_num_rows($stmt_check_subject) > 0) {
            $message = '<div class="message error">A subject with this name already exists for the selected context.</div>';
        } else {
            $old_data = json_encode([
                'class_id' => $subject_data['class_id'],
                'exam_id' => $subject_data['exam_id'],
                'subject_name' => $subject_data['subject_name'],
                'is_active' => $subject_data['is_active']
            ]);

            $stmt_update = mysqli_prepare($conn, "UPDATE subjects SET class_id = ?, exam_id = ?, subject_name = ?, is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE subject_id = ?");
            mysqli_stmt_bind_param($stmt_update, "iisiii", $new_class_id, $new_exam_id, $new_subject_name, $new_is_active, $admin_id, $subject_id_post);

            if (mysqli_stmt_execute($stmt_update)) {
                $new_data = json_encode(array_merge($new_data_context, [
                    'subject_name' => $new_subject_name,
                    'is_active' => $new_is_active
                ]));
                
                $table_name = 'subjects';
                $action_type = 'update';
                
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $subject_id_post, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);
                
                $_SESSION['success_message'] = "Subject updated successfully!";
                header("Location: subject-list.php");
                exit();
            } else {
                $message = '<div class="message error">Error updating subject: ' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt_update);
        }
        mysqli_stmt_close($stmt_check_subject);
    }
}

$current_subject_type = !empty($subject_data['class_id']) ? 'academic' : 'competitive';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Subjects</h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="subject-list.php">Subjects</a></li>
                <li class="breadcrumb-item active">Edit Subject</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Subject</h5>
                        <?php echo $message; ?>

                        <?php if ($subject_data): ?>
                            <form action="subject-edit.php?id=<?php echo $subject_id; ?>" method="POST">
                                <input type="hidden" name="subject_id" value="<?php echo htmlspecialchars($subject_data['subject_id']); ?>">
                                
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Subject Type</label>
                                    <div class="col-md-9">
                                        <div class="radio-inline">
                                            <label class="form-check-label">
                                                <input class="form-check-input" type="radio" name="subject_type" value="academic" <?php echo ($current_subject_type === 'academic') ? 'checked' : ''; ?>> Academic
                                            </label>
                                        </div>
                                        <div class="radio-inline">
                                            <label class="form-check-label">
                                                <input class="form-check-input" type="radio" name="subject_type" value="competitive" <?php echo ($current_subject_type === 'competitive') ? 'checked' : ''; ?>> Competitive
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div id="academic_fields" style="<?php echo ($current_subject_type !== 'academic') ? 'display:none;' : ''; ?>">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="board_id" name="board_id">
                                                <option value="">Select Board</option>
                                                <?php foreach ($all_boards as $board): ?>
                                                    <option value="<?php echo htmlspecialchars($board['board_id']); ?>" <?php echo ($board['board_id'] == $subject_data['board_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($board['board_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="class_id" name="class_id" 
                                                    data-previous-value="<?php echo htmlspecialchars($subject_data['class_id'] ?? ''); ?>">
                                                <option value="">Select Class</option>
                                                <?php foreach ($all_classes as $class_item): ?>
                                                    <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>" data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>" <?php echo ($class_item['class_id'] == $subject_data['class_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div id="competitive_fields" style="<?php echo ($current_subject_type !== 'competitive') ? 'display:none;' : ''; ?>">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="exam_id">Select Competitive Exam</label>
                                        <div class="col-md-3">
                                            <select class="form-control" name="exam_id">
                                                <option value="">Select Exam</option>
                                                <?php foreach ($all_exams as $exam): ?>
                                                    <option value="<?php echo htmlspecialchars($exam['exam_id']); ?>" <?php echo ($exam['exam_id'] == $subject_data['exam_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($exam['exam_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="subject_name">Subject Name</label>
                                    <div class="col-md-3">
                                        <input class="form-control" id="subject_name" name="subject_name" type="text" value="<?php echo htmlspecialchars($subject_data['subject_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Status</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" name="is_active" value="1" <?php echo $subject_data['is_active'] ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Subject</button>
                                            <a href="subject-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const academicFields = document.getElementById('academic_fields');
    const competitiveFields = document.getElementById('competitive_fields');
    const academicSelects = academicFields.querySelectorAll('select');
    const competitiveSelect = competitiveFields.querySelector('select');

    function toggleFields() {
        const selectedType = document.querySelector('input[name="subject_type"]:checked').value;
        
        if (selectedType === 'academic') {
            academicFields.style.display = 'block';
            competitiveFields.style.display = 'none';
            academicSelects.forEach(select => select.required = true);
            competitiveSelect.required = false;
        } else {
            academicFields.style.display = 'none';
            competitiveFields.style.display = 'block';
            competitiveSelect.required = true;
            academicSelects.forEach(select => select.required = false);
        }
    }

    document.querySelectorAll('input[name="subject_type"]').forEach(radio => {
        radio.addEventListener('change', toggleFields);
    });

    toggleFields();

    if (typeof setupDependentDropdown === 'function') {
        const boardDropdown = document.getElementById('board_id');
        const classDropdown = document.getElementById('class_id');
        
        // 1. Get the correct class ID that should be selected.
        const intendedClassId = classDropdown.getAttribute('data-previous-value');
        
        // 2. Set up the filtering function.
        setupDependentDropdown('board_id', 'class_id', 'boardId');

        // 3. Trigger the filter to show only the relevant classes.
        boardDropdown.dispatchEvent(new Event('change'));

        // 4. IMPORTANT: After the filter has run, set the value back to the correct ID.
        if (intendedClassId) {
            classDropdown.value = intendedClassId;
        }
    }
});
</script>