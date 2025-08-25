<?php
// admin/admin-list.php - MODIFIED WITH ORIGINAL COLUMN ORDER

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in admin-list.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Ensure only Super Admin can access this page
if (!isSuperAdmin()) {
    header("Location: index.php");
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

// Define paths for images
$base_project_path = '/scholar-new'; // IMPORTANT: Adjust if your project folder is different
$dummy_image_path = $base_project_path . '/admin/assets/img/dummy-profile.png';
$upload_path_url = $base_project_path . '/uploads/photos/';
$upload_dir_fs = $_SERVER['DOCUMENT_ROOT'] . $upload_path_url;


// Handle actions: status change and delete (Logic from previous correct response)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id_action = (int)$_GET['id'];
    $action = $_GET['action'];
    $current_admin_id = getCurrentAdminId();

    // -- ACTION: Toggle Status --
    if ($action === 'toggle_status') {
        if ($user_id_action == $current_admin_id) {
            $_SESSION['error_message'] = "Action Forbidden: You cannot change the status of your own account.";
        } else {
            $stmt_select = mysqli_prepare($conn, "SELECT is_active, role FROM users WHERE user_id = ? AND role IN ('super_admin', 'sub_admin', 'institute', 'teacher')");
            mysqli_stmt_bind_param($stmt_select, "i", $user_id_action);
            mysqli_stmt_execute($stmt_select);
            $result_select = mysqli_stmt_get_result($stmt_select);

            if ($row = mysqli_fetch_assoc($result_select)) {
                $new_status = !$row['is_active'];
                $stmt_update = mysqli_prepare($conn, "UPDATE users SET is_active = ?, updated_at = CURRENT_TIMESTAMP, edited_by_user_id = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $current_admin_id, $user_id_action);

                if (mysqli_stmt_execute($stmt_update)) {
                    $_SESSION['success_message'] = "User status updated successfully.";
                } else {
                    $_SESSION['error_message'] = "Error updating status: " . mysqli_error($conn);
                }
            } else {
                $_SESSION['error_message'] = "User not found or not an admin/institute/teacher.";
            }
        }
        header("Location: admin-list.php");
        exit();
    }
    
    // -- ACTION: Delete User --
    elseif ($action === 'delete') {
        if ($user_id_action == $current_admin_id) {
            $_SESSION['error_message'] = "Action Forbidden: You cannot delete your own account.";
        } else {
            $stmt_fetch = mysqli_prepare($conn, "SELECT username, role, photo FROM users WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_action);
            mysqli_stmt_execute($stmt_fetch);
            $user_to_delete = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fetch));

            if ($user_to_delete && in_array($user_to_delete['role'], ['sub_admin', 'institute', 'teacher'])) {
                $stmt_delete = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt_delete, "i", $user_id_action);

                if (mysqli_stmt_execute($stmt_delete)) {
                    $_SESSION['success_message'] = "User '{$user_to_delete['username']}' was deleted successfully.";
                    if (!empty($user_to_delete['photo']) && file_exists($upload_dir_fs . $user_to_delete['photo'])) {
                        unlink($upload_dir_fs . $user_to_delete['photo']);
                    }
                } else {
                    $_SESSION['error_message'] = "Database Error: Could not delete the user. They may be linked to other records. Details: " . mysqli_error($conn);
                }
            } else {
                $_SESSION['error_message'] = "Action Forbidden: You can only delete Sub Admins, Institutes, or Teachers.";
            }
        }
        header("Location: admin-list.php");
        exit();
    }
}

// Fetch all relevant users for display
$search_query = '';
$base_sql = "SELECT u.user_id, u.name, u.username, u.email, u.mobile_number, u.photo, u.role, u.is_active, u.updated_at, inst.name as institute_name
             FROM users u
             LEFT JOIN users inst ON u.institute_id = inst.user_id AND inst.role = 'institute'
             WHERE u.role IN ('super_admin', 'sub_admin', 'institute', 'teacher')";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = $base_sql . " AND (u.name LIKE '%$search_query%' OR u.username LIKE '%$search_query%' OR u.email LIKE '%$search_query%') ORDER BY u.created_at DESC";
} else {
    $sql = $base_sql . " ORDER BY u.created_at DESC";
}

$result = mysqli_query($conn, $sql);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">User Management</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Manage Admins, Institutes, and Teachers</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">User List</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>All Users</h5>
                        <div class="pull-right">
                            <a href="add-admin.php" class="btn btn-primary btn-sm btn-rounded">Add New User</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>

                        <form method="GET" action="admin-list.php" class="mb-3">
                            <div class="form-group row align-items-center">
                                <label class="col-md-2 col-form-label" for="search_admin">Search User:</label>
                                <div class="col-md-4">
                                    <input class="form-control" id="search_admin" type="text" name="search" placeholder="Search by name, username, email" value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                                <div class="col-md-6 btn-list">
                                    <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                    <?php if (!empty($search_query)): ?>
                                        <a href="admin-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Mobile</th>
                                        <th>Role</th>
                                        <th>Affiliation</th>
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
                                            $photo_to_display = $dummy_image_path;
                                            if (!empty($row['photo']) && file_exists($upload_dir_fs . htmlspecialchars($row['photo']))) {
                                                $photo_to_display = $upload_path_url . htmlspecialchars($row['photo']);
                                            }
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                                                <td><?php echo htmlspecialchars($row['name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                <td><?php echo htmlspecialchars($row['mobile_number'] ?? 'N/A'); ?></td>
                                                <td><span class="badge badge-info"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['role']))); ?></span></td>
                                                <td>
                                                    <?php 
                                                    if ($row['role'] === 'teacher' && !empty($row['institute_name'])) {
                                                        echo htmlspecialchars($row['institute_name']);
                                                    } else {
                                                        echo 'N/A';
                                                    }
                                                    ?>
                                                </td>
                                                <td><img src="<?php echo htmlspecialchars($photo_to_display); ?>" alt="Photo" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;"></td>
                                                <td>
                                                    <span class="badge <?php echo $row['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($row['updated_at']))); ?></td>
                                                <td class="action-links">
                                                    <a href="edit_admin.php?id=<?php echo $row['user_id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="feather feather-edit"></i></a>
                                                    
                                                    <a href="admin-list.php?action=toggle_status&id=<?php echo $row['user_id']; ?>"
                                                       onclick="return confirm('Change status for this user?');"
                                                       class="btn btn-sm <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                       <i class="feather <?php echo $row['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i>
                                                    </a>
                                                    
                                                    <?php if (isSuperAdmin() && $row['user_id'] != getCurrentAdminId() && $row['role'] !== 'super_admin'): ?>
                                                        <a href="admin-list.php?action=delete&id=<?php echo $row['user_id']; ?>"
                                                           onclick="return confirm('DELETE this user? This cannot be undone.');"
                                                           class="btn btn-danger btn-sm" title="Delete"><i class="feather feather-trash-2"></i></a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="11" class="text-center">No users found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>
<?php include 'footer.php'; ?>