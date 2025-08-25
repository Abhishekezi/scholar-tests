<?php
// admin/admin-list.php
// This file will now manage Admin Users, integrating PHP logic with the provided design.

// 1. Include DB connection first
// Path corrected assuming admin-list.php is in 'admin/'
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
// Path corrected assuming admin-list.php is in 'admin/'
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in admin-list.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// Ensure only Super Admin can access this page
if (!isSuperAdmin()) {
    header("Location: index.php"); // Adjust path to dashboard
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

// Define the base project path and dummy image path
// This makes paths more manageable
$base_project_path = '/scholar-final'; // Change this if your project folder name is different
$dummy_image_path = $base_project_path . '/admin/assets/img/dummy-profile-small.png';
$upload_path = $base_project_path . '/uploads/photos/';
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . $upload_path;


// admin-list.php (Replacement Code Block)

// Handle actions: status change and delete
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id_action = (int)$_GET['id']; // Cast to integer for security
    $action = $_GET['action'];
    $admin_id = getCurrentAdminId(); // ID of the currently logged-in admin

    // -- ACTION: Toggle Status --
    if ($action === 'toggle_status') {
        // (This part of the code was likely working correctly, but is included for completeness)
        if ($user_id_action == $admin_id) {
            $_SESSION['error_message'] = "Action Forbidden: You cannot change the status of your own account.";
            header("Location: admin-list.php");
            exit();
        }

        $stmt_select = mysqli_prepare($conn, "SELECT is_active, role FROM users WHERE user_id = ? AND (role = 'super_admin' OR role = 'sub_admin')");
        mysqli_stmt_bind_param($stmt_select, "i", $user_id_action);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);

        if ($row = mysqli_fetch_assoc($result_select)) {
            $old_status = $row['is_active'];
            $new_status = !$old_status;
            $old_data = json_encode(['is_active' => $old_status, 'role' => $row['role']]);

            $stmt_update = mysqli_prepare($conn, "UPDATE users SET is_active = ?, updated_at = CURRENT_TIMESTAMP, edited_by_user_id = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $admin_id, $user_id_action);

            if (mysqli_stmt_execute($stmt_update)) {
                $_SESSION['success_message'] = "Admin user status updated successfully.";
                $new_data = json_encode(['is_active' => $new_status, 'role' => $row['role']]);
                
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'users';
                $action_type = 'update';
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $user_id_action, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
            } else {
                $_SESSION['error_message'] = "Error updating status: " . mysqli_error($conn);
            }
        } else {
            $_SESSION['error_message'] = "Admin user not found.";
        }
        header("Location: admin-list.php");
        exit();
    }
    
    // -- ACTION: Delete User (IMPROVED LOGIC) --
    elseif ($action === 'delete') {
        // 1. First, perform all security and logic checks.
        if (!isSuperAdmin()) {
            $_SESSION['error_message'] = "Permission Denied: Only Super Admins can delete users.";
            header("Location: admin-list.php");
            exit();
        }
        if ($user_id_action == $admin_id) {
            $_SESSION['error_message'] = "Action Forbidden: You cannot delete your own account.";
            header("Location: admin-list.php");
            exit();
        }

        // 2. Fetch the user we are trying to delete to check their role.
        $stmt_fetch = mysqli_prepare($conn, "SELECT user_id, username, email, role, photo FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_action);
        mysqli_stmt_execute($stmt_fetch);
        $result_fetch = mysqli_stmt_get_result($stmt_fetch);
        $user_to_delete = mysqli_fetch_assoc($result_fetch);

        if (!$user_to_delete) {
            $_SESSION['error_message'] = "Delete Failed: User with ID {$user_id_action} not found.";
            header("Location: admin-list.php");
            exit();
        }

        // 3. Enforce the rule: Super Admins can only delete Sub Admins.
        if ($user_to_delete['role'] !== 'sub_admin') {
            $_SESSION['error_message'] = "Action Forbidden: You can only delete users with the 'Sub Admin' role. Super Admins cannot be deleted.";
            header("Location: admin-list.php");
            exit();
        }

        // 4. If all checks pass, proceed with deletion.
        $old_data = json_encode($user_to_delete); // Log the user's data for history.

        $stmt_delete = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND role = 'sub_admin'"); // Extra safety check in query
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id_action);

        if (mysqli_stmt_execute($stmt_delete)) {
            // 5. Check if the row was actually deleted.
            if (mysqli_stmt_affected_rows($stmt_delete) > 0) {
                $_SESSION['success_message'] = "Sub Admin '{$user_to_delete['username']}' was deleted successfully.";

                // Delete the profile photo file from the server
                if (!empty($user_to_delete['photo']) && file_exists($upload_dir . $user_to_delete['photo'])) {
                    unlink($upload_dir . $user_to_delete['photo']);
                }

                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES ('users', ?, 'delete', ?, ?, NULL)");
                mysqli_stmt_bind_param($stmt_history, "iis", $user_id_action, $admin_id, $old_data);
                mysqli_stmt_execute($stmt_history);
            } else {
                 $_SESSION['error_message'] = "Delete action completed, but no rows were affected. The user may have already been deleted.";
            }
        } else {
            // This error will trigger if a database constraint (like a foreign key without ON DELETE SET NULL) prevents deletion.
            $_SESSION['error_message'] = "Database Error: Could not delete the user. They may be linked to other records in the database. Details: " . mysqli_error($conn);
        }
        
        header("Location: admin-list.php");
        exit();
    }
}
// Fetch admin users for display
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = "SELECT u.user_id, u.name, u.username, u.email, u.mobile_number, u.photo, u.role, u.is_active, u.updated_at
            FROM users u
            WHERE (u.role = 'super_admin' OR u.role = 'sub_admin')
            AND (u.name LIKE '%" . $search_query . "%' OR u.username LIKE '%" . $search_query . "%' OR u.email LIKE '%" . $search_query . "%')
            ORDER BY u.created_at DESC";
} else {
    $sql = "SELECT u.user_id, u.name, u.username, u.email, u.mobile_number, u.photo, u.role, u.is_active, u.updated_at
            FROM users u
            WHERE u.role = 'super_admin' OR u.role = 'sub_admin'
            ORDER BY u.created_at DESC";
}

