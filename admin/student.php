<?php
// admin/manage_students.php
// This file will now manage Student Users, integrating PHP logic with the provided design.

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in manage_students.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// Both Super Admin and Sub Admin can access this page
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

// Define the dummy image path for table display
$dummy_image_path_for_table = '/scholar/assets/img/dummy-profile-small.png'; // Make sure this dummy image exists!

// Handle actions (toggle status or delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];

    if ($action === 'toggle_status') {
        // Get current status
        $stmt_select = mysqli_prepare($conn, "SELECT is_active FROM users WHERE user_id = ? AND role = 'student'");
        mysqli_stmt_bind_param($stmt_select, "i", $user_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        if ($row = mysqli_fetch_assoc($result_select)) {
            $old_status = $row['is_active'];
            $new_status = !$old_status; // Toggle status

            // Update status
            $stmt_update = mysqli_prepare($conn, "UPDATE users SET is_active = ?, updated_at = CURRENT_TIMESTAMP, edited_by_user_id = ? WHERE user_id = ?");
            $admin_id = getCurrentAdminId();
            mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $admin_id, $user_id);

            if (mysqli_stmt_execute($stmt_update)) {
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                $table_name = 'users'; // Tracking user status change
                $action_type = 'update';
                $old_data = json_encode(['is_active' => $old_status]);
                $new_data = json_encode(['is_active' => $new_status]);
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $user_id, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                $_SESSION['success_message'] = "Student user status updated successfully.";
            } else {
                $_SESSION['error_message'] = "Error updating student user status: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $_SESSION['error_message'] = "Student user not found.";
        }
        mysqli_stmt_close($stmt_select);
        header("Location: student-list.php"); // Redirect to clear GET parameters
        exit();

    } elseif ($action === 'delete') {
        // Ensure only Super Admin can delete student records
        if (!isSuperAdmin()) {
            $_SESSION['error_message'] = "You do not have permission to delete records.";
            header("Location: student-list.php");
            exit();
        }

        // Perform deletion
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND role = 'student'");
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id);

        if (mysqli_stmt_execute($stmt_delete)) {
            // Insert into history table
            $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data) VALUES (?, ?, ?, ?, ?)");
            $table_name = 'users';
            $action_type = 'delete';
            $admin_id = getCurrentAdminId();
            $deleted_data = json_encode(['user_id' => $user_id, 'role' => 'student']); // Log minimal old data
            mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $user_id, $action_type, $admin_id, $deleted_data);
            mysqli_stmt_execute($stmt_history);
            mysqli_stmt_close($stmt_history);

            $_SESSION['success_message'] = "Student user deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting student user: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_delete);
        header("Location: student-list.php"); // Redirect to clear GET parameters
        exit();
    }
}

// Search and data fetching logic for student users
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = "SELECT u.*, ab.board_name, cl.class_name, uc.username AS created_by_username, ue.username AS edited_by_username
            FROM users u
            LEFT JOIN academic_boards ab ON u.academic_board = ab.board_id
            LEFT JOIN classes cl ON u.class = cl.class_id
            LEFT JOIN users uc ON u.created_by_user_id = uc.user_id
            LEFT JOIN users ue ON u.edited_by_user_id = ue.user_id
            WHERE u.role = 'student'
            AND (u.name LIKE '%" . $search_query . "%' OR u.username LIKE '%" . $search_query . "%' OR u.email LIKE '%" . $search_query . "%' OR u.school_name LIKE '%" . $search_query . "%' OR ab.board_name LIKE '%" . $search_query . "%' OR cl.class_name LIKE '%" . $search_query . "%' OR u.city LIKE '%" . $search_query . "%')
            ORDER BY u.created_at DESC";
} else {
    $sql = "SELECT u.*, ab.board_name, cl.class_name, uc.username AS created_by_username, ue.username AS edited_by_user_id
            FROM users u
            LEFT JOIN academic_boards ab ON u.academic_board = ab.board_id
            LEFT JOIN classes cl ON u.class = cl.class_id
            LEFT JOIN users uc ON u.created_by_user_id = uc.user_id
            LEFT JOIN users ue ON u.edited_by_user_id = ue.user_id
            WHERE u.role = 'student'
            ORDER BY u.created_at DESC";
}

$result = mysqli_query($conn, $sql);
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Student Users</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Student Users List</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Student Users</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-heading clearfix">
                                <h5>Student Users List</h5>
                                <div class="pull-right">
                                    <a href="add-student.php" class="btn btn-primary btn-sm btn-rounded">Add New Student</a>
                                </div>
                            </div>
                            <div class="widget-body clearfix">
                                <?php echo $message; ?>

                                <form method="GET" action="manage_students.php" style="margin-bottom: 20px;">
                                    <div class="form-group row" style="align-items: center;">
                                        <label class="col-md-2 col-form-label" for="search_student">Search Student:</label>
                                        <div class="col-md-4">
                                            <input class="form-control" id="search_student" type="text" name="search" placeholder="Search by name, email, school, city or board" value="<?php echo htmlspecialchars($search_query); ?>">
                                        </div>
                                        <div class="col-md-6 btn-list">
                                            <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="student-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear Search</a>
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
                                            <th>Mobile No.</th>
                                            <th>DOB</th>
                                            <th>City</th>
                                            <th>School</th>
                                            <th>Board</th>
                                            <th>Class</th>
                                            <th>Photo</th>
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
                                                <?php
                                                // Determine the photo path for the current row
                                                $row_photo_full_path = $dummy_image_path_for_table; // Default to dummy
                                                if (!empty($row['photo'])) {
                                                    $potential_row_photo_path = '/scholar/uploads/photos/' . htmlspecialchars($row['photo']);
                                                    // Check if file exists on server's filesystem
                                                    if (file_exists($_SERVER['DOCUMENT_ROOT'] . $potential_row_photo_path)) {
                                                        $row_photo_full_path = $potential_row_photo_path;
                                                    }
                                                }
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['user_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['mobile_number'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['dob'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['city'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['school_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['board_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <img src="<?php echo htmlspecialchars($row_photo_full_path); ?>" alt="Student Photo" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                                                    </td>
                                                    <td>
                                                        <?php echo $row['is_active'] ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>'; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['created_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['edited_by_username'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['updated_at']); ?></td>
                                                    <td class="action-links">
                                                        <a href="edit_student.php?id=<?php echo $row['user_id']; ?>" class="btn btn-info btn-sm">Edit</a>
                                                        <a href="student-list.php?action=toggle_status&id=<?php echo $row['user_id']; ?>"
                                                           onclick="return confirm('Are you sure you want to change the status of this student user?');"
                                                           class="btn <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?> btn-sm">
                                                           <?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </a>
                                                        <?php if (isSuperAdmin()): // Only Super Admin can delete ?>
                                                            <a href="student-list.php?action=delete&id=<?php echo $row['user_id']; ?>"
                                                               onclick="return confirm('Are you absolutely sure you want to DELETE this student user? This action cannot be undone.');"
                                                               class="btn btn-danger btn-sm">Delete</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="17" class="text-center">No student users found.</td>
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