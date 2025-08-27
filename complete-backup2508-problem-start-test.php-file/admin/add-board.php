<?php
// admin/add-board.php
// This file will now handle adding Academic Boards based on the design provided.

// 1. Include DB connection first
// Path corrected assuming add-board.php is in 'admin/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming add-board.php is in 'admin/'
include 'includes/auth.php';

// 3. Then include the header, which contains the HTML <head> and opening <body>/main-layout-wrapper
// Path corrected assuming add-board.php is in 'admin/'
include 'header.php';

// 4. Include the sidebar, which opens the .content-area div
// Path corrected assuming add-board.php is in 'admin/'
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in add-board.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---
// Define all roles that can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}
// Ensure only Super Admin or Sub Admin can access this page
//if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
//    header("Location: /scholar/admin/login.php"); // Adjust path if your login page is different
 //   exit();
//}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $board_name = trim($_POST['board_name'] ?? ''); // Use null coalescing operator for robustness
    // Get the value for is_active from the checkbox
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId(); // Get the ID of the logged-in admin

    if (empty($board_name)) {
        $message = '<div class="message error">Board Name cannot be empty.</div>';
    } else {
        // Check if board name already exists
        $stmt_check = mysqli_prepare($conn, "SELECT board_id FROM academic_boards WHERE board_name = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $board_name);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">An academic board with this name already exists.</div>';
        } else {
            // Insert new board, including is_active
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO academic_boards (board_name, is_active, created_by_user_id) VALUES (?, ?, ?)");
            // 'sii' for string (board_name), int (is_active), int (created_by_user_id)
            mysqli_stmt_bind_param($stmt_insert, "sii", $board_name, $is_active, $admin_id);

            if (mysqli_stmt_execute($stmt_insert)) {
                $new_board_id = mysqli_insert_id($conn); // Get the ID of the newly inserted board
                $message = '<div class="message success">Academic Board added successfully!</div>';

                // Insert into history table
                // Note: The history table should exist in your 'scholarstest' database
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                $table_name = 'academic_boards';
                $action_type = 'create';
                $new_data = json_encode([
                    'board_name' => $board_name,
                    'is_active' => $is_active
                ]);
                mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_board_id, $action_type, $admin_id, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                // Clear form after successful submission
                $_POST = array();
            } else {
                $message = '<div class="message error">Error adding board: ' . mysqli_error($conn) . '</div>';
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
                    <h6 class="page-title-heading mr-0 mr-r-5">Academic Board</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/scholar/admin/index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="/scholar/admin/academic_boards/list.php">Academic Boards</a></li>
                        <li class="breadcrumb-item active">Add Board</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Academic Board</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_name">Board Name</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="board_name" name="board_name" placeholder="Education Board Name" type="text"
                                                   value="<?php echo htmlspecialchars($_POST['board_name'] ?? ''); ?>" required>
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
                                                <a href="board-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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