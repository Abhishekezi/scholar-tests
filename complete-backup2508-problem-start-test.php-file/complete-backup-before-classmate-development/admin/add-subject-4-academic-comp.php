<?php
// admin/subjects/add.php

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

// Define all roles that can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';

// --- MODIFIED: Fetch data for all dropdowns ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
// --- NEW: Fetch competitive exams ---
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);


// --- MODIFIED: Handle POST request for both subject types ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_type = $_POST['subject_type'] ?? 'academic';
    $subject_name = trim($_POST['subject_name'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();
    
    $class_id = null;
    $exam_id = null;
    $new_data_context = []; // For history log

    // Validation based on subject type
    if ($subject_type === 'academic') {
        $board_id = $_POST['board_id'] ?? null;
        $class_id = $_POST['class_id'] ?? null;
        if (empty($board_id) || empty($class_id) || empty($subject_name)) {
            $message = '<div class="message error">Academic Board, Class, and Subject Name are required.</div>';
        } else {
             // Check if subject name already exists under this class
            $stmt_check_subject = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE class_id = ? AND subject_name = ?");
            mysqli_stmt_bind_param($stmt_check_subject, "is", $class_id, $subject_name);
            $new_data_context = ['class_id' => $class_id];
        }
    } elseif ($subject_type === 'competitive') {
        $exam_id = $_POST['exam_id'] ?? null;
        if (empty($exam_id) || empty($subject_name)) {
            $message = '<div class="message error">Competitive Exam and Subject Name are required.</div>';
        } else {
            // Check if subject name already exists under this exam
            $stmt_check_subject = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE exam_id = ? AND subject_name = ?");
            mysqli_stmt_bind_param($stmt_check_subject, "is", $exam_id, $subject_name);
            $new_data_context = ['exam_id' => $exam_id];
        }
    } else {
        $message = '<div class="message error">Invalid subject type selected.</div>';
    }

    if (empty($message)) { // Proceed if initial validation passed
        mysqli_stmt_execute($stmt_check_subject);
        mysqli_stmt_store_result($stmt_check_subject);

        if (mysqli_stmt_num_rows($stmt_check_subject) > 0) {
            $message = '<div class="message error">A subject with this name already exists for the selected ' . ($subject_type === 'academic' ? 'class.' : 'exam.') . '</div>';
        } else {
            // Insert new subject with either class_id or exam_id
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO subjects (class_id, exam_id, subject_name, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "iisii", $class_id, $exam_id, $subject_name, $is_active, $admin_id);

            if (mysqli_stmt_execute($stmt_insert)) {
                $new_subject_id = mysqli_insert_id($conn);
                
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                $table_name = 'subjects';
                $action_type = 'create';
                $new_data = json_encode(array_merge($new_data_context, [
                    'subject_name' => $subject_name,
                    'is_active' => $is_active
                ]));
                mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_subject_id, $action_type, $admin_id, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                $_SESSION['success_message'] = "Subject '" . htmlspecialchars($subject_name) . "' added successfully!";
                header("Location: subject-list.php");
                exit();
            } else {
                $message = '<div class="message error">Error adding subject: ' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check_subject);
    }
}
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
                <li class="breadcrumb-item active">Add Subject</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add Subject</h5>
                        <?php echo $message; ?>
                        <form action="add-subject.php" method="POST">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Subject Type</label>
                                <div class="col-md-9">
                                    <div class="radio-inline">
                                        <label class="form-check-label">
                                            <input class="form-check-input" type="radio" name="subject_type" value="academic" checked> Academic
                                        </label>
                                    </div>
                                    <div class="radio-inline">
                                        <label class="form-check-label">
                                            <input class="form-check-input" type="radio" name="subject_type" value="competitive"> Competitive
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="academic_fields">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="board_id" name="board_id">
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo htmlspecialchars($board['board_id']); ?>">
                                                    <?php echo htmlspecialchars($board['board_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="class_id" name="class_id">
                                            <option value="">Select Class</option>
                                            <?php foreach ($all_classes as $class_item): ?>
                                                <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>" data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>">
                                                    <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small>Classes will filter based on selected board.</small>
                                    </div>
                                </div>
                            </div>

                            <div id="competitive_fields" style="display:none;">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="exam_id">Select Competitive Exam</label>
                                    <div class="col-md-3">
                                        <select class="form-control" name="exam_id">
                                            <option value="">Select Exam</option>
                                            <?php foreach ($all_exams as $exam): ?>
                                                <option value="<?php echo htmlspecialchars($exam['exam_id']); ?>">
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
                                    <input class="form-control" id="subject_name" name="subject_name" placeholder="Subject Name" type="text" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                <div class="col-md-1.5">
                                    <input type="checkbox" id="is_active" name="is_active" value="1" checked> Active
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <div class="form-group row">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Submit</button>
                                        <a href="subject-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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
    // Logic for toggling fields based on Subject Type
    const academicFields = document.getElementById('academic_fields');
    const competitiveFields = document.getElementById('competitive_fields');
    
    // Also select the inputs inside the fields
    const academicSelects = academicFields.querySelectorAll('select');
    const competitiveSelect = competitiveFields.querySelector('select');

    document.querySelectorAll('input[name="subject_type"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'academic') {
                academicFields.style.display = 'block';
                competitiveFields.style.display = 'none';
                
                // Make academic fields required and competitive fields not required
                academicSelects.forEach(select => select.required = true);
                competitiveSelect.required = false;

            } else { // competitive
                academicFields.style.display = 'none';
                competitiveFields.style.display = 'block';

                // Make competitive field required and academic fields not required
                competitiveSelect.required = true;
                academicSelects.forEach(select => select.required = false);
            }
        });
    });

    // Trigger change event on page load to set initial state
    document.querySelector('input[name="subject_type"]:checked').dispatchEvent(new Event('change'));

    // Existing script for Board -> Class dependency
    // Ensure this function exists in your assets, e.g., in footer.php or a script file
    if (typeof setupDependentDropdown === 'function') {
        setupDependentDropdown('board_id', 'class_id', 'boardId');
    }
});
</script>