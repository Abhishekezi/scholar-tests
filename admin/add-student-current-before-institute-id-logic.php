<?php
// admin/add_student.php
// This file will now handle adding Student Users, integrating PHP logic with the provided design.

// --- DEBUGGING START ---
error_reporting(E_ALL); // Show all errors
ini_set('display_errors', 1); // Display errors directly on the page for debugging
error_log("add-student.php: Script execution started. (Time: " . date('Y-m-d H:i:s') . ")");

// Check if PHP's POST limit is hit (large number of options might exceed it)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
    error_log("add_student.php: POST size exceeded limit.");
    die('<div class="message error">Form submission failed: Request entity too large. Check post_max_size and upload_max_filesize in php.ini.</div>');
}
// --- DEBUGGING END ---


// 1. Include DB connection first
include 'includes/db.php';

// --- DEBUGGING START ---
error_log("add_student.php: db.php included.");
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("add-student.php: Database connection FAILED immediately after include. Error: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. (From add_student.php after db.php)</div>');
} else {
    error_log("add-student.php: Database connection SUCCESS.");
}
// --- DEBUGGING END ---


// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- DEBUGGING START ---
error_log("add-student.php: auth.php included.");
if (!isset($_SESSION['user_id'])) {
    error_log("add-student.php: User NOT logged in. Redirecting to login.");
    header("Location: login.php"); // Corrected redirect path to be absolute
    exit();
} else {
    error_log("add-student.php: User logged in. User ID: " . $_SESSION['user_id'] . ", Role: " . $_SESSION['role']);
}
// --- DEBUGGING END ---


// 3. Then include the header
include 'header.php';

// --- DEBUGGING START ---
error_log("add-student.php: header.php included. HTML output might begin now.");
// --- DEBUGGING END ---


// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// --- DEBUGGING START ---
error_log("add-student.php: sidebar.php included.");
// --- DEBUGGING END ---


// Both Super Admin and Sub Admin can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';

// Fetch academic boards and classes for dropdowns
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

