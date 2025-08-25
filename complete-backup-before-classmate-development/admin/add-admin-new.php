<?php
// admin/add-admin.php - Fully corrected and integrated version

// 1. Include DB connection and auth
include 'includes/db.php';
include 'includes/auth.php';

// Ensure only Super Admin can access this page
if (!isSuperAdmin()) {
    header("Location: index.php");
    exit();
}

$message = '';
$default_password = 'Password@123';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? $default_password;
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();
    $institute_id = !empty($_POST['institute_id']) ? (int)$_POST['institute_id'] : NULL;
    $photo_filename = null; 

    // --- Validation ---
    $allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $message = '<div class="alert alert-danger">Username, Email, Password, and Role are required.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Invalid email format.</div>';
    } elseif (!in_array($role, $allowed_roles)) {
        $message = '<div class="alert alert-danger">An invalid role was selected. Please try again.</div>';
    } else {
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $message = '<div class="alert alert-danger">Username or Email already exists.</div>';
        } else {
            // --- Photo Upload Logic ---
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES['photo']['tmp_name'];
                $file_name = basename($_FILES['photo']['name']);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('admin_') . '.' . $file_extension;
                    $upload_dir = __DIR__ . '/../uploads/photos/';
                    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
                    $upload_path = $upload_dir . $new_file_name;
                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        $photo_filename = $new_file_name;
                    } else { $message = '<div class="alert alert-danger">Error uploading photo.</div>'; }
                } else { $message = '<div class="alert alert-danger">Invalid photo file type.</div>'; }
            }

            if (empty($message)) {
                $hashed_password = $password; // For production use: password_hash($password, PASSWORD_DEFAULT);

                $stmt_insert = $conn->prepare("INSERT INTO users (name, username, email, mobile_number, city, photo, password_hash, role, is_active, created_by_user_id, institute_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt_insert->bind_param("ssssssssiii", $name, $username, $email, $mobile_number, $city, $photo_filename, $hashed_password, $role, $is_active, $admin_id, $institute_id);

                if ($stmt_insert->execute()) {
                    $new_user_id = $conn->insert_id;
                    $stmt_history = $conn->prepare("INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    $new_data = json_encode(['name' => $name, 'username' => $username, 'role' => $role, 'institute_id' => $institute_id]);
                    $action_type = 'create';
                    $table_name = 'users';
                    $stmt_history->bind_param("sisss", $table_name, $new_user_id, $action_type, $admin_id, $new_data);
                    $stmt_history->execute();
                    $stmt_history->close();

                    $_SESSION['success_message'] = "User '" . htmlspecialchars($username) . "' added successfully!";
                    header("Location: admin-list.php");
                    exit();
                } else {
                    $message = '<div class="alert alert-danger">Error adding user: ' . $conn->error . '</div>';
                }
                $stmt_insert->close();
            }
        }
        $stmt_check->close();
    }
}
include 'header.php';
include 'sidebar.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Admin & Institute Users</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="admin-list.php">Users</a></li>
                <li class="breadcrumb-item active">Add User</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add New User</h5>
                        <?php echo $message; ?>
                        <form action="add-admin.php" method="POST" enctype="multipart/form-data">
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="name">Name</label><div class="col-md-9"><input class="form-control" id="name" name="name" placeholder="Full Name" type="text" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="username">User Name</label><div class="col-md-9"><input class="form-control" id="username" name="username" placeholder="Unique User Name" type="text" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="email">Email Address</label><div class="col-md-9"><div class="input-group"><span class="input-group-addon"><i class="material-icons list-icon">mail_outline</i></span><input class="form-control" id="email" name="email" placeholder="Email Address" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required></div></div></div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="password">Password</label>
                                <div class="col-md-9">
                                    <div class="input-group">
                                        <input class="form-control" id="password" name="password" placeholder="Password" type="password" value="<?php echo htmlspecialchars($_POST['password'] ?? $default_password); ?>" required>
                                        <span class="input-group-addon"><i class="material-icons list-icon">lock_open</i></span>
                                    </div>
                                    <small>Default: <?php echo htmlspecialchars($default_password); ?> (change if desired)</small>
                                </div>
                            </div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="mobile_number">Mobile Number</label><div class="col-md-9"><input class="form-control" id="mobile_number" name="mobile_number" placeholder="Mobile Number" type="tel" value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="city">Select City</label><div class="col-md-9"><select class="form-control" id="city" name="city"><option value="">Select City</option><option value="Delhi">Delhi</option><option value="Gurgaon">Gurgaon</option><option value="Noida">Noida</option><option value="Faridabad">Faridabad</option></select></div></div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="role_select">Select Role</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="role_select" name="role" required>
                                        <option value="">Select a Role</option>
                                        <option value="sub_admin">Sub Admin</option>
                                        <option value="institute">Institute</option>
                                        <option value="teacher">Teacher</option>
                                        <?php if (isSuperAdmin()): ?>
                                            <option value="super_admin">Super Admin</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row" id="institute_container" style="display: none;">
                                <label class="col-md-3 col-form-label" for="institute_id">Belongs to Institute (Optional)</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="institute_id" name="institute_id">
                                        <option value="">-- Select an Institute --</option>
                                        <?php
                                            $institutes_result = mysqli_query($conn, "SELECT user_id, name FROM users WHERE role = 'institute' AND is_active = 1 ORDER BY name");
                                            if ($institutes_result) {
                                                while ($institute = mysqli_fetch_assoc($institutes_result)) {
                                                    echo '<option value="' . htmlspecialchars($institute['user_id']) . '">' . htmlspecialchars($institute['name']) . '</option>';
                                                }
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="photo">Upload Photo</label><div class="col-md-9"><input id="photo" name="photo" type="file" accept="image/*"><small class="text-muted">Upload Recent Photo (JPG, JPEG, PNG, GIF)</small></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label">Status</label><div class="col-md-9"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked><label class="form-check-label" for="is_active">Active</label></div></div></div>
                            <div class="form-actions"><div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Submit</button><a href="admin-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role_select');
    const instituteContainer = document.getElementById('institute_container');
    function toggleInstituteDropdown() {
        if (roleSelect.value === 'teacher') {
            instituteContainer.style.display = 'flex';
        } else {
            instituteContainer.style.display = 'none';
        }
    }
    roleSelect.addEventListener('change', toggleInstituteDropdown);
});
</script>