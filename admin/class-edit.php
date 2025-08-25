<?php
// admin/classes/edit.php

// 1. Include DB connection first
// Path corrected assuming edit.php is in 'admin/classes/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming edit.php is in 'admin/classes/'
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
$class_data = null;
$class_id = null;

// Fetch all active academic boards for the dropdown
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);

// Get class ID from GET parameter
if (isset($_GET['id'])) {
    $class_id = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing class data
    $stmt_fetch = mysqli_prepare($conn, "SELECT class_id, board_id, class_name, is_active FROM classes WHERE class_id = ?");
    mysqli_stmt_bind_param($stmt_fetch, "i", $class_id);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $class_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Academic Class not found for editing.";
        header("Location: class-list.php"); // Redirect back to list
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Academic Class ID specified for editing.";
    header("Location: class-list.php"); // Redirect back to list
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $class_data) {
    $class_id = mysqli_real_escape_string($conn, $_POST['class_id']); // Ensure ID is from POST
    $new_board_id = $_POST['board_id'] ?? null;
    $new_class_name = trim($_POST['class_name'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($new_board_id) || empty($new_class_name)) {
        $message = '<div class="message error">Academic Board and Class Name are required.</div>';
    } else {
        // Check if new board_id is valid and active
        $stmt_check_board = mysqli_prepare($conn, "SELECT board_id FROM academic_boards WHERE board_id = ? AND is_active = 1");
        mysqli_stmt_bind_param($stmt_check_board, "i", $new_board_id);
        mysqli_stmt_execute($stmt_check_board);
        mysqli_stmt_store_result($stmt_check_board);
        if (mysqli_stmt_num_rows($stmt_check_board) == 0) {
            $message = '<div class="message error">Selected Academic Board is invalid or inactive.</div>';
        } else {
            // Check if class name already exists under the (potentially new) board (excluding the current class being edited)
            $stmt_check_class = mysqli_prepare($conn, "SELECT class_id FROM classes WHERE board_id = ? AND class_name = ? AND class_id != ?");
            mysqli_stmt_bind_param($stmt_check_class, "isi", $new_board_id, $new_class_name, $class_id);
            mysqli_stmt_execute($stmt_check_class);
            mysqli_stmt_store_result($stmt_check_class);

            if (mysqli_stmt_num_rows($stmt_check_class) > 0) {
                $message = '<div class="message error">A class with this name already exists under the selected board.</div>';
            } else {
                // Prepare old data for history
                $old_data = json_encode([
                    'board_id' => $class_data['board_id'],
                    'class_name' => $class_data['class_name'],
                    'is_active' => $class_data['is_active']
                ]);

                // Update class
                $stmt_update = mysqli_prepare($conn, "UPDATE classes SET board_id = ?, class_name = ?, is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE class_id = ?");
                mysqli_stmt_bind_param($stmt_update, "isiii", $new_board_id, $new_class_name, $new_is_active, $admin_id, $class_id);

                if (mysqli_stmt_execute($stmt_update)) {
                    // Re-fetch updated data to show on form (if page reloads without redirect on error)
                    $stmt_fetch_updated = mysqli_prepare($conn, "SELECT class_id, board_id, class_name, is_active FROM classes WHERE class_id = ?");
                    mysqli_stmt_bind_param($stmt_fetch_updated, "i", $class_id);
                    mysqli_stmt_execute($stmt_fetch_updated);
                    $result_fetch_updated = mysqli_stmt_get_result($stmt_fetch_updated);
                    $class_data = mysqli_fetch_assoc($result_fetch_updated); // Update the data shown on the form
                    mysqli_stmt_close($stmt_fetch_updated);

                    // Prepare new data for history
                    $new_data = json_encode([
                        'board_id' => $new_board_id,
                        'class_name' => $new_class_name,
                        'is_active' => $new_is_active
                    ]);

                    // Insert into history table
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                    $table_name = 'classes';
                    $action_type = 'update';
                    mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $class_id, $action_type, $admin_id, $old_data, $new_data);
                    mysqli_stmt_execute($stmt_history);
                    mysqli_stmt_close($stmt_history);
                    
                    $_SESSION['success_message'] = "Class '" . htmlspecialchars($new_class_name) . "' updated successfully!";
                    header("Location: class-list.php"); // Redirect to list page after successful update
                    exit();

                } else {
                    $message = '<div class="message error">Error updating class: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt_update);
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
            <h6 class="page-title-heading mr-0 mr-r-5">Academic Classes</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Edit Academic Class</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="class-list.php">Academic Classes</a></li>
                <li class="breadcrumb-item active">Edit Class</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Academic Class</h5>
                        <?php echo $message; ?>

                        <?php if ($class_data): ?>
                            <form action="" method="POST">
                                <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_data['class_id']); ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Academic Board</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="board_id" name="board_id" required>
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                        <?php echo ($board['board_id'] == ($class_data['board_id'] ?? ($_POST['board_id'] ?? ''))) ? 'selected' : ''; ?>>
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
                                               value="<?php echo htmlspecialchars($class_data['class_name'] ?? ($_POST['class_name'] ?? '')); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            <?php echo ($class_data['is_active'] ?? ($_POST['is_active'] ?? 1)) ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Class</button>
                                            <a href="class-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="text-center">No class data available for editing.</p>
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