// --- IMPORTANT: ALL FORM PROCESSING PHP MUST GO HERE, BEFORE ANY HTML OUTPUT IS SENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- DEBUGGING START ---
    error_log("add-student.php: POST request received. Inspecting \$_POST array:");
    error_log(print_r($_POST, true)); // Log the entire POST array
    error_log("add-student.php: Inspecting \$_FILES array:");
    error_log(print_r($_FILES, true)); // Log the FILES array for uploads
    // --- DEBUGGING END ---

    $name = trim($_POST['name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $school_name = trim($_POST['school_name'] ?? '');
    $academic_board = $_POST['academic_board'] ?? null;
    $class = $_POST['class'] ?? null;
    $password = $_POST['password'] ?? 'Password@123'; // Use default if not provided, for debugging
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    // Photo upload specific variables
    $photo_filename = null; // Will store the filename if uploaded successfully

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $message = '<div class="message error">Username, Email, and Password are required.</div>';
        error_log("add-student.php: Validation error: Missing required fields.");
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="message error">Invalid email format.</div>';
        error_log("add-student.php: Validation error: Invalid email format.");
    } else {
        // Check if username or email already exists
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        if (!$stmt_check) { error_log("add_student.php: Prepare stmt_check failed: " . mysqli_error($conn)); die("DB Prepare Error."); }
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Username or Email already exists.</div>';
            error_log("add-student.php: Validation error: Username or Email already exists.");
        } else {
            // --- PHOTO UPLOAD LOGIC ---
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES['photo']['tmp_name'];
                $file_name = basename($_FILES['photo']['name']);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('student_') . '.' . $file_extension;
                    // Adjust path to your uploads/photos directory relative to your project root
                    $upload_dir = __DIR__ . '/../uploads/photos/';
                    if (!is_dir($upload_dir)) { // Create directory if it doesn't exist
                        mkdir($upload_dir, 0777, true); // Permissions 0777 for testing, make stricter in production
                        error_log("add-student.php: Created upload directory: " . $upload_dir);
                    }
                    $upload_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        $photo_filename = $new_file_name;
                        error_log("add-student.php: Photo uploaded successfully: " . $photo_filename);
                    } else {
                        $message = '<div class="message error">Error uploading photo. Please try again.</div>';
                        error_log("add-student.php: Error moving uploaded file to: " . $upload_path);
                    }
                } else {
                    $message = '<div class="message error">Invalid photo file type. Only JPG, JPEG, PNG, GIF are allowed.</div>';
                    error_log("add-student.php: Validation error: Invalid photo file type: " . $file_extension);
                }
            }
            // --- END PHOTO UPLOAD LOGIC ---

            // Proceed only if no photo upload errors or if no photo was attempted
            if (empty($message)) {
                // Hash the password (using plain text for debugging, revert to password_hash for production)
                // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $hashed_password = $password; // Store plain text for debugging

                // Insert new student user
                // Columns: name, dob, email, mobile_number, username, password_hash, role, city, photo, school_name, academic_board, class, is_active, created_by_user_id
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (name, dob, email, mobile_number, username, password_hash, role, city, photo, school_name, academic_board, class, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, ?)");
                // Types: sss s s s     s    s    s          i         i         i      i
                if (!$stmt_insert) { error_log("add_student.php: Prepare stmt_insert failed: " . mysqli_error($conn)); die("DB Prepare Error."); }
                mysqli_stmt_bind_param($stmt_insert, "sssssssssiiii",
                    $name, $dob, $email, $mobile_number, $username, $hashed_password, $city, $photo_filename, $school_name, $academic_board, $class, $is_active, $admin_id);

                if (mysqli_stmt_execute($stmt_insert)) {
                    $new_user_id = mysqli_insert_id($conn);
                    error_log("add-student.php: Student user inserted with ID: " . $new_user_id);

                    // Insert into history table
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    if (!$stmt_history) { error_log("add_student.php: Prepare stmt_history failed: " . mysqli_error($conn)); }
                    else {
                        $table_name = 'users';
                        $action_type = 'create';
                        $new_data = json_encode([
                            'name' => $name, 'dob' => $dob, 'email' => $email, 'mobile_number' => $mobile_number,
                            'username' => $username, 'city' => $city, 'photo' => $photo_filename,
                            'school_name' => $school_name, 'academic_board' => $academic_board,
                            'class' => $class, 'is_active' => $is_active
                        ]);
                        mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_user_id, $action_type, $admin_id, $new_data);
                        if (!mysqli_stmt_execute($stmt_history)) {
                            error_log("add-student.php: Error logging history: " . mysqli_error($conn));
                        }
                        mysqli_stmt_close($stmt_history);
                    }

                    // Redirect after successful submission
                    $_SESSION['success_message'] = "Student user '" . htmlspecialchars($username) . "' added successfully!";
                    header("Location: student-list.php"); // Redirect to manage students list
                    exit();

                } else {
                    $message = '<div class="message error">Error adding student user: ' . mysqli_error($conn) . '</div>';
                    error_log("add-student.php: Error executing student insert: " . mysqli_error($conn));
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
                    <h6 class="page-title-heading mr-0 mr-r-5">Student Users</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="student-list.php">Student Users</a></li>
                        <li class="breadcrumb-item active">Add Student User</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Student User</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST" enctype="multipart/form-data"> <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="name">Student Name:</label>
                                        <div class="col-md-9">
                                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="username">Username:</label>
                                        <div class="col-md-9">
                                            <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="email">Email:</label>
                                        <div class="col-md-9">
                                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="password">Password:</label>
                                        <div class="col-md-9">
                                            <input type="password" id="password" name="password" class="form-control" value="<?php echo htmlspecialchars($_POST['password'] ?? 'Password@123'); ?>" required>
                                            <small class="col-md-12">Default: Password@123 (change if desired)</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="dob">Date of Birth:</label>
                                        <div class="col-md-9">
                                            <input type="date" id="dob" name="dob" class="form-control" value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="mobile_number">Mobile Number:</label>
                                        <div class="col-md-9">
                                            <input type="tel" id="mobile_number" name="mobile_number" class="form-control" value="<?php echo htmlspecialchars($_POST['mobile_number'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="city">City:</label>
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
                                        <label class="col-md-3 col-form-label" for="school_name">School Name:</label>
                                        <div class="col-md-9">
                                            <input type="text" id="school_name" name="school_name" class="form-control" placeholder="School Name" value="<?php echo htmlspecialchars($_POST['school_name'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="academic_board">Academic Board:</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="academic_board" name="academic_board">
                                                <option value="">Select Board</option>
                                                <?php foreach ($all_boards as $board): ?>
                                                    <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                        <?php echo (isset($_POST['academic_board']) && $_POST['academic_board'] == $board['board_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($board['board_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="class">Class:</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="class" name="class"
                                                data-previous-value="<?php echo htmlspecialchars($_POST['class'] ?? ''); ?>">
                                                <option value="">Select Class</option>
                                                <?php foreach ($all_classes as $class_item): ?>
                                                    <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>"
                                                        data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"
                                                        <?php echo (isset($_POST['class']) && $_POST['class'] == $class_item['class_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="col-md-12">Classes will filter based on selected board.</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="photo">Photo:</label>
                                        <div class="col-md-9">
                                            <input type="file" id="photo" name="photo" accept="image/*">
                                            <small class="col-md-12">Upload a profile photo (JPG, JPEG, PNG, GIF).</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="is_active">Status:</label>
                                        <div class="col-md-1.5">
                                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (($_POST['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>>
                                            <label for="is_active" class="col-form-label" style="display: inline;">Active</label>
                                        </div>
                                    </div>
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Add Student</button>
                                                <a href="students-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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
        // Ensure setupDependentDropdown function is defined in assets/js/script.js
        setupDependentDropdown('academic_board', 'class', 'boardId');

        // Manually trigger change on academic_board after initial load to filter classes correctly,
        // especially important when coming from a redirect or initial page load with pre-selected values.
        const academicBoardSelect = document.getElementById('academic_board');
        if (academicBoardSelect) {
            academicBoardSelect.dispatchEvent(new Event('change'));
        }
    });
</script>