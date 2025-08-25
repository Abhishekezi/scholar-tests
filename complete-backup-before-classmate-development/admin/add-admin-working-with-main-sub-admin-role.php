<?php
// admin/add_admin.php
// This file will now handle adding Admin Users, integrating PHP logic with the provided design.

// --- DEBUGGING START ---
// These flags ensure errors are visible for debugging. Remove in production.
error_reporting(E_ALL);
ini_set('display_errors', 1);
error_log("add-admin.php: Script execution started. (Time: " . date('Y-m-d H:i:s') . ")");

// Check if PHP's POST limit is hit (large number of options might exceed it)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
    error_log("add-admin.php: POST size exceeded limit.");
    die('<div class="message error">Form submission failed: Request entity too large. Check post_max_size and upload_max_filesize in php.ini.</div>');
}
// --- DEBUGGING END ---


// 1. Include DB connection first
include 'includes/db.php';

// --- DEBUGGING START ---
error_log("add-admin.php: db.php included.");
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("add_admin.php: Database connection FAILED immediately after include. Error: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. (From add_admin.php after db.php)</div>');
} else {
    error_log("add-admin.php: Database connection SUCCESS.");
}
// --- DEBUGGING END ---


// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- DEBUGGING START ---
error_log("add-admin.php: auth.php included.");
if (!isset($_SESSION['user_id'])) {
    error_log("add-admin.php: User NOT logged in. Redirecting to login.");
    // Corrected redirect path to be absolute from web root
    header("Location: login.php");
    exit();
} else {
    error_log("add-admin.php: User logged in. User ID: " . $_SESSION['user_id'] . ", Role: " . $_SESSION['role']);
}
// --- DEBUGGING END ---


// 3. Then include the header
include 'header.php';

// --- DEBUGGING START ---
error_log("add_admin.php: header.php included. HTML output might begin now.");
// --- DEBUGGING END ---


// 4. Include the sidebar
include 'sidebar.php';

// --- DEBUGGING START ---
error_log("add-admin.php: sidebar.php included.");
// --- DEBUGGING END ---


// Ensure only Super Admin can access this page
if (!isSuperAdmin()) {
    header("Location: index.php"); // Adjust path if needed
    exit();
}

$message = '';
$default_password = 'Password@123'; // Your default password

