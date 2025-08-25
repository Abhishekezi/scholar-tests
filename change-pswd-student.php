<?php
// student_change_password.php
// This file allows a logged-in student to change their password.

session_start(); // Start the session at the very beginning
// Path corrected to reach admin/includes from the project root.
include 'includes/db.php';

// Check if the user is a logged-in student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: student-login.php");
    exit();
}

$message = '';
$current_user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Fetch the stored password hash for the current user
    $stmt_fetch_pass = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE user_id = ? AND role = 'student'");
    mysqli_stmt_bind_param($stmt_fetch_pass, "i", $current_user_id);
    mysqli_stmt_execute($stmt_fetch_pass);
    $result_fetch_pass = mysqli_stmt_get_result($stmt_fetch_pass);
    $user_data = mysqli_fetch_assoc($result_fetch_pass);
    mysqli_stmt_close($stmt_fetch_pass);

    if (!$user_data) {
        $message = '<div class="message error">User not found. Please log in again.</div>';
    } elseif (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = '<div class="message error">All fields are required.</div>';
    }
    // Plain-text comparison for debugging
    elseif ($current_password !== $user_data['password_hash']) {
    // For Production: elseif (!password_verify($current_password, $user_data['password_hash'])) {
        $message = '<div class="message error">Current password is incorrect.</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="message error">New password and confirm password do not match.</div>';
    } elseif (strlen($new_password) < 6) { // Example: minimum password length
        $message = '<div class="message error">New password must be at least 6 characters long.</div>';
    } else {
        // All checks passed, update the password
        $old_data = json_encode(['password_hash' => $user_data['password_hash']]);

        // For Production: $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $hashed_new_password = $new_password; // Storing plain-text for debugging

        $stmt_update_pass = mysqli_prepare($conn, "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_update_pass, "si", $hashed_new_password, $current_user_id);

        if (mysqli_stmt_execute($stmt_update_pass)) {
            // Store new password data for history
            $new_data = json_encode(['password_hash' => $hashed_new_password]);
            // Log to history table
            $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
            $table_name = 'users';
            $action_type = 'update';
            // Note: The 'admin_id' in history for a student's change is the student's ID itself.
            mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $current_user_id, $action_type, $current_user_id, $old_data, $new_data);
            mysqli_stmt_execute($stmt_history);
            mysqli_stmt_close($stmt_history);

            $_SESSION['success_message'] = "Password changed successfully!";
            header("Location: /student/index-student.php");
            exit();

        } else {
            $message = '<div class="message error">Error changing password: ' . mysqli_error($conn) . '</div>';
        }
        mysqli_stmt_close($stmt_update_pass);
    }
}
?>

<?php include 'header1.php'; ?>
<?php include 'sidebar-student.php'; ?>
        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Change Password</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Update your account password</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Change Password</li>
                    </ol>
                </div>
            </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Change Password</h5>
                                <p class="text-muted">Use current password to update new password</p>
                                <?php echo $message; ?>
                                <form action="" method="POST">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="current_password">Current Password</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="current_password" name="current_password" placeholder="Current Password" type="password" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="new_password">New Password</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="new_password" name="new_password" placeholder="New Password" type="password" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="confirm_password">Confirm New Password</label>
                                        <div class="col-md-3">
                                            <div class="input-group">
                                                <input class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm New Password" type="password" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Update Password</button>
                                                <a href="index-student.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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