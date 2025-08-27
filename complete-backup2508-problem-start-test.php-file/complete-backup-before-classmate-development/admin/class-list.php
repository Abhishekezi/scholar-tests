<?php
// admin/classes/list.php
// This file will now manage Academic Classes, integrating PHP logic with the provided design.

// 1. Include DB connection first
// Path corrected assuming list.php is in 'admin/classes/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming list.php is in 'admin/classes/'
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in list.php: " . mysqli_connect_error());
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

// --- Display success/error message from previous action ---
if (isset($_SESSION['success_message'])) {
    $message = '<div class="message success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="message error">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

// Handle actions (toggle status or delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $class_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];

    if ($action === 'toggle_status') {
        // Get current status
        $stmt_select = mysqli_prepare($conn, "SELECT is_active FROM classes WHERE class_id = ?");
        mysqli_stmt_bind_param($stmt_select, "i", $class_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        if ($row = mysqli_fetch_assoc($result_select)) {
            $old_status = $row['is_active'];
            $new_status = !$old_status; // Toggle status

            // Update status
            $stmt_update = mysqli_prepare($conn, "UPDATE classes SET is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE class_id = ?");
            $admin_id = getCurrentAdminId();
            mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $admin_id, $class_id);

            if (mysqli_stmt_execute($stmt_update)) {
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'classes';
                $action_type = 'update';
                $old_data = json_encode(['is_active' => $old_status]);
                $new_data = json_encode(['is_active' => $new_status]);
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $class_id, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                $_SESSION['success_message'] = "Class status updated successfully!";
            } else {
                $_SESSION['error_message'] = "Error updating class status: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $_SESSION['error_message'] = "Class not found.";
        }
        mysqli_stmt_close($stmt_select);
        header("Location: class-list.php"); // Redirect to clear GET parameters
        exit();

    } elseif ($action === 'delete') {
        // Ensure only Super Admin can delete
        if (!isSuperAdmin()) {
            $_SESSION['error_message'] = "You do not have permission to delete records.";
            header("Location: class-list.php");
            exit();
        }

        // Perform deletion
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM classes WHERE class_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $class_id);

        if (mysqli_stmt_execute($stmt_delete)) {
            // Insert into history table
            $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data) VALUES (?, ?, ?, ?, ?)");
            $table_name = 'classes';
            $action_type = 'delete';
            $admin_id = getCurrentAdminId();
            $deleted_data = json_encode(['class_id' => $class_id]); // Minimal old data
            mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $class_id, $action_type, $admin_id, $deleted_data);
            mysqli_stmt_execute($stmt_history);
            mysqli_stmt_close($stmt_history);

            $_SESSION['success_message'] = "Class deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting class: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_delete);
        header("Location: class-list.php"); // Redirect to clear GET parameters
        exit();
    }
}

// Search and data fetching logic
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = "SELECT cl.*, ab.board_name, u.username AS created_by_username, ue.username AS edited_by_username
            FROM classes cl
            LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
            LEFT JOIN users u ON cl.created_by_user_id = u.user_id
            LEFT JOIN users ue ON cl.edited_by_user_id = ue.user_id
            WHERE cl.class_name LIKE '%" . $search_query . "%' OR ab.board_name LIKE '%" . $search_query . "%'
            ORDER BY cl.class_name";
} else {
    $sql = "SELECT cl.*, ab.board_name, u.username AS created_by_username, ue.username AS edited_by_user_id
            FROM classes cl
            LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
            LEFT JOIN users u ON cl.created_by_user_id = u.user_id
            LEFT JOIN users ue ON cl.edited_by_user_id = ue.user_id
            ORDER BY cl.class_name";
}

$result = mysqli_query($conn, $sql);
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Academic Classes</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Academic classes list</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Academic Classes</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-heading clearfix">
                                <h5>Academic Classes List</h5>
                                <div class="pull-right">
                                    <a href="add-class.php" class="btn btn-primary btn-sm btn-rounded">Add New Class</a>
                                </div>
                            </div>
                            <div class="widget-body clearfix">
                                <?php echo $message; ?>

                                <form method="GET" action="class-list.php" style="margin-bottom: 20px;">
                                    <div class="form-group row" style="align-items: center;">
                                        <label class="col-md-2 col-form-label" for="search_class">Search Class:</label>
                                        <div class="col-md-4">
                                            <input class="form-control" id="search_class" type="text" name="search" placeholder="Search by class or board name" value="<?php echo htmlspecialchars($search_query); ?>">
                                        </div>
                                        <div class="col-md-6 btn-list">
                                            <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="class-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear Search</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>

                                <table class="table table-editable table-responsive" data-toggle="datatables">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Class Name</th>
                                            <th>Board Name</th>
                                            <th>Created By</th>
                                            <th>Created At</th>
                                            <th>Last Edited By</th>
                                            <th>Last Updated At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['class_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['board_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['created_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['edited_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['updated_at']); ?></td>
                                                    <td class="action-links">
                                                        <a href="class-edit.php?id=<?php echo $row['class_id']; ?>" class="btn btn-info btn-sm"><i class="feather feather-edit"></i></a>
                                                        <a href="class-list.php?action=toggle_status&id=<?php echo $row['class_id']; ?>"
                                                           onclick="return confirm('Are you sure you want to change the status of this board?');"
                                                           class="btn btn-sm <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                           <i class="feather <?php echo $row['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i>
                                                        </a>
                                                        <?php if (isSuperAdmin()): // Only Super Admin can delete ?>
                                                            <a href="class-list.php?action=delete&id=<?php echo $row['class_id']; ?>"
                                                               onclick="return confirm('Are you absolutely sure you want to DELETE this class? This action cannot be undone and may affect associated subjects/chapters/questions.');"
                                                               class="btn btn-danger btn-sm"><i class="feather feather-trash-2"></i></a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No academic classes found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    <?php include 'footer.php'; ?>