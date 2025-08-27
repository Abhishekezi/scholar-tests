<?php
// admin/edit_student.php

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php';
}

$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';
$student_data = null;
$user_id_to_edit = null;

$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

if (isset($_GET['id'])) {
    $user_id_to_edit = (int)$_GET['id'];

    $stmt_fetch = mysqli_prepare($conn, "SELECT user_id, name, dob, email, mobile_number, username, city, photo, school_name, academic_board, class, is_active FROM users WHERE user_id = ? AND role = 'student'");
    mysqli_stmt_bind_param($stmt_fetch, "i", $user_id_to_edit);
    mysqli_stmt_execute($stmt_fetch);
    $result_fetch = mysqli_stmt_get_result($stmt_fetch);

    if (mysqli_num_rows($result_fetch) > 0) {
        $student_data = mysqli_fetch_assoc($result_fetch);
    } else {
        $_SESSION['error_message'] = "Student user not found.";
        header("Location: student-list.php");
        exit();
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $_SESSION['error_message'] = "No Student ID specified.";
    header("Location: student-list.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student_data) {
    // Retrieve and trim form data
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
    $admin_id = $_SESSION['user_id'];

    // Validation
    if (empty($username) || empty($email)) {
        $message = '<div class="alert alert-danger">Username and Email are required.</div>';
    } else {
        // Check for uniqueness
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
        mysqli_stmt_bind_param($stmt_check, "ssi", $username, $email, $user_id_to_edit);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="alert alert-danger">Username or Email already exists for another user.</div>';
        } else {
            // MONU: FIX - Corrected the path to go up one directory
            $photo_filename = $student_data['photo']; // Keep old photo by default
            $upload_dir = __DIR__ . '/../uploads/photos/';

            // Check if user wants to remove the photo
            if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
                if (!empty($photo_filename) && file_exists($upload_dir . $photo_filename)) {
                    unlink($upload_dir . $photo_filename);
                }
                $photo_filename = null; // Set to NULL for DB update
            }

            // Check for new photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                // ... (File upload logic is the same as in add-student.php)
                $file_tmp_name = $_FILES['photo']['tmp_name'];
                $file_extension = strtolower(pathinfo(basename($_FILES['photo']['name']), PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid('student_', true) . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp_name, $upload_path)) {
                        // Delete old photo if it existed
                        if (!empty($student_data['photo']) && file_exists($upload_dir . $student_data['photo'])) {
                            unlink($upload_dir . $student_data['photo']);
                        }
                        $photo_filename = $new_file_name;
                    } else {
                        $message = '<div class="alert alert-danger">Error: Could not move new uploaded file.</div>';
                    }
                } else {
                    $message = '<div class="alert alert-danger">Invalid new photo file type.</div>';
                }
            }
            
            if (empty($message)) {
                // MONU: FIX - Simplified the SQL update logic for better readability
                if (!empty($password)) {
                    // If a new password is set, include it in the update
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_update = mysqli_prepare($conn, "UPDATE users SET name=?, dob=?, email=?, mobile_number=?, username=?, city=?, photo=?, school_name=?, academic_board=?, class=?, is_active=?, edited_by_user_id=?, password_hash=? WHERE user_id = ?");
                    mysqli_stmt_bind_param($stmt_update, "sssssssssiiisi", $name, $dob, $email, $mobile_number, $username, $city, $photo_filename, $school_name, $academic_board, $class, $is_active, $admin_id, $hashed_password, $user_id_to_edit);
                } else {
                    // If no new password, update without changing the password
                    $stmt_update = mysqli_prepare($conn, "UPDATE users SET name=?, dob=?, email=?, mobile_number=?, username=?, city=?, photo=?, school_name=?, academic_board=?, class=?, is_active=?, edited_by_user_id=? WHERE user_id = ?");
                    mysqli_stmt_bind_param($stmt_update, "sssssssssiiii", $name, $dob, $email, $mobile_number, $username, $city, $photo_filename, $school_name, $academic_board, $class, $is_active, $admin_id, $user_id_to_edit);
                }

                if (mysqli_stmt_execute($stmt_update)) {
                    $_SESSION['success_message'] = "Student '" . htmlspecialchars($username) . "' updated successfully!";
                    header("Location: student-list.php");
                    exit();
                } else {
                    $message = '<div class="alert alert-danger">Error updating student: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt_update);
            }
        }
        mysqli_stmt_close($stmt_check);
    }
}

