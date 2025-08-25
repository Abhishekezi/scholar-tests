<?php
// student/edit_student.php
// This file is for a student to edit their own profile.

session_start(); // Start the session at the very beginning
// Corrected include path to db.php
include 'includes/db.php';

// Check if the user is a logged-in student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: student-login.php");
    exit();
}

$message = '';
$student_data = null;
$user_id_to_edit = $_SESSION['user_id']; // A student can only edit their own profile

// Fetch all active academic boards and classes for dropdowns
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

// --- IMPORTANT: ALL POST/REDIRECT LOGIC MUST GO HERE, AT THE VERY TOP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $user_id_to_edit_from_post = mysqli_real_escape_string($conn, $_POST['user_id']);
    if ($user_id_to_edit_from_post != $user_id_to_edit) {
        $_SESSION['error_message'] = "Security error: Mismatching user IDs. You can only edit your own profile.";
        header("Location: index-student.php");
        exit();
    }
    
    $name = trim($_POST['name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $school_name = trim($_POST['school_name'] ?? '');
    $academic_board = $_POST['academic_board'] ?? null;
    $class = $_POST['class'] ?? null;
    $password = $_POST['password'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $editor_id = $_SESSION['user_id']; // Student is editing their own profile

    // Fetch current student data for history logging before update
    $stmt_fetch_current = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_fetch_current, "i", $user_id_to_edit);
    mysqli_stmt_execute($stmt_fetch_current);
    $result_fetch_current = mysqli_stmt_get_result($stmt_fetch_current);
    $current_student_data = mysqli_fetch_assoc($result_fetch_current);
    mysqli_stmt_close($stmt_fetch_current);

    // Photo upload specific variables
    $photo_filename = $current_student_data['photo'];
    $message_for_display = ''; // Use a separate variable for messages that are not redirects

    // Basic validation
    if (empty($username) || empty($email)) {
        $message_for_display = '<div class="message error">Username and Email are required.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message_for_display = '<div class="message error">Invalid email format.</div>';
    } else {
        // Check if username or email already exists for another user
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
        mysqli_stmt_bind_param($stmt_check, "ssi", $username, $email, $user_id_to_edit);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message_for_display = '<div class="message error">Username or Email already exists for another user.</div>';
        } else {
            // --- PHOTO UPLOAD LOGIC for update ---
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES['photo']['tmp_name'];
                $file_name = basename($_FILES['photo']['name']);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('student_') . '.' . $file_extension;
                    $upload_dir = __DIR__ . '/uploads/photos/';
                    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
                    $upload_path = $upload_dir . $new_file_name;
                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        if (!empty($current_student_data['photo']) && file_exists($upload_dir . $current_student_data['photo'])) {
                            unlink($upload_dir . $current_student_data['photo']);
                        }
                        $photo_filename = $new_file_name;
                    } else {
                        $message_for_display = '<div class="message error">Error uploading new photo.</div>';
                    }
                } else {
                    $message_for_display = '<div class="message error">Invalid photo file type.</div>';
                }
            }
            // --- END PHOTO UPLOAD LOGIC ---

            if (empty($message_for_display)) {
                $old_data = json_encode($current_student_data);

                $sql_update_parts = [];
                $sql_update_params = [];
                $sql_update_types = '';

                // Build dynamic UPDATE query
                $sql_update_parts[] = 'name = ?'; $sql_update_params[] = &$name; $sql_update_types .= 's';
                $sql_update_parts[] = 'dob = ?'; $sql_update_params[] = &$dob; $sql_update_types .= 's';
                $sql_update_parts[] = 'email = ?'; $sql_update_params[] = &$email; $sql_update_types .= 's';
                $sql_update_parts[] = 'mobile_number = ?'; $sql_update_params[] = &$mobile_number; $sql_update_types .= 's';
                $sql_update_parts[] = 'username = ?'; $sql_update_params[] = &$username; $sql_update_types .= 's';
                $sql_update_parts[] = 'city = ?'; $sql_update_params[] = &$city; $sql_update_types .= 's';
                $sql_update_parts[] = 'school_name = ?'; $sql_update_params[] = &$school_name; $sql_update_types .= 's';
                $sql_update_parts[] = 'academic_board = ?'; $sql_update_params[] = &$academic_board; $sql_update_types .= 'i';
                $sql_update_parts[] = 'class = ?'; $sql_update_params[] = &$class; $sql_update_types .= 'i';
                $sql_update_parts[] = 'is_active = ?'; $sql_update_params[] = &$is_active; $sql_update_types .= 'i';
                $sql_update_parts[] = 'edited_by_user_id = ?'; $sql_update_params[] = &$editor_id; $sql_update_types .= 'i';
                $sql_update_parts[] = 'updated_at = CURRENT_TIMESTAMP';

                if (!empty($password)) {
                    // For Production: $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $hashed_password = $password; // For Debugging
                    $sql_update_parts[] = 'password_hash = ?'; $sql_update_params[] = &$hashed_password; $sql_update_types .= 's';
                }
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $sql_update_parts[] = 'photo = ?'; $sql_update_params[] = &$photo_filename; $sql_update_types .= 's';
                }
                $sql_update_query = "UPDATE users SET " . implode(', ', $sql_update_parts) . " WHERE user_id = ?";
                $sql_update_params[] = &$user_id_to_edit; $sql_update_types .= 'i';

                $stmt_update = mysqli_prepare($conn, $sql_update_query);
                call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt_update, $sql_update_types], $sql_update_params));

                if (mysqli_stmt_execute($stmt_update)) {
                    // Re-fetch updated data to update the form and session
                    $stmt_fetch_updated = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ?");
                    mysqli_stmt_bind_param($stmt_fetch_updated, "i", $user_id_to_edit);
                    mysqli_stmt_execute($stmt_fetch_updated);
                    $result_fetch_updated = mysqli_stmt_get_result($stmt_fetch_updated);
                    $student_data = mysqli_fetch_assoc($result_fetch_updated);
                    mysqli_stmt_close($stmt_fetch_updated);

                    // Update session variables if the user is editing their own profile
                    if ($user_id_to_edit == $_SESSION['user_id']) {
                        $_SESSION['name'] = $student_data['name'] ?? $student_data['username'];
                        $_SESSION['photo'] = $student_data['photo'];
                        $_SESSION['academic_board'] = $student_data['academic_board'];
                        $_SESSION['class'] = $student_data['class'];
                    }

                    $new_data = json_encode($student_data);
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                    $table_name = 'users'; $action_type = 'update';
                    mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $user_id_to_edit, $action_type, $editor_id, $old_data, $new_data);
                    mysqli_stmt_execute($stmt_history);
                    mysqli_stmt_close($stmt_history);
                    
                    $_SESSION['success_message'] = "Your profile has been updated successfully!";
                    header("Location: index-student.php");
                    exit();

                } else {
                    $message_for_display = '<div class="message error">Error updating profile: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt_update);
            }
            mysqli_stmt_close($stmt_check);
        }
    }
} else {
    // On GET request, fetch student data to populate the form
    $stmt_fetch = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ? AND role = 'student'");
    mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_to_edit);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);
    if (mysqli_num_rows($result_fetch) > 0) {
        $student_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Student profile not found.";
        header("Location: index-student.php");
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
}
// --- END OF POST/REDIRECT LOGIC ---

