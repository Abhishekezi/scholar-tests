<?php
// admin/add_admin.php - Fully corrected version based on your original 333+ line file.

// --- DEBUGGING START ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
error_log("add-admin.php: Script execution started. (Time: " . date('Y-m-d H:i:s') . ")");
// --- DEBUGGING END ---

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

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
$default_password = 'Password@123';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("add-admin.php: POST request received.");

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? $default_password;
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();
    
    // NEW: Get the institute_id, handle if it's empty
    $institute_id = !empty($_POST['institute_id']) ? (int)$_POST['institute_id'] : NULL;
    $photo_filename = null; 

    // --- Validation ---
    // FIXED: The array of allowed roles now includes institute and teacher
    $allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $message = '<div class="message error">Username, Email, Password, and Role are required.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="message error">Invalid email format.</div>';
    } elseif (!in_array($role, $allowed_roles)) { // FIXED: Correct validation check
        $message = '<div class="message error">Invalid role selected.</div>';
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Username or Email already exists.</div>';
        } else {
            // --- PHOTO UPLOAD LOGIC (Preserved from your original file) ---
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
                    } else { $message = '<div class="message error">Error uploading photo. Please try again.</div>'; }
                } else { $message = '<div class="message error">Invalid photo file type. Only JPG, JPEG, PNG, GIF are allowed.</div>'; }
            }
            
            if (empty($message)) {
                $hashed_password = $password; // Using plain text as per your original file.
                
                // UPDATED: Added institute_id to the INSERT query
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (name, username, email, mobile_number, city, photo, password_hash, role, is_active, created_by_user_id, institute_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_insert, "ssssssssiii", $name, $username, $email, $mobile_number, $city, $photo_filename, $hashed_password, $role, $is_active, $admin_id, $institute_id);

                if (mysqli_stmt_execute($stmt_insert)) {
                    $new_user_id = mysqli_insert_id($conn);
                    
                    // History Logging (Preserved from your original file)
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    $table_name = 'users';
                    $action_type = 'create';
                    // UPDATED: Added institute_id to history log
                    $new_data = json_encode(['name' => $name, 'username' => $username, 'email' => $email, 'mobile_number' => $mobile_number, 'city' => $city, 'photo' => $photo_filename, 'role' => $role, 'is_active' => $is_active, 'institute_id' => $institute_id]);
                    mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_user_id, $action_type, $admin_id, $new_data);
                    mysqli_stmt_execute($stmt_history);
                    mysqli_stmt_close($stmt_history);

                    $_SESSION['success_message'] = "Admin user '" . htmlspecialchars($username) . "' added successfully!";
                    header("Location: admin-list.php");
                    exit();
                } else {
                    $message = '<div class="message error">Error adding admin user: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt_insert);
            }
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Admin Users</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="admin-list.php">Admin Users</a></li>
                <li class="breadcrumb-item active">Add Admin User</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add Admin User</h5>
                        <?php echo $message; ?>
                        <form action="add-admin.php" method="POST" enctype="multipart/form-data">
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="name">Name</label><div class="col-md-9"><input class="form-control" id="name" name="name" placeholder="Full Name" type="text" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="username">User Name</label><div class="col-md-9"><input class="form-control" id="username" name="username" placeholder="Unique User Name" type="text" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="email">Email Address</label><div class="col-md-9"><div class="input-group"><span class="input-group-addon"><i class="material-icons list-icon">mail_outline</i></span><input class="form-control" id="email" name="email" placeholder="Email Address" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required></div></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="password">Password</label><div class="col-md-9"><div class="input-group"><input class="form-control" id="password" name="password" placeholder="Password" type="password" value="<?php echo htmlspecialchars($_POST['password'] ?? $default_password); ?>" required><span class="input-group-addon"><i class="material-icons list-icon">lock_open</i></span></div><small>Default: <?php echo htmlspecialchars($default_password); ?> (change if desired)</small></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="mobile_number">Mobile Number</label><div class="col-md-9"><input class="form-control" id="mobile_number" name="mobile_number" placeholder="Mobile Number" type="tel" value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>"></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="city">Select City</label><div class="col-md-3"><select class="form-control" id="city" name="city"><option value="">Select City</option><option value="Delhi" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Delhi') ? 'selected' : ''; ?>>Delhi</option><option value="Gurgaon" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Gurgaon') ? 'selected' : ''; ?>>Gurgaon</option><option value="Noida" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Noida') ? 'selected' : ''; ?>>Noida</option><option value="Faridabad" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Faridabad') ? 'selected' : ''; ?>>Faridabad</option></select></div></div>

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
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="is_active">Status</label><div class="col-md-1.5"><input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (($_POST['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>> Active</div></div>
                            <div class="form-actions"><div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Submit</button><a href="admin-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div></div>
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
            instituteContainer.style.display = 'flex';
        } else {
            instituteContainer.style.display = 'none';
        }
    }
    roleSelect.addEventListener('change', toggleInstituteDropdown);
});
</script>

<?php include 'footer.php'; ?>