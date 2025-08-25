<?php
// admin/institute-edit-teacher.php

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

if (!isInstitute()) {
    header("Location: index.php");
    exit();
}

include 'sidebar-institute.php';

$message = '';
$institute_id = $_SESSION['user_id'];
$teacher_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($teacher_id === 0) {
    $_SESSION['error_message'] = "Invalid Teacher ID.";
    header("Location: institute-teacher-list.php");
    exit();
}

// --- Security Check & Fetch Teacher Data ---
// Verify the teacher exists AND belongs to the logged-in institute
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? AND institute_id = ? AND role = 'teacher'");
$stmt->bind_param("ii", $teacher_id, $institute_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) {
    $_SESSION['error_message'] = "Teacher not found or you do not have permission to edit.";
    header("Location: institute-teacher-list.php");
    exit();
}
$teacher = $result->fetch_assoc();
$stmt->close();

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $mobile_number = trim($_POST['mobile_number']);
    $city = trim($_POST['city']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'];

    // Validation
    if (empty($name) || empty($email) || empty($mobile_number)) {
        $message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } else {
        // Check if email is being changed and if the new one already exists
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt_check->bind_param("si", $email, $teacher_id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $message = '<div class="alert alert-danger">This email address is already in use by another user.</div>';
        } else {
            // All checks passed, proceed to update
            if (!empty($password)) {
                // If a new password was entered, hash it and update the password field
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE users SET name=?, email=?, mobile_number=?, city=?, is_active=?, password_hash=? WHERE user_id=? AND institute_id=?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssssisii", $name, $email, $mobile_number, $city, $is_active, $password_hash, $teacher_id, $institute_id);
            } else {
                // If password was left blank, do not update it
                $sql_update = "UPDATE users SET name=?, email=?, mobile_number=?, city=?, is_active=? WHERE user_id=? AND institute_id=?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssssiii", $name, $email, $mobile_number, $city, $is_active, $teacher_id, $institute_id);
            }

            if ($stmt_update->execute()) {
                $_SESSION['success_message'] = "Teacher '".htmlspecialchars($name)."' has been updated successfully!";
                header("Location: institute-teacher-list.php");
                exit();
            } else {
                $message = '<div class="alert alert-danger">An error occurred. Please try again.</div>';
            }
            $stmt_update->close();
        }
        $stmt_check->close();
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Manage Teachers</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="institute-dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="institute-teacher-list.php">View Teachers</a></li><li class="breadcrumb-item active">Edit Teacher</li></ol></div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Edit Teacher: <?php echo htmlspecialchars($teacher['name']); ?></h5>
                        <?php echo $message; ?>

                        <form action="institute-edit-teacher.php?id=<?php echo $teacher_id; ?>" method="POST">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Username</label>
                                <div class="col-md-9">
                                    <input class="form-control" type="text" value="<?php echo htmlspecialchars($teacher['username']); ?>" readonly>
                                    <small class="text-muted">Usernames cannot be changed.</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="name">Full Name</label>
                                <div class="col-md-9"><input class="form-control" id="name" name="name" type="text" value="<?php echo htmlspecialchars($teacher['name']); ?>" required></div>
                            </div>
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="email">Email Address</label>
                                <div class="col-md-9"><input class="form-control" id="email" name="email" type="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="mobile_number">Mobile Number</label>
                                <div class="col-md-9"><input class="form-control" id="mobile_number" name="mobile_number" type="tel" value="<?php echo htmlspecialchars($teacher['mobile_number']); ?>" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="city">City</label>
                                <div class="col-md-9"><input class="form-control" id="city" name="city" type="text" value="<?php echo htmlspecialchars($teacher['city']); ?>"></div>
                            </div>
                            <hr>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="password">New Password</label>
                                <div class="col-md-9">
                                    <input class="form-control" id="password" name="password" type="password">
                                    <small class="text-muted">Leave blank to keep the current password.</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                <div class="col-md-9"><input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($teacher['is_active'] == 1) ? 'checked' : ''; ?>> Active</div>
                            </div>
                            <div class="form-actions"><div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Update Teacher</button><a href="institute-teacher-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>