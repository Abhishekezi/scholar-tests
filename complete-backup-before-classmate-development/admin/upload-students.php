<?php
// admin/upload-students.php - CORRECTED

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
    header("Location: index.php");
    exit();
}

$message = '';
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);

function generateUniqueUsername($name, $conn) {
    // ... (This function is correct and unchanged)
    $parts = explode(' ', strtolower(trim($name)));
    $firstname = preg_replace("/[^a-z0-9]/", "", $parts[0]);
    $lastname = count($parts) > 1 ? preg_replace("/[^a-z0-9]/", "", end($parts)) : '';
    $base_username = !empty($lastname) ? $firstname . substr($lastname, 0, 1) : $firstname . substr($firstname, 0, 1);
    $username = $base_username;
    $random_chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    while (true) {
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows == 0) {
            $stmt_check->close();
            return $username;
        }
        $stmt_check->close();
        $username = $base_username . $random_chars[rand(0, strlen($random_chars) - 1)];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['student_csv'])) {
    
    $board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
    $class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;

    if (empty($board_id) || empty($class_id)) {
        $message = '<div class="alert alert-danger">Please select a Board and Class before uploading the file.</div>';
    } elseif ($_FILES['student_csv']['error'] == UPLOAD_ERR_OK && is_uploaded_file($_FILES['student_csv']['tmp_name'])) {
        
        // --- CORRECTED: Logic to determine the true owner ID for all new students ---
        $uploader_id = $_SESSION['user_id'];
        $uploader_role = $_SESSION['role'];
        $owner_id_for_new_students = $uploader_id; // Default for Admins, Institutes, and individual Teachers

        // If the uploader is a teacher mapped to an institute, the institute is the owner.
        if ($uploader_role === 'teacher') {
            $stmt_inst = $conn->prepare("SELECT institute_id FROM users WHERE user_id = ?");
            $stmt_inst->bind_param("i", $uploader_id);
            $stmt_inst->execute();
            $teacher_data = $stmt_inst->get_result()->fetch_assoc();
            if ($teacher_data && !empty($teacher_data['institute_id'])) {
                $owner_id_for_new_students = $teacher_data['institute_id']; // The institute becomes the owner
            }
            $stmt_inst->close();
        }
        
        // ... (The rest of the file processing logic is the same)
        $file = fopen($_FILES['student_csv']['tmp_name'], 'r');
        fgetcsv($file); 

        $success_count = 0;
        $skipped_records = [];
        $default_password_hash = password_hash("Password@123", PASSWORD_DEFAULT);
        $role = 'student';

        $stmt_check_dup = $conn->prepare("SELECT user_id FROM users WHERE mobile_number = ? OR (email IS NOT NULL AND email = ? AND email != '')");
        $stmt_insert = $conn->prepare("INSERT INTO users (name, mobile_number, email, academic_board, class, username, password_hash, role, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");

        while (($row = fgetcsv($file)) !== FALSE) {
            $name = trim($row[0] ?? '');
            $mobile = trim($row[1] ?? '');
            $email = !empty(trim($row[2] ?? '')) ? trim($row[2]) : null;

            if (empty($name) || empty($mobile)) {
                $skipped_records[] = "Row skipped: Missing mandatory Name or Mobile Number.";
                continue;
            }

            $stmt_check_dup->bind_param("ss", $mobile, $email);
            $stmt_check_dup->execute();
            if ($stmt_check_dup->get_result()->num_rows > 0) {
                $skipped_records[] = "Row for '{$name}' skipped: Mobile or Email already exists.";
                continue;
            }
            
            $username = generateUniqueUsername($name, $conn);
            
            // Bind the correctly determined owner ID to the last '?'
            $stmt_insert->bind_param("sssiisssi", $name, $mobile, $email, $board_id, $class_id, $username, $default_password_hash, $role, $owner_id_for_new_students);
            
            if ($stmt_insert->execute()) {
                $success_count++;
            } else {
                $skipped_records[] = "Row for '{$name}' skipped: Database insert failed.";
            }
        }
        fclose($file);
        $stmt_check_dup->close();
        $stmt_insert->close();

        $message = "<div class='alert alert-success'>Process complete. Successfully imported {$success_count} students.</div>";
        if (!empty($skipped_records)) {
            $message .= "<div class='alert alert-warning'><strong>" . count($skipped_records) . " records were skipped:</strong><br>" . implode("<br>", array_map('htmlspecialchars', $skipped_records)) . "</div>";
        }
    } else {
        $message = '<div class="alert alert-danger">File upload failed. Please try again.</div>';
    }
}

// The rest of your upload-students.php file (HTML form and JS) does not need to be changed.
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Upload Students</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item"><a href="student-list.php">Students</a></li><li class="breadcrumb-item active">Upload</li></ol></div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Bulk Upload Students via CSV</h5>
                        <?php echo $message; ?>

                        <form action="upload-students.php" method="POST" enctype="multipart/form-data" class="mt-4">
                            
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="board_id">Select Board</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="board_id" name="board_id" required>
                                        <option value="">-- Select a Board --</option>
                                        <?php foreach ($all_boards as $board): ?>
                                            <option value="<?php echo $board['board_id']; ?>"><?php echo htmlspecialchars($board['board_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="class_id" name="class_id" required disabled>
                                        <option value="">-- Select a Board First --</option>
                                    </select>
                                </div>
                            </div>
                            <hr>

                            <div class="alert alert-info">
                                <strong>Instructions:</strong>
                                <ol class="mb-0">
                                    <li>First, select the Board and Class where you want to add students.</li>
                                    <li>Download the simpler CSV template. It only requires Name, Mobile, and Email.</li>
                                    <li>Fill the template and save it.</li>
                                    <li>Choose the file below and click "Upload and Process".</li>
                                </ol>
                            </div>
                            <div class="form-group mt-3">
                                <label for="student_csv">Select CSV File to Upload</label>
                                <input type="file" id="student_csv" name="student_csv" class="form-control-file" accept=".csv" required>
                                <hr>
                                <a href="download-template.php" class="btn btn-secondary btn-sm">Download Template</a>
                            </div>
                            <button type="submit" class="btn btn-primary btn-rounded">Upload and Process File</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const allClasses = <?php echo json_encode($all_classes); ?>;
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');

    boardSelect.addEventListener('change', function() {
        const boardId = this.value;
        classSelect.innerHTML = '<option value="">-- Loading Classes --</option>'; // Reset
        classSelect.disabled = true;

        if (!boardId) {
            classSelect.innerHTML = '<option value="">-- Select a Board First --</option>';
            return;
        }

        const filteredClasses = allClasses.filter(c => c.board_id == boardId);
        
        // Short delay to simulate loading, can be removed
        setTimeout(() => {
            classSelect.innerHTML = '<option value="">-- Select a Class --</option>';
            if (filteredClasses.length > 0) {
                filteredClasses.forEach(cls => {
                    const option = new Option(cls.class_name, cls.class_id);
                    classSelect.add(option);
                });
                classSelect.disabled = false;
            } else {
                classSelect.innerHTML = '<option value="">-- No Classes Found for this Board --</option>';
            }
        }, 200);
    });
});
</script>

<?php include 'footer.php'; ?>