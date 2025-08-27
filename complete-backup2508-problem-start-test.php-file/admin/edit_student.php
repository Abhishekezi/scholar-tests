<?php
// admin/edit_student.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in edit_student.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Define all roles that can access this page
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}
$message = '';
$student_data = null;
$user_id_to_edit = null;

// Fetch all active academic boards and classes for dropdowns
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

// Get user ID from GET parameter
if (isset($_GET['id'])) {
    $user_id_to_edit = mysqli_real_escape_string($conn, $_GET['id']);

    // Fetch existing student data
    $stmt_fetch = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ? AND role = 'student'");
    mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_to_edit);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $student_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Student user not found for editing.";
        header("Location: student-list.php"); // Redirect back to list
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Student User ID specified for editing.";
    header("Location: student-list.php"); // Redirect back to list
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student_data) {
    $user_id_to_edit_from_post = mysqli_real_escape_string($conn, $_POST['user_id']);
    if ($user_id_to_edit_from_post != $user_id_to_edit) {
        $message = '<div class="message error">Security error: Mismatching user IDs.</div>';
    } else {
        $name = trim($_POST['name'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile_number = trim($_POST['mobile_number'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $school_name = trim($_POST['school_name'] ?? '');
        $academic_board = $_POST['academic_board'] ?? null;
        $class = $_POST['class'] ?? null;
        $password = $_POST['password'] ?? ''; // New password, optional
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $admin_id = getCurrentAdminId();

        // Photo upload specific variables
        $photo_filename = $student_data['photo']; // Keep existing photo by default if no new upload

        // Basic validation
        if (empty($username) || empty($email)) {
            $message = '<div class="message error">Username and Email are required.</div>';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="message error">Invalid email format.</div>';
        } else {
            // Check if username or email already exists for another user (excluding current user)
            $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
            mysqli_stmt_bind_param($stmt_check, "ssi", $username, $email, $user_id_to_edit);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);

            if (mysqli_stmt_num_rows($stmt_check) > 0) {
                $message = '<div class="message error">Username or Email already exists for another user.</div>';
            } else {
                // --- PHOTO UPLOAD LOGIC for update ---
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp_name = $_FILES['photo']['tmp_name'];
                    $file_name = basename($_FILES['photo']['name']);
                    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                    if (in_array($file_extension, $allowed_extensions)) {
                        $new_file_name = uniqid('student_') . '.' . $file_extension;
                        $upload_dir = __DIR__ . '/uploads/photos/'; // Adjust path from admin/edit_student.php
                        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); } // Ensure directory exists

                        $upload_path = $upload_dir . $new_file_name;

                        if (move_uploaded_file($file_tmp_name, $upload_path)) {
                            // Delete old photo if a new one was successfully uploaded and old one existed
                            if (!empty($student_data['photo']) && file_exists($upload_dir . $student_data['photo'])) {
                                unlink($upload_dir . $student_data['photo']);
                            }
                            $photo_filename = $new_file_name;
                        } else {
                            $message = '<div class="message error">Error uploading new photo.</div>';
                        }
                    } else {
                        $message = '<div class="message error">Invalid photo file type. Only JPG, JPEG, PNG, GIF are allowed.</div>';
                    }
                }
                // --- END PHOTO UPLOAD LOGIC ---

                // Proceed only if no photo upload errors or if photo wasn't changed
                if (empty($message)) {
                    // Prepare old data for history
                    $old_data = json_encode([
                        'name' => $student_data['name'], 'dob' => $student_data['dob'], 'email' => $student_data['email'],
                        'mobile_number' => $student_data['mobile_number'], 'username' => $student_data['username'],
                        'city' => $student_data['city'], 'photo' => $student_data['photo'],
                        'school_name' => $student_data['school_name'], 'academic_board' => $student_data['academic_board'],
                        'class' => $student_data['class'], 'is_active' => $student_data['is_active']
                    ]);

                    // Build SQL for update dynamically
                    $sql_update_parts = [];
                    $sql_update_params = [];
                    $sql_update_types = '';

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
                    $sql_update_parts[] = 'edited_by_user_id = ?'; $sql_update_params[] = &$admin_id; $sql_update_types .= 'i';
                    $sql_update_parts[] = 'updated_at = CURRENT_TIMESTAMP';

                    if (!empty($password)) {
                        // MONU: CRITICAL SECURITY FIX - Always hash the password for storage.
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $sql_update_parts[] = 'password_hash = ?';
                        $sql_update_params[] = &$hashed_password;
                        $sql_update_types .= 's';
                    }
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK && empty($message)) {
                        $sql_update_parts[] = 'photo = ?';
                        $sql_update_params[] = &$photo_filename;
                        $sql_update_types .= 's';
                    } else if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') { // Option to remove photo
                         // Delete old photo file if it exists
                         $upload_dir = __DIR__ . '/uploads/photos/';
                         if (!empty($student_data['photo']) && file_exists($upload_dir . $student_data['photo'])) {
                             unlink($upload_dir . $student_data['photo']);
                         }
                         $photo_filename = NULL;
                         $sql_update_parts[] = 'photo = ?';
                         $sql_update_params[] = &$photo_filename;
                         $sql_update_types .= 's';
                    }


                    $sql_update_query = "UPDATE users SET " . implode(', ', $sql_update_parts) . " WHERE user_id = ?";
                    $sql_update_params[] = &$user_id_to_edit;
                    $sql_update_types .= 'i';

                    $stmt_update = mysqli_prepare($conn, $sql_update_query);
                    call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt_update, $sql_update_types], $sql_update_params));

                    if (mysqli_stmt_execute($stmt_update)) {
                        // Re-fetch updated data to show on form (if page reloads without redirect on error)
                        $stmt_fetch_updated = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ?");
                        mysqli_stmt_bind_param($stmt_fetch_updated, "i", $user_id_to_edit);
                        mysqli_stmt_execute($stmt_fetch_updated);
                        $result_fetch_updated = mysqli_stmt_get_result($stmt_fetch_updated);
                        $student_data = mysqli_fetch_assoc($result_fetch_updated); // Update the data shown on the form
                        mysqli_stmt_close($stmt_fetch_updated);

                        // Prepare new data for history
                        $new_data = json_encode([
                            'name' => $student_data['name'], 'dob' => $student_data['dob'], 'email' => $student_data['email'],
                            'mobile_number' => $student_data['mobile_number'], 'username' => $student_data['username'],
                            'city' => $student_data['city'], 'photo' => $student_data['photo'],
                            'school_name' => $student_data['school_name'], 'academic_board' => $student_data['academic_board'],
                            'class' => $student_data['class'], 'is_active' => $student_data['is_active']
                        ]);
                        // Insert into history table
                        $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                        $table_name = 'users';
                        $action_type = 'update';
                        mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $user_id_to_edit, $action_type, $admin_id, $old_data, $new_data);
                        mysqli_stmt_execute($stmt_history);
                        mysqli_stmt_close($stmt_history);
                        
                        $_SESSION['success_message'] = "Student user '" . htmlspecialchars($student_data['username']) . "' updated successfully!";
                        header("Location: student-list.php"); // Redirect to list
                        exit();

                    } else {
                        $message = '<div class="message error">Error updating student user: ' . mysqli_error($conn) . '</div>';
                    }
                    mysqli_stmt_close($stmt_update);
                }
            }
            mysqli_stmt_close($stmt_check);
        }
    }
}