$result = mysqli_query($conn, $sql);
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Admin Users</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Admin Users list</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Admin Users</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-heading clearfix">
                                <h5>Admin Users</h5>
                                <div class="pull-right">
                                    <a href="add-admin.php" class="btn btn-primary btn-sm btn-rounded">Add New Admin</a>
                                </div>
                            </div>
                            <div class="widget-body clearfix">
                                <?php echo $message; ?>

                                <form method="GET" action="admin-list.php" style="margin-bottom: 20px;">
                                    <div class="form-group row" style="align-items: center;">
                                        <label class="col-md-2 col-form-label" for="search_admin">Search Admin:</label>
                                        <div class="col-md-4">
                                            <input class="form-control" id="search_admin" type="text" name="search" placeholder="Search by name, username, or email" value="<?php echo htmlspecialchars($search_query); ?>">
                                        </div>
                                        <div class="col-md-6 btn-list">
                                            <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="admin-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear Search</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>

                                <table class="table table-editable table-responsive" data-toggle="datatables">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Mobile</th>
                                            <th>Role</th>
                                            <th>Photo</th>
                                            <th>Status</th>
                                            <th>Last Updated</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                                <?php
                                                // -- FIXED PHOTO LOGIC --
                                                // Determine the photo path for the current row
                                                $photo_to_display = $dummy_image_path; // Default to dummy
                                                if (!empty($row['photo'])) {
                                                    // Check if file exists on server's filesystem
                                                    if (file_exists($upload_dir . htmlspecialchars($row['photo']))) {
                                                        $photo_to_display = $upload_path . htmlspecialchars($row['photo']);
                                                    }
                                                }
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['mobile_number'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['role']))); ?></td>
                                                    <td>
                                                        <img src="<?php echo htmlspecialchars($photo_to_display); ?>" alt="Profile Photo" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                                                    </td>
                                                     <td>
                                                        <span class="badge <?php echo $row['is_active'] ? 'badge-success' : 'badge-warning'; ?>">
                                                            <?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($row['updated_at']))); ?></td>
                                                    <td class="action-links">
                                                        <a href="edit_admin.php?id=<?php echo $row['user_id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="feather feather-edit"></i></a>
                                                        
                                                        <a href="admin-list.php?action=toggle_status&id=<?php echo $row['user_id']; ?>"
                                                           onclick="return confirm('Are you sure you want to change the status of this admin user?');"
                                                           class="btn btn-sm <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                           <i class="feather <?php echo $row['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i>
                                                        </a>
                                                        
                                                        <?php 
                                                        // Super Admin can delete Sub Admins, but not themselves or other Super Admins
                                                        if (isSuperAdmin() && $row['user_id'] != getCurrentAdminId() && $row['role'] == 'sub_admin'): ?>
                                                            <a href="admin-list-test.php?action=delete&id=<?php echo $row['user_id']; ?>"
                                                               onclick="return confirm('Are you absolutely sure you want to DELETE this Sub Admin? This action cannot be undone.');"
                                                               class="btn btn-danger btn-sm" title="Delete"><i class="feather feather-trash-2"></i></a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="10" class="text-center">No admin users found.</td>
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