// --- IMPORTANT: ALL FORM PROCESSING PHP MUST GO HERE, BEFORE ANY HTML OUTPUT IS SENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- DEBUGGING START ---
    error_log("add-admin.php: POST request received. Inspecting \$_POST array:");
    error_log(print_r($_POST, true)); // Log the entire POST array
    // You can also add a die() here temporarily to see the POST data directly on screen:
    // echo "<h2>POST Data Received:</h2>";
    // var_dump($_POST);
    // die("Script stopped after showing POST data.");
    // --- DEBUGGING END ---

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? $default_password; // Use default if not provided
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    // Photo upload specific variables
    $photo_filename = null; // Will store the filename if uploaded successfully

    // Basic validation
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $message = '<div class="message error">Username, Email, Password, and Role are required.</div>';
        error_log("add_admin.php: Validation error: Missing required fields.");
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="message error">Invalid email format.</div>';
        error_log("add_admin.php: Validation error: Invalid email format.");
    } elseif ($role !== 'super_admin' && $role !== 'sub_admin') {
        $message = '<div class="message error">Invalid role selected.</div>';
        error_log("add_admin.php: Validation error: Invalid role selected.");
    } else {
        // Check if username or email already exists
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        if (!$stmt_check) { error_log("add_admin.php: Prepare stmt_check failed: " . mysqli_error($conn)); die("DB Prepare Error."); }
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Username or Email already exists.</div>';
            error_log("add_admin.php: Validation error: Username or Email already exists.");
        } else {
            // --- PHOTO UPLOAD LOGIC ---
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES['photo']['tmp_name'];
                $file_name = basename($_FILES['photo']['name']);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('admin_') . '.' . $file_extension;
                    // Adjust path to your uploads/photos directory relative to your project root
                    $upload_dir = __DIR__ . '/../uploads/photos/';
                    if (!is_dir($upload_dir)) { // Create directory if it doesn't exist
                        mkdir($upload_dir, 0777, true); // Permissions 0777 for testing, make stricter in production
                        error_log("add_admin.php: Created upload directory: " . $upload_dir);
                    }
                    $upload_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        $photo_filename = $new_file_name;
                        error_log("add_admin.php: Photo uploaded successfully: " . $photo_filename);
                    } else {
                        $message = '<div class="message error">Error uploading photo. Please try again.</div>';
                        error_log("add-admin.php: Error moving uploaded file to: " . $upload_path);
                    }
                } else {
                    $message = '<div class="message error">Invalid photo file type. Only JPG, JPEG, PNG, GIF are allowed.</div>';
                    error_log("add-admin.php: Validation error: Invalid photo file type: " . $file_extension);
                }
            }
            // --- END PHOTO UPLOAD LOGIC ---

            // Proceed only if no photo upload errors or if no photo was attempted
            if (empty($message)) {
                // Hash the password (using plain text for debugging, revert to password_hash for production)
                // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $hashed_password = $password; // Store plain text for debugging

                // Insert new admin user, including city and photo
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (name, username, email, mobile_number, city, photo, password_hash, role, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                // CORRECTED BIND PARAM: "ssssssssii" (7th 's' for password_hash, not 'i')
                if (!$stmt_insert) { error_log("add_admin.php: Prepare stmt_insert failed: " . mysqli_error($conn)); die("DB Prepare Error."); }
                mysqli_stmt_bind_param($stmt_insert, "ssssssssii", $name, $username, $email, $mobile_number, $city, $photo_filename, $hashed_password, $role, $is_active, $admin_id);

                if (mysqli_stmt_execute($stmt_insert)) {
                    $new_user_id = mysqli_insert_id($conn);
                    error_log("add-admin.php: Admin user inserted with ID: " . $new_user_id);

                    // Insert into history table
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    if (!$stmt_history) { error_log("add-admin.php: Prepare stmt_history failed: " . mysqli_error($conn)); }
                    else {
                        $table_name = 'users';
                        $action_type = 'create';
                        $new_data = json_encode([
                            'name' => $name, 'username' => $username, 'email' => $email,
                            'mobile_number' => $mobile_number, 'city' => $city, 'photo' => $photo_filename,
                            'role' => $role, 'is_active' => $is_active
                        ]);
                        mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_user_id, $action_type, $admin_id, $new_data);
                        if (!mysqli_stmt_execute($stmt_history)) {
                            error_log("add-admin.php: Error logging history: " . mysqli_error($conn));
                        }
                        mysqli_stmt_close($stmt_history);
                    }

                    // Redirect after successful submission
                    $_SESSION['success_message'] = "Admin user '" . htmlspecialchars($username) . "' added successfully!";
                    header("Location: admin-list.php"); // Redirect to manage admins list
                    exit(); // THIS IS CRITICAL

                } else {
                    $message = '<div class="message error">Error adding admin user: ' . mysqli_error($conn) . '</div>';
                    error_log("add-admin.php: Error executing admin user insert: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt_insert);
            }
        }
        mysqli_stmt_close($stmt_check);
    }
}
// --- END OF FORM PROCESSING PHP BLOCK ---
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Admin Users</h6>
                </div>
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
                                <form action="" method="POST" enctype="multipart/form-data"> <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="name">Name</label>
                                        <div class="col-md-9">
                                            <input class="form-control" id="name" name="name" placeholder="Full Name" type="text" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="username">User Name</label>
                                        <div class="col-md-9">
                                            <input class="form-control" id="username" name="username" placeholder="Unique User Name" type="text" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="email">Email Address</label>
                                        <div class="col-md-9">
                                            <div class="input-group">
                                                <span class="input-group-addon"><i class="material-icons list-icon">mail_outline</i></span>
                                                <input class="form-control" id="email" name="email" placeholder="Email Address" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                    </div>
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
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="mobile_number">Mobile Number</label>
                                        <div class="col-md-9">
                                            <input class="form-control" id="mobile_number" name="mobile_number" placeholder="Mobile Number" type="tel" value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>">
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="city">Select City</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="city" name="city">
                                                <option value="">Select City</option>
                                                <option value="Delhi" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Delhi') ? 'selected' : ''; ?>>Delhi</option>
                                                <option value="Gurgaon" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Gurgaon') ? 'selected' : ''; ?>>Gurgaon</option>
												<option value="Noida" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Noida') ? 'selected' : ''; ?>>Noida</option>
												<option value="Faridabad" <?php echo (isset($_POST['city']) && $_POST['city'] === 'Faridabad') ? 'selected' : ''; ?>>Faridabad</option>
                                            </select>
                                        </div>
                                    </div>

									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="role">Select Role</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="role" name="role" required>
                                                <option value="">Select Role</option>
                                                <option value="super_admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'super_admin') ? 'selected' : ''; ?>>Super Admin</option>
                                                <option value="sub_admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'sub_admin') ? 'selected' : ''; ?>>Sub Admin</option>
                                            </select>
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="photo">Upload Photo</label>
                                        <div class="col-md-9">
                                            <input id="photo" name="photo" type="file" accept="image/*">
                                            <small class="text-muted">Upload Recent Photo (JPG, JPEG, PNG, GIF)</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                        <div class="col-md-1.5">
                                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (($_POST['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>> Active
                                        </div>
                                    </div>

                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Submit</button>
                                                <a href="admin-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            </div>
                        </div>
                </div>
                </div>
            </main>
        </div>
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