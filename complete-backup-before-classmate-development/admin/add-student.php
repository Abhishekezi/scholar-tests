<?php
// admin/add_student.php

// Includes and initial setup...
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php';
}

// Role check...
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
// Fetch all classes, they will be filtered by JavaScript on the client-side
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve form data...
    $name = trim($_POST['name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $school_name = trim($_POST['school_name'] ?? '');
    $academic_board = $_POST['academic_board'] ?? null;
    $class = $_POST['class'] ?? null;
    $password = $_POST['password'] ?? 'Password@123';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // --- MONU: START CORRECTED OWNERSHIP LOGIC ---
    $actorId = $_SESSION['user_id'];
    $loggedInUserRole = $_SESSION['role'];
    $instituteIdForNewRecord = null; // Default to NULL for admins

    if ($loggedInUserRole === 'institute') {
        // If an institute is adding a student, they are the owner.
        $instituteIdForNewRecord = $actorId;
    } elseif ($loggedInUserRole === 'teacher') {
        // If a teacher is adding a student, find their institute.
        $stmt_get_institute = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
        if ($stmt_get_institute) {
            mysqli_stmt_bind_param($stmt_get_institute, "i", $actorId);
            mysqli_stmt_execute($stmt_get_institute);
            $result = mysqli_stmt_get_result($stmt_get_institute);
            $teacher_data = mysqli_fetch_assoc($result);
            if ($teacher_data && !empty($teacher_data['institute_id'])) {
                $instituteIdForNewRecord = $teacher_data['institute_id'];
            }
            mysqli_stmt_close($stmt_get_institute);
        }
    }
    // For super_admin/sub_admin, instituteIdForNewRecord remains null unless a specific logic is added.
    // --- MONU: END CORRECTED OWNERSHIP LOGIC ---

    // Validation logic...
    if (empty($username) || empty($email) || empty($password)) {
        $message = '<div class="message error">Username, Email, and Password are required.</div>';
    } else {
        // Check for existing user...
        $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">Username or Email already exists.</div>';
        } else {
            // Photo upload logic...
            $photo_filename = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                // ... (photo upload handling code remains the same)
            }
            
            if (empty($message)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // MONU: Added `institute_id` to the INSERT statement
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO users (name, dob, email, mobile_number, username, password_hash, role, city, photo, school_name, academic_board, class, is_active, institute_id, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt_insert) {
                    die("DB Prepare Error: " . mysqli_error($conn));
                }
                
                // MONU: Updated bind_param with an extra 'i' for institute_id
                mysqli_stmt_bind_param($stmt_insert, "sssssssssiiiii",
                    $name, $dob, $email, $mobile_number, $username, $hashed_password, $city, $photo_filename, $school_name, $academic_board, $class, $is_active, $instituteIdForNewRecord, $actorId);

                if (mysqli_stmt_execute($stmt_insert)) {
                    $new_user_id = mysqli_insert_id($conn);
                    
                    // History log (remains correct, uses the actor's ID)
                    $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                    // ... (history logging code remains the same)

                    $_SESSION['success_message'] = "Student user '" . htmlspecialchars($username) . "' added successfully!";
                    header("Location: student-list.php");
                    exit();
                } else {
                    $message = '<div class="message error">Error adding student user: ' . mysqli_error($conn) . '</div>';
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
    const boardSelect = document.getElementById('academic_board');
    const classSelect = document.getElementById('class');
    
    // Create a copy of all original class options for easy filtering
    const allClassOptions = Array.from(classSelect.options);

    function filterClasses() {
        const selectedBoardId = boardSelect.value;
        // This value is set from PHP if the form was submitted and is being re-displayed
        const previouslySelectedClass = classSelect.dataset.previousValue;

        // Temporarily store the currently selected class value
        const currentClassValue = classSelect.value;
        
        // Clear all existing options from the class dropdown
        classSelect.innerHTML = '';

        // Loop through the original list of all classes
        allClassOptions.forEach(option => {
            // Always add the default "Select Class" option
            if (option.value === "") {
                classSelect.add(option);
            }
            // Add the class option if no board is selected OR if its board ID matches the selected board
            else if (!selectedBoardId || option.dataset.boardId === selectedBoardId) {
                classSelect.add(option);
            }
        });

        // After filtering, try to restore the selection
        // First, check if the previously submitted value exists in the new list
        if (previouslySelectedClass && classSelect.querySelector('option[value="' + previouslySelectedClass + '"]')) {
             classSelect.value = previouslySelectedClass;
        } 
        // Then, check if the value selected before the filter was triggered is still valid
        else if (classSelect.querySelector('option[value="' + currentClassValue + '"]')) {
            classSelect.value = currentClassValue;
        }
        // Otherwise, reset to the default "Select Class"
        else {
            classSelect.value = '';
        }

        // Clear the data attribute after using it once
        classSelect.dataset.previousValue = '';
    }

    // Add an event listener to the board dropdown to trigger the filter on change
    if (boardSelect) {
        boardSelect.addEventListener('change', filterClasses);
    }

    // Run the filter once on page load to set the initial state correctly
    filterClasses();
});
</script>