// --- Now, include header and render HTML ---
$message = '';
if (isset($_SESSION['success_message'])) {
    $message = '<div class="message success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="message error">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

include 'header1.php';
include 'sidebar-student.php';

// Define the dummy image path for profile display
$dummy_image_path = 'assets/img/dummy-profile.png';

// Determine the user's current photo path for display in the form
$current_photo_full_path = $dummy_image_path;
if ($student_data && !empty($student_data['photo'])) {
    $potential_user_photo_path = 'uploads/photos/' . htmlspecialchars($student_data['photo']);
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/student/' . $potential_user_photo_path)) {
        $current_photo_full_path = $potential_user_photo_path;
    }
}
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">My Profile</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Update your profile details</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">My Profile</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Profile</h5>
                        <?php echo $message; ?>

                        <?php if ($student_data): ?>
                            <form action="" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($student_data['user_id']); ?>">

                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="name">Student Name:</label>
                                    <div class="col-md-9">
                                        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($student_data['name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="username">Username:</label>
                                    <div class="col-md-9">
                                        <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($student_data['username']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="email">Email:</label>
                                    <div class="col-md-9">
                                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($student_data['email']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="password">New Password (leave blank to keep current):</label>
                                    <div class="col-md-9">
                                        <input type="password" id="password" name="password" class="form-control" value="">
                                        <small class="col-md-12">Enter a new password if you want to change it.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="dob">Date of Birth:</label>
                                    <div class="col-md-9">
                                        <input type="date" id="dob" name="dob" class="form-control" value="<?php echo htmlspecialchars($student_data['dob'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="mobile_number">Mobile Number:</label>
                                    <div class="col-md-9">
                                        <input type="tel" id="mobile_number" name="mobile_number" class="form-control" value="<?php echo htmlspecialchars($student_data['mobile_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="city">City:</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="city" name="city">
                                            <option value="">Select City</option>
                                            <option value="Delhi" <?php echo (isset($student_data['city']) && $student_data['city'] === 'Delhi') ? 'selected' : ''; ?>>Delhi</option>
                                            <option value="Gurgaon" <?php echo (isset($student_data['city']) && $student_data['city'] === 'Gurgaon') ? 'selected' : ''; ?>>Gurgaon</option>
                                            <option value="Noida" <?php echo (isset($student_data['city']) && $student_data['city'] === 'Noida') ? 'selected' : ''; ?>>Noida</option>
                                            <option value="Faridabad" <?php echo (isset($student_data['city']) && $student_data['city'] === 'Faridabad') ? 'selected' : ''; ?>>Faridabad</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="school_name">School Name:</label>
                                    <div class="col-md-9">
                                        <input type="text" id="school_name" name="school_name" class="form-control" value="<?php echo htmlspecialchars($student_data['school_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="academic_board">Academic Board:</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="academic_board" name="academic_board">
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                        <?php echo ($board['board_id'] == ($student_data['academic_board'] ?? ($_POST['academic_board'] ?? ''))) ? 'selected' : ''; ?>>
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
                                            data-previous-value="<?php echo htmlspecialchars($student_data['class'] ?? ''); ?>">
                                            <option value="">Select Class</option>
                                            <?php foreach ($all_classes as $class_item): ?>
                                                <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>"
                                                        data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"
                                                        <?php echo ($class_item['class_id'] == ($student_data['class'] ?? ($_POST['class'] ?? ''))) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="col-md-12">Classes will filter based on selected board.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Current Photo:</label>
                                    <div class="col-md-9">
                                        <img src="<?php echo htmlspecialchars($current_photo_full_path); ?>" alt="Profile Photo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px;">
                                        <?php if (!empty($student_data['photo'])): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                                                <label class="form-check-label" for="remove_photo">Remove current photo</label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="photo">Upload New Photo (optional):</label>
                                    <div class="col-md-9">
                                        <input type="file" id="photo" name="photo" accept="image/*">
                                        <small class="col-md-12">Upload a new photo to replace the current one.</small>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status:</label>
                                    <div class="col-md-1.5">
                                        <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($student_data['is_active'] ?? ($_POST['is_active'] ?? 1)) ? 'checked' : ''; ?>> Active
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <div class="form-group row">
                                        <div class="col-md-9 ml-md-auto btn-list">
                                            <button class="btn btn-primary btn-rounded" type="submit">Update Student</button>
                                            <a href="manage_students.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <p class="text-center">No student data available for editing.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// 5. Finally, include the footer
include 'footer.php';
?>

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