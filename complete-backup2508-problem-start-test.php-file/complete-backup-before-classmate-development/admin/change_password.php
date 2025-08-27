<?php
// admin/change_password.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in change_password.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// Ensure user is logged in (any admin role can change their own password)
if (!isset($_SESSION['user_id'])) {
    header("Location: /scholar/admin/login.php");
    exit();
}

$message = '';
$current_user_id = getCurrentAdminId(); // Get ID of the logged-in user

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Fetch the stored password hash for the current user
    $stmt_fetch_pass = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE user_id = ?");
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
    // Debugging (Plain-text comparison) vs. Production (password_verify)
    // For now, using plain-text as per your current debugging setup
    elseif ($current_password !== $user_data['password_hash']) {
    // For Production: elseif (!password_verify($current_password, $user_data['password_hash'])) {
        $message = '<div class="message error">Current password is incorrect.</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="message error">New password and confirm password do not match.</div>';
    } elseif (strlen($new_password) < 6) { // Example: minimum password length
        $message = '<div class="message error">New password must be at least 6 characters long.</div>';
    } else {
        // All checks passed, update the password

        // Store old password data for history
        $old_data = json_encode(['password_hash' => $user_data['password_hash']]);

        // For Production: $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $hashed_new_password = $new_password; // Storing plain-text for debugging

        $stmt_update_pass = mysqli_prepare($conn, "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_update_pass, "si", $hashed_new_password, $current_user_id);

        if (mysqli_stmt_execute($stmt_update_pass)) {
            $message = '<div class="message success">Password changed successfully!</div>';

            // Store new password data for history
            $new_data = json_encode(['password_hash' => $hashed_new_password]);
            // Log to history table
            $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
            $table_name = 'users';
            $action_type = 'update';
            mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $current_user_id, $action_type, $current_user_id, $old_data, $new_data);
            mysqli_stmt_execute($stmt_history);
            mysqli_stmt_close($stmt_history);
            
            // Clear form fields
            $_POST = array();

        } else {
            $message = '<div class="message error">Error changing password: ' . mysqli_error($conn) . '</div>';
        }
        mysqli_stmt_close($stmt_update_pass);
    }
}
?>

<div class="content-area">
    <h2>Change Password</h2>
    <?php echo $message; ?>

    <form action="" method="POST">
        <div class="form-group">
            <label for="current_password">Current Password:</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
            <label for="new_password">New Password:</label>
            <input type="password" id="new_password" name="new_password" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm New Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <div class="form-group">
            <button type="submit">Change Password</button>
        </div>
    </form>

    <p><a href="index.php">Back to Dashboard</a></p>
</div>

<?php
// 5. Finally, include the footer
include 'footer.php';
?>