// MONU: FIX - Rewrote this block for clarity and correct relative paths
$dummy_image_path = '../assets/img/dummy-profile.png';
$current_photo_web_path = $dummy_image_path;

if ($student_data && !empty($student_data['photo'])) {
    // The path for the <img> src attribute (web path)
    $potential_web_path = '../uploads/photos/' . htmlspecialchars($student_data['photo']);
    // The path to check on the server's file system
    $potential_server_path = __DIR__ . '/../uploads/photos/' . $student_data['photo'];
    
    if (file_exists($potential_server_path)) {
        $current_photo_web_path = $potential_web_path;
    }
}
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
                <li class="breadcrumb-item active">Edit Student</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Student: <?php echo htmlspecialchars($student_data['name']); ?></h5>
                        <?php echo $message; ?>

                        <?php if ($student_data): ?>
                            <form action="edit_student.php?id=<?php echo $user_id_to_edit; ?>" method="POST" enctype="multipart/form-data">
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
                                    <label class="col-md-3 col-form-label" for="password">New Password:</label>
                                    <div class="col-md-9">
                                        <input type="password" id="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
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
                                                        <?php echo ($board['board_id'] == ($student_data['academic_board'] ?? '')) ? 'selected' : ''; ?>>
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
                                                        data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>">
                                                    <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Current Photo:</label>
                                    <div class="col-md-9">
                                        <img src="<?php echo htmlspecialchars($current_photo_web_path); ?>" alt="Profile Photo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px;">
                                        <?php if (!empty($student_data['photo'])): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                                                <label class="form-check-label" for="remove_photo">Remove current photo</label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="photo">Upload New Photo:</label>
                                    <div class="col-md-9">
                                        <input type="file" id="photo" name="photo" accept="image/*">
                                        <small class="text-muted">Upload a new photo to replace the current one.</small>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="is_active">Status:</label>
                                    <div class="col-md-9">
                                        <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($student_data['is_active']) ? 'checked' : ''; ?>>
                                        <label for="is_active" class="col-form-label">Active</label>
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
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
// Your original, working JavaScript for filtering classes is perfectly fine.
document.addEventListener('DOMContentLoaded', function() {
    const boardSelect = document.getElementById('academic_board');
    const classSelect = document.getElementById('class');
    
    const allClassOptions = Array.from(classSelect.options);

    function filterClasses() {
        const selectedBoardId = boardSelect.value;
        const previouslySelectedClassId = classSelect.dataset.previousValue;
        
        classSelect.innerHTML = '';
        
        allClassOptions.forEach(option => {
            if (option.value === "" || !selectedBoardId || option.dataset.boardId === selectedBoardId) {
                classSelect.add(option.cloneNode(true));
            }
        });

        // After filtering, set the correct selected class
        if (previouslySelectedClassId && classSelect.querySelector('option[value="' + previouslySelectedClassId + '"]')) {
            classSelect.value = previouslySelectedClassId;
        } else {
            classSelect.value = '';
        }
    }

    if (boardSelect) {
        boardSelect.addEventListener('change', function() {
            // When user manually changes board, clear the 'previous value' so it doesn't force an old selection
            classSelect.dataset.previousValue = ''; 
            filterClasses();
        });
    }

    // Initial filter on page load to show correct classes for the student's saved board
    filterClasses();
});
</script>