// Define the dummy image path for profile display
$dummy_image_path = '/scholar/assets/img/dummy-profile.png'; // Make sure this dummy image exists!

// Determine the user's current photo path for display in the form
$current_photo_full_path = $dummy_image_path;
if ($student_data && !empty($student_data['photo'])) {
    $potential_user_photo_path = '/scholar/uploads/photos/' . htmlspecialchars($student_data['photo']);
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . $potential_user_photo_path)) {
        $current_photo_full_path = $potential_user_photo_path;
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Student Users</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Edit Student User</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="student-list.php">Student Users</a></li>
                <li class="breadcrumb-item active">Edit Student User</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Student User</h5>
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
                                            <a href="student-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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
    const boardSelect = document.getElementById('academic_board');
    const classSelect = document.getElementById('class');
    
    // Create a copy of all original class options for easy filtering
    const allClassOptions = Array.from(classSelect.options);

    function filterClasses() {
        const selectedBoardId = boardSelect.value;
        // This value is set from PHP and holds the student's saved class ID
        const previouslySelectedClass = classSelect.dataset.previousValue;
        
        // Temporarily store the class that is currently selected in the dropdown
        const currentDropdownValue = classSelect.value;
        
        // Clear all existing options from the class dropdown
        classSelect.innerHTML = '';

        // Loop through the original list of all classes
        allClassOptions.forEach(option => {
            // Always add the default "Select Class" option
            if (option.value === "") {
                classSelect.add(option.cloneNode(true));
            }
            // Add the class option if no board is selected OR if its board ID matches the selected board
            else if (!selectedBoardId || option.dataset.boardId === selectedBoardId) {
                classSelect.add(option.cloneNode(true));
            }
        });

        // After filtering, try to restore the selection. The initial value from the DB is most important.
        if (previouslySelectedClass && classSelect.querySelector('option[value="' + previouslySelectedClass + '"]')) {
             classSelect.value = previouslySelectedClass;
             // Clear the data attribute so it doesn't interfere with subsequent user selections
             classSelect.dataset.previousValue = '';
        } 
        // If the student's saved class wasn't found (e.g., board was just changed), try to keep the user's new selection
        else if (classSelect.querySelector('option[value="' + currentDropdownValue + '"]')) {
            classSelect.value = currentDropdownValue;
        }
        // Otherwise, reset to the default "Select Class"
        else {
            classSelect.value = '';
        }
    }

    // Add an event listener to the board dropdown to trigger the filter on change
    if (boardSelect) {
        boardSelect.addEventListener('change', filterClasses);
    }

    // Run the filter once on page load to set the initial state correctly
    filterClasses();
});
</script>