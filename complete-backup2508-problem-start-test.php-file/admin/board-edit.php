<?php
// admin/academic_boards/edit.php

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
// --- END CRITICAL CONNECTION CHECK ---
// Define all roles that can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';
$board_data = null;
$board_id = null;

// Get board ID from GET parameter
if (isset($_GET['id'])) {
    $board_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing board data
    $stmt_fetch = mysqli_prepare($conn, "SELECT board_id, board_name, is_active FROM academic_boards WHERE board_id = ?");
    mysqli_stmt_bind_param($stmt_fetch, "i", $board_id);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $board_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Academic Board not found for editing.";
        header("Location: board-list.php"); // Redirect back to list
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Academic Board ID specified for editing.";
    header("Location: board-list.php"); // Redirect back to list
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $board_data) {
    $board_id = mysqli_real_escape_string($conn, $_POST['board_id']);
    $new_board_name = trim($_POST['board_name'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($new_board_name)) {
        $message = '<div class="message error">Board Name cannot be empty.</div>';
    } else {
        // Check if new board name already exists (excluding the current board)
        $stmt_check = mysqli_prepare($conn, "SELECT board_id FROM academic_boards WHERE board_name = ? AND board_id != ?");
        mysqli_stmt_bind_param($stmt_check, "si", $new_board_name, $board_id);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Another academic board with this name already exists.</div>';
        } else {
            // Prepare old data for history
            $old_data = json_encode(['board_name' => $board_data['board_name'], 'is_active' => $board_data['is_active']]);

            // Update board
            $stmt_update = mysqli_prepare($conn, "UPDATE academic_boards SET board_name = ?, is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE board_id = ?");
            mysqli_stmt_bind_param($stmt_update, "siii", $new_board_name, $new_is_active, $admin_id, $board_id);

            if (mysqli_stmt_execute($stmt_update)) {
                // Update board_data to reflect changes immediately on page
                $board_data['board_name'] = $new_board_name;
                $board_data['is_active'] = $new_is_active;

                // Prepare new data for history
                $new_data = json_encode(['board_name' => $new_board_name, 'is_active' => $new_is_active]);

                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'academic_boards';
                $action_type = 'update';
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $board_id, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);
                
                $_SESSION['success_message'] = "Academic Board '" . htmlspecialchars($new_board_name) . "' updated successfully!";
                header("Location: board-list.php"); // Redirect to list page after successful update
                exit();

            } else {
                $message = '<div class="message error">Error updating board: ' . mysqli_error($conn) . '</div>';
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
            <h6 class="page-title-heading mr-0 mr-r-5">Academic Board</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Edit Academic Board</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="board-list.php">Academic Boards</a></li>
                <li class="breadcrumb-item active">Edit Board</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Academic Board</h5>
                        <?php echo $message; ?>

                        <?php if ($board_data): ?>
                            <form action="" method="POST">
                                <input type="hidden" name="board_id" value="<?php echo htmlspecialchars($board_data['board_id']); ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_name">Board Name</label>
                                    <div class="col-md-3">
                                        <input class="form-control" id="board_name" name="board_name" placeholder="Education Board Name" type="text"
                                               value="<?php echo htmlspecialchars($board_data['board_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            <?php echo $board_data['is_active'] ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Board</button>
                                            <a href="board-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="text-center">No board data available for editing.</p>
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