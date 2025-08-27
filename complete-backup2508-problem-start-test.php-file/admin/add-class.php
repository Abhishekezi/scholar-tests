<?php
// admin/classes/add.php

// 1. Include DB connection first
// Path corrected assuming add.php is in 'admin/classes/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming add.php is in 'admin/classes/'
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

// Ensure only Super Admin or Sub Admin can access this page
// --- END CRITICAL CONNECTION CHECK ---
// Define all roles that can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';

// Fetch all active academic boards for the dropdown
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $board_id = $_POST['board_id'] ?? null;
    $class_name = trim($_POST['class_name'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($board_id) || empty($class_name)) {
        $message = '<div class="message error">Academic Board and Class Name are required.</div>';
    } else {
        // Check if board_id is valid and active
        $stmt_check_board = mysqli_prepare($conn, "SELECT board_id FROM academic_boards WHERE board_id = ? AND is_active = 1");
        mysqli_stmt_bind_param($stmt_check_board, "i", $board_id);
        mysqli_stmt_execute($stmt_check_board);
        mysqli_stmt_store_result($stmt_check_board);
        if (mysqli_stmt_num_rows($stmt_check_board) == 0) {
            $message = '<div class="message error">Selected Academic Board is invalid or inactive.</div>';
        } else {
            // Check if class name already exists under this board
            $stmt_check_class = mysqli_prepare($conn, "SELECT class_id FROM classes WHERE board_id = ? AND class_name = ?");
            mysqli_stmt_bind_param($stmt_check_class, "is", $board_id, $class_name);
            mysqli_stmt_execute($stmt_check_class);
            mysqli_stmt_store_result($stmt_check_class);

            if (mysqli_stmt_num_rows($stmt_check_class) > 0) {
                $message = '<div class="message error">A class with this name already exists under the selected board.</div>';
            } else {
                // Insert new class
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO classes (board_id, class_name, is_active, created_by_user_id) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_insert, "isii", $board_id, $class_name, $is_active, $admin_id);

                if (mysqli_stmt_execute($stmt_insert)) {
                    $new_class_id = mysqli_insert_id($conn);
                    
                    // Insert into history table
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    $table_name = 'classes';
                    $action_type = 'create';
                    $new_data = json_encode([
                        'board_id' => $board_id,
                        'class_name' => $class_name,
                        'is_active' => $is_active
                    ]);
                    mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_class_id, $action_type, $admin_id, $new_data);
                    mysqli_stmt_execute($stmt_history);
                    mysqli_stmt_close($stmt_history);

                    // Redirect after successful submission
                    $_SESSION['success_message'] = "Class '" . htmlspecialchars($class_name) . "' added successfully under selected board!";
                    header("Location: class-list.php"); // Redirect to the list page for classes
                    exit();

                } else {
                    $message = '<div class="message error">Error adding class: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt_insert);
            }
            mysqli_stmt_close($stmt_check_class);
        }
        mysqli_stmt_close($stmt_check_board);
    }
}
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Classes</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="class-list.php">Classes</a></li>
                        <li class="breadcrumb-item active">Add Class</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Class</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="board_id" name="board_id" required>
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
                                        <label class="col-md-3 col-form-label" for="class_name">Class Name</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="class_name" name="class_name" placeholder="Class Name" type="text"
                                                   value="<?php echo htmlspecialchars($_POST['class_name'] ?? ''); ?>" required>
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
                                                <a href="class-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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