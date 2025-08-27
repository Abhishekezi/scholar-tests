<?php
// admin/institute-add-teacher.php - UPDATED with default password

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

// This page is for Institutes only.
if (!isInstitute()) {
    header("Location: index.php"); // Redirect non-institutes
    exit();
}

include 'sidebar-institute.php';

$message = '';
$logged_in_institute_id = $_SESSION['user_id'];

// --- NEW: Define the default password ---
$default_password = "Password@123";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $mobile_number = trim($_POST['mobile_number']);
    $city = trim($_POST['city']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // --- Validation (No changes needed here) ---
    if (empty($name) || empty($username) || empty($email) || empty($password) || empty($mobile_number)) {
        $message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger">Passwords do not match.</div>';
    } else {
        // Check if username or email already exists
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $message = '<div class="alert alert-danger">Username or Email already exists. Please choose another.</div>';
        } else {
            // All checks passed, proceed to insert the new teacher
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'teacher';

            $sql_insert = "INSERT INTO users (username, email, password_hash, role, institute_id, name, mobile_number, city, is_active, created_by_user_id) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("ssssisssii", $username, $email, $password_hash, $role, $logged_in_institute_id, $name, $mobile_number, $city, $is_active, $logged_in_institute_id);

            if ($stmt_insert->execute()) {
                $_SESSION['success_message'] = "Teacher '" . htmlspecialchars($name) . "' has been added successfully!";
                header("Location: institute-teacher-list.php"); 
                exit();
            } else {
                $message = '<div class="alert alert-danger">An error occurred while adding the teacher. Please try again.</div>';
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Manage Teachers</h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="institute-dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Add Teacher</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Add New Teacher</h5>
                        <p class="text-muted">Create a new teacher account under your institute.</p>
                        <?php echo $message; ?>

                        <form action="institute-add-teacher.php" method="POST">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="name">Full Name</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="name" name="name" type="text" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="username">Username</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="username" name="username" type="text" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="email">Email Address</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="email" name="email" type="email" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="mobile_number">Mobile Number</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="mobile_number" name="mobile_number" type="tel" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="city">City</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="city" name="city" type="text">
                                </div>
                            </div>
                             
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="password">Password</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="password" name="password" type="password" required value="<?php echo htmlspecialchars($default_password); ?>">
                                    <small class="text-muted">A default password is provided. You can change it if needed.</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="confirm_password">Confirm Password</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="confirm_password" name="confirm_password" type="password" required value="<?php echo htmlspecialchars($default_password); ?>">
                                </div>
                            </div>
                             
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                <div class="col-md-9">
                                    <input type="checkbox" id="is_active" name="is_active" value="1" checked> Active
                                </div>
                            </div>

                            <div class="form-actions">
                                <div class="form-group row">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Add Teacher</button>
                                        <a href="institute-teacher-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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

<?php include 'footer.php'; ?>