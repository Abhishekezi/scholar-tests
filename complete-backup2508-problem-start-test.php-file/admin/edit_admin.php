<?php
// admin/edit_admin.php - MODIFIED

// 1. Include DB connection, auth, header, sidebar
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
include 'sidebar.php';

// 2. Security Checks
if (!isSuperAdmin()) {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $_SESSION['error_message'] = "Invalid User ID specified for editing.";
    header("Location: admin-list.php");
    exit();
}
$user_id_to_edit = (int)$_GET['id'];

// 3. Fetch User Data
$stmt_fetch = mysqli_prepare($conn, "SELECT user_id, name, username, email, mobile_number, city, role, is_active, photo, institute_id FROM users WHERE user_id = ? AND role IN ('super_admin', 'sub_admin', 'institute', 'teacher')");
mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_to_edit);
mysqli_stmt_execute($stmt_fetch);
$result_fetch = mysqli_stmt_get_result($stmt_fetch);

if (mysqli_num_rows($result_fetch) === 0) {
    $_SESSION['error_message'] = "User not found or you do not have permission to edit this role.";
    header("Location: admin-list.php");
    exit();
}
$user_data = mysqli_fetch_assoc($result_fetch);
mysqli_stmt_close($stmt_fetch);

// 4. Handle Form Submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic data retrieval and trimming
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $institute_id = !empty($_POST['institute_id']) ? (int)$_POST['institute_id'] : NULL;
    $current_admin_id = getCurrentAdminId();
    
    // Validation
    $allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
    if (empty($username) || empty($email) || empty($role)) {
        $message = '<div class="message error">Username, Email, and Role are required.</div>';
    } elseif (!in_array($role, $allowed_roles)) {
        $message = '<div class="message error">Invalid role selected.</div>';
    } elseif ($user_id_to_edit == $current_admin_id && $user_data['role'] === 'super_admin' && $role !== 'super_admin') {
         $message = '<div class="message error">Action Forbidden: You cannot demote your own Super Admin account.</div>';
    } else {
        // Check for duplicate username/email
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
        mysqli_stmt_bind_param($stmt_check, "ssi", $username, $email, $user_id_to_edit);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Username or Email already exists for another user.</div>';
        } else {
            // If all checks pass, proceed with update
            $photo_filename = $user_data['photo']; // Keep old photo by default
            
            // Photo upload logic... (same as your original add-admin)
            
            // Prepare for SQL UPDATE
            $old_data = json_encode($user_data);
            $final_institute_id = ($role === 'teacher') ? $institute_id : NULL;

            // Build SQL query
            $sql_parts = [
                "name = ?", "username = ?", "email = ?", "mobile_number = ?", "city = ?",
                "role = ?", "is_active = ?", "institute_id = ?", "edited_by_user_id = ?"
            ];
            $types = "ssssssiii";
            $params = [&$name, &$username, &$email, &$mobile_number, &$city, &$role, &$is_active, &$final_institute_id, &$current_admin_id];

            if (!empty($password)) {
                $sql_parts[] = "password_hash = ?";
                $types .= "s";
                $params[] = &$password; // Storing plain text as per your setup
            }

            $query = "UPDATE users SET " . implode(", ", $sql_parts) . " WHERE user_id = ?";
            $types .= "i";
            $params[] = &$user_id_to_edit;
            
            $stmt_update = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt_update, $types, ...$params);

            if (mysqli_stmt_execute($stmt_update)) {
                // History Logging
                $new_data_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id_to_edit");
                $new_data_array = mysqli_fetch_assoc($new_data_query);
                $new_data = json_encode($new_data_array);

                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES ('users', ?, 'update', ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_history, "iiss", $user_id_to_edit, $current_admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);

                $_SESSION['success_message'] = "User '" . htmlspecialchars($username) . "' updated successfully!";
                header("Location: admin-list.php");
                exit();
            } else {
                $message = '<div class="message error">Error updating user: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">User Management</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="admin-list.php">User List</a></li>
                <li class="breadcrumb-item active">Edit User</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit User: <?php echo htmlspecialchars($user_data['username']); ?></h5>
                        <?php echo $message; ?>
                        
                        <form action="edit_admin.php?id=<?php echo $user_id_to_edit; ?>" method="POST" enctype="multipart/form-data">
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="name">Name</label><div class="col-md-9"><input class="form-control" id="name" name="name" type="text" value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="username">Username</label><div class="col-md-9"><input class="form-control" id="username" name="username" type="text" value="<?php echo htmlspecialchars($user_data['username']); ?>" required></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="email">Email</label><div class="col-md-9"><input class="form-control" id="email" name="email" type="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="password">New Password</label><div class="col-md-9"><input class="form-control" id="password" name="password" type="password"><small class="text-muted">Leave blank to keep current password.</small></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="mobile_number">Mobile</label><div class="col-md-9"><input class="form-control" id="mobile_number" name="mobile_number" type="tel" value="<?php echo htmlspecialchars($user_data['mobile_number'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="city">City</label><div class="col-md-3"><select class="form-control" id="city" name="city"><option value="">Select</option><option value="Delhi" <?php echo ($user_data['city'] === 'Delhi') ? 'selected' : ''; ?>>Delhi</option><option value="Gurgaon" <?php echo ($user_data['city'] === 'Gurgaon') ? 'selected' : ''; ?>>Gurgaon</option></select></div></div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="role_select">Role</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="role_select" name="role" required 
                                        <?php if ($user_data['user_id'] == getCurrentAdminId() && $user_data['role'] === 'super_admin') echo 'disabled'; ?>>
                                        <option value="">Select Role</option>
                                        <option value="sub_admin" <?php echo ($user_data['role'] === 'sub_admin') ? 'selected' : ''; ?>>Sub Admin</option>
                                        <option value="institute" <?php echo ($user_data['role'] === 'institute') ? 'selected' : ''; ?>>Institute</option>
                                        <option value="teacher" <?php echo ($user_data['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                        <?php if (isSuperAdmin()): ?>
                                            <option value="super_admin" <?php echo ($user_data['role'] === 'super_admin') ? 'selected' : ''; ?>>Super Admin</option>
                                        <?php endif; ?>
                                    </select>
                                    <?php if ($user_data['user_id'] == getCurrentAdminId() && $user_data['role'] === 'super_admin'): ?>
                                        <input type="hidden" name="role" value="super_admin" />
                                        <small class="text-muted">You cannot change your own Super Admin role.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="form-group row" id="institute_container" style="display: none;">
                                <label class="col-md-3 col-form-label" for="institute_id">Belongs to Institute</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="institute_id" name="institute_id">
                                        <option value="">-- Individual Teacher (No Institute) --</option>
                                        <?php
                                            $institutes_result = mysqli_query($conn, "SELECT user_id, name FROM users WHERE role = 'institute' AND is_active = 1 ORDER BY name");
                                            if ($institutes_result) {
                                                while ($institute = mysqli_fetch_assoc($institutes_result)) {
                                                    $selected = ($user_data['institute_id'] == $institute['user_id']) ? 'selected' : '';
                                                    echo '<option value="' . htmlspecialchars($institute['user_id']) . '" ' . $selected . '>' . htmlspecialchars($institute['name']) . '</option>';
                                                }
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row"><label class="col-md-3 col-form-label">Current Photo</label><div class="col-md-9"><?php /* Photo display logic here */ ?></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="photo">Upload New Photo</label><div class="col-md-9"><input id="photo" name="photo" type="file" accept="image/*"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label">Status</label><div class="col-md-1.5"><input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($user_data['is_active'] == 1) ? 'checked' : ''; ?>> Active</div></div>

                            <div class="form-actions"><div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Update User</button><a href="admin-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role_select');
    const instituteContainer = document.getElementById('institute_container');

    function toggleInstituteDropdown() {
        if (roleSelect.value === 'teacher') {
            instituteContainer.style.display = 'flex'; // Use 'flex' to match form-group row style
        } else {
            instituteContainer.style.display = 'none';
        }
    }
    
    // Run on page load
    toggleInstituteDropdown();
    
    // Run when role selection changes
    roleSelect.addEventListener('change', toggleInstituteDropdown);
});
</script>

<?php include 'footer.php'; ?>