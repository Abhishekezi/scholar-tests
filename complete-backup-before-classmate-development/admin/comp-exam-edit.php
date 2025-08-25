<?php
// admin/competitive_exams/edit.php

// 1. Include DB connection first
// Path corrected assuming edit.php is in 'admin/competitive_exams/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming edit.php is in 'admin/competitive_exams/'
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
$exam_data = null;
$exam_id = null;

// Get exam ID from GET parameter
if (isset($_GET['id'])) {
    $exam_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing exam data
    $stmt_fetch = mysqli_prepare($conn, "SELECT exam_id, exam_name, description, is_active FROM competitive_exams WHERE exam_id = ?");
    mysqli_stmt_bind_param($stmt_fetch, "i", $exam_id);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $exam_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Competitive Exam not found for editing.";
        header("Location: comp-exam-list.php"); // Redirect back to list
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Competitive Exam ID specified for editing.";
    header("Location: comp-exam-list.php"); // Redirect back to list
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $exam_data) {
    $exam_id = mysqli_real_escape_string($conn, $_POST['exam_id']);
    $new_exam_name = trim($_POST['exam_name'] ?? '');
    $new_description = trim($_POST['description'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($new_exam_name)) {
        $message = '<div class="message error">Exam Name cannot be empty.</div>';
    } else {
        // Check if new exam name already exists (excluding the current exam)
        $stmt_check = mysqli_prepare($conn, "SELECT exam_id FROM competitive_exams WHERE exam_name = ? AND exam_id != ?");
        mysqli_stmt_bind_param($stmt_check, "si", $new_exam_name, $exam_id);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Another competitive exam with this name already exists.</div>';
        } else {
            // Prepare old data for history
            $old_data = json_encode([
                'exam_name' => $exam_data['exam_name'],
                'description' => $exam_data['description'],
                'is_active' => $exam_data['is_active']
            ]);

            // Update exam
            $stmt_update = mysqli_prepare($conn, "UPDATE competitive_exams SET exam_name = ?, description = ?, is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE exam_id = ?");
            mysqli_stmt_bind_param($stmt_update, "ssiii", $new_exam_name, $new_description, $new_is_active, $admin_id, $exam_id);

            if (mysqli_stmt_execute($stmt_update)) {
                // Update exam_data to reflect changes immediately on page
                $exam_data['exam_name'] = $new_exam_name;
                $exam_data['description'] = $new_description;
                $exam_data['is_active'] = $new_is_active;

                // Prepare new data for history
                $new_data = json_encode([
                    'exam_name' => $new_exam_name,
                    'description' => $new_description,
                    'is_active' => $new_is_active
                ]);

                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'competitive_exams';
                $action_type = 'update';
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $exam_id, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);
                
                $_SESSION['success_message'] = "Competitive Exam '" . htmlspecialchars($new_exam_name) . "' updated successfully!";
                header("Location: comp-exam-list.php"); // Redirect to list page after successful update
                exit();

            } else {
                $message = '<div class="message error">Error updating exam: ' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt_update);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Competitive Exams</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Edit Competitive Exam</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="comp-exam-list.php">Competitive Exams</a></li>
                <li class="breadcrumb-item active">Edit Exam</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Competitive Exam</h5>
                        <?php echo $message; ?>

                        <?php if ($exam_data): ?>
                            <form action="" method="POST">
                                <input type="hidden" name="exam_id" value="<?php echo htmlspecialchars($exam_data['exam_id']); ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="exam_name">Exam Name</label>
                                    <div class="col-md-6">
                                        <input class="form-control" id="exam_name" name="exam_name" placeholder="e.g., JEE Main, NEET, UPSC" type="text"
                                               value="<?php echo htmlspecialchars($exam_data['exam_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="description">Description</label>
                                    <div class="col-md-6">
                                        <textarea class="form-control" id="description" name="description" rows="4" placeholder="Brief description of the exam"><?php echo htmlspecialchars($exam_data['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            <?php echo $exam_data['is_active'] ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Exam</button>
                                            <a href="comp-exam-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="text-center">No exam data available for editing.</p>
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