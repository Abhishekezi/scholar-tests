<?php
// admin/subjects/list.php
// This file will now manage Academic Subjects, integrating PHP logic with the provided design.

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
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
include 'sidebar.php';

// Ensure user is logged in and is an admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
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
    $subject_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];

    if ($action === 'toggle_status') {
        // Get current status
        $stmt_select = mysqli_prepare($conn, "SELECT is_active FROM subjects WHERE subject_id = ?");
        mysqli_stmt_bind_param($stmt_select, "i", $subject_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        if ($row = mysqli_fetch_assoc($result_select)) {
            $old_status = $row['is_active'];
            $new_status = !$old_status; // Toggle status

            // Update status
            $stmt_update = mysqli_prepare($conn, "UPDATE subjects SET is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE subject_id = ?");
            $admin_id = getCurrentAdminId();
            mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $admin_id, $subject_id);

            if (mysqli_stmt_execute($stmt_update)) {
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'subjects';
                $action_type = 'update';
                $old_data = json_encode(['is_active' => $old_status]);
                $new_data = json_encode(['is_active' => $new_status]);
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $subject_id, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                $_SESSION['success_message'] = "Subject status updated successfully!";
            } else {
                $_SESSION['error_message'] = "Error updating subject status: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $_SESSION['error_message'] = "Subject not found.";
        }
        mysqli_stmt_close($stmt_select);
        header("Location: list.php"); // Redirect to clear GET parameters
        exit();

    } elseif ($action === 'delete') {
        // Ensure only Super Admin can delete
        if (!isSuperAdmin()) {
            $_SESSION['error_message'] = "You do not have permission to delete records.";
            header("Location: list.php");
            exit();
        }

        // Perform deletion
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM subjects WHERE subject_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $subject_id);

        if (mysqli_stmt_execute($stmt_delete)) {
            // Insert into history table
            $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data) VALUES (?, ?, ?, ?, ?)");
            $table_name = 'subjects';
            $action_type = 'delete';
            $admin_id = getCurrentAdminId();
            $deleted_data = json_encode(['subject_id' => $subject_id]); // Minimal old data
            mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $subject_id, $action_type, $admin_id, $deleted_data);
            mysqli_stmt_execute($stmt_history);
            mysqli_stmt_close($stmt_history);

            $_SESSION['success_message'] = "Subject deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting subject: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_delete);
        header("Location: list.php"); // Redirect to clear GET parameters
        exit();
    }
}

// Search and data fetching logic
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = "SELECT sub.*, cl.class_name, ab.board_name, u.username AS created_by_username, ue.username AS edited_by_username
            FROM subjects sub
            LEFT JOIN classes cl ON sub.class_id = cl.class_id
            LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
            LEFT JOIN users u ON sub.created_by_user_id = u.user_id
            LEFT JOIN users ue ON sub.edited_by_user_id = ue.user_id
            WHERE sub.subject_name LIKE '%" . $search_query . "%' OR cl.class_name LIKE '%" . $search_query . "%' OR ab.board_name LIKE '%" . $search_query . "%'
            ORDER BY sub.subject_name";
} else {
    $sql = "SELECT sub.*, cl.class_name, ab.board_name, u.username AS created_by_username, ue.username AS edited_by_user_id
            FROM subjects sub
            LEFT JOIN classes cl ON sub.class_id = cl.class_id
            LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
            LEFT JOIN users u ON sub.created_by_user_id = u.user_id
            LEFT JOIN users ue ON sub.edited_by_user_id = ue.user_id
            ORDER BY sub.subject_name";
}

$result = mysqli_query($conn, $sql);
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Subjects</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Academic Subjects list</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Subjects</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-heading clearfix">
                                <h5>Subject List</h5>
                                <div class="pull-right">
                                    <a href="add.php" class="btn btn-primary btn-sm btn-rounded">Add New Subject</a>
                                    <a href="add_test.php" class="btn btn-success btn-sm btn-rounded">Add Subject Test</a>
                                </div>
                            </div>
                            <div class="widget-body clearfix">
                                <?php echo $message; ?>

                                <form method="GET" action="list.php" style="margin-bottom: 20px;">
                                    <div class="form-group row" style="align-items: center;">
                                        <label class="col-md-2 col-form-label" for="search_subject">Search Subject:</label>
                                        <div class="col-md-4">
                                            <input class="form-control" id="search_subject" type="text" name="search" placeholder="Search by subject, class, or board name" value="<?php echo htmlspecialchars($search_query); ?>">
                                        </div>
                                        <div class="col-md-6 btn-list">
                                            <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="sub-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear Search</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>

                                <table class="table table-editable table-responsive" data-toggle="datatables">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Subject Name</th>
                                            <th>Class Name</th>
                                            <th>Board Name</th>
                                            <th>Status</th>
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
                                                    <td><?php echo htmlspecialchars($row['subject_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['board_name'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <?php echo $row['is_active'] ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>'; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['created_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['edited_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['updated_at']); ?></td>
                                                    <td class="action-links">
                                                        <a href="edit.php?id=<?php echo $row['subject_id']; ?>" class="btn btn-info btn-sm">Edit</a>
                                                        <a href="sub-list.php?action=toggle_status&id=<?php echo $row['subject_id']; ?>"
                                                           onclick="return confirm('Are you sure you want to change the status of this subject?');"
                                                           class="btn <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?> btn-sm">
                                                           <?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </a>
                                                        <?php if (isSuperAdmin()): // Only Super Admin can delete ?>
                                                            <a href="sub-list.php?action=delete&id=<?php echo $row['subject_id']; ?>"
                                                               onclick="return confirm('Are you absolutely sure you want to DELETE this subject? This action cannot be undone and may affect associated chapters/questions.');"
                                                               class="btn btn-danger btn-sm">Delete</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="10" class="text-center">No academic subjects found.</td>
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