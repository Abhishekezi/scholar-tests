<?php
// admin/competitive_exams/add.php

// 1. Include DB connection first
// Path corrected assuming add.php is in 'admin/competitive_exams/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming add.php is in 'admin/competitive_exams/'
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in add-comp-exam.php: " . mysqli_connect_error());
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

// Ensure only Super Admin or Sub Admin can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_name = trim($_POST['exam_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($exam_name)) {
        $message = '<div class="message error">Exam Name cannot be empty.</div>';
    } else {
        // Check if exam name already exists
        $stmt_check = mysqli_prepare($conn, "SELECT exam_id FROM competitive_exams WHERE exam_name = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $exam_name);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">A competitive exam with this name already exists.</div>';
        } else {
            // Insert new competitive exam
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO competitive_exams (exam_name, description, is_active, created_by_user_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "ssii", $exam_name, $description, $is_active, $admin_id);

            if (mysqli_stmt_execute($stmt_insert)) {
                $new_exam_id = mysqli_insert_id($conn);
                
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                $table_name = 'competitive_exams';
                $action_type = 'create';
                $new_data = json_encode([
                    'exam_name' => $exam_name,
                    'description' => $description,
                    'is_active' => $is_active
                ]);
                mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_exam_id, $action_type, $admin_id, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                // Redirect after successful submission
                $_SESSION['success_message'] = "Competitive Exam '" . htmlspecialchars($exam_name) . "' added successfully!";
                header("Location: comp-exam-list.php"); // Redirect to the list page
                exit();

            } else {
                $message = '<div class="message error">Error adding competitive exam: ' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Competitive Exams</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="comp-exam-list.php">Competitive Exams</a></li>
                        <li class="breadcrumb-item active">Add Exam</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Competitive Exam</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="exam_name">Exam Name</label>
                                        <div class="col-md-6">
                                            <input class="form-control" id="exam_name" name="exam_name" placeholder="e.g., JEE Main, NEET, UPSC" type="text"
                                                   value="<?php echo htmlspecialchars($_POST['exam_name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="description">Description</label>
                                        <div class="col-md-6">
                                            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Brief description of the exam"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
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
                                                <a href="comp-exam-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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