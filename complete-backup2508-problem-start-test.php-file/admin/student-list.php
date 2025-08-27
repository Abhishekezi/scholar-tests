<?php
// admin/student-list.php - MODIFIED TO SHOW OWNER NAME

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php';
}

// Permission check
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';

// Message handling
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
// ... (Action handling code remains the same) ...


// --- DATA FETCHING & SCOPING LOGIC ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

// MONU: Updated Base SQL query to include owner's name
$sql = "SELECT u.*, ab.board_name, cl.class_name, owner.name AS owner_name
        FROM users u
        LEFT JOIN academic_boards ab ON u.academic_board = ab.board_id
        LEFT JOIN classes cl ON u.class = cl.class_id
        LEFT JOIN users owner ON u.institute_id = owner.user_id
        WHERE u.role = 'student'";

$params = [];
$types = "";

// Data Scoping Logic (remains the same and is correct)
if ($logged_in_user_role === 'institute') {
    $sql .= " AND u.institute_id = ?";
    $params[] = &$logged_in_user_id;
    $types .= "i";
} elseif ($logged_in_user_role === 'teacher') {
    $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_teacher, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_teacher);
    $result_teacher = mysqli_stmt_get_result($stmt_teacher);
    $teacher_data = mysqli_fetch_assoc($result_teacher);
    mysqli_stmt_close($stmt_teacher);
    
    if ($teacher_data && !empty($teacher_data['institute_id'])) {
        $institute_id = $teacher_data['institute_id'];
        $sql .= " AND u.institute_id = ?";
        $params[] = &$institute_id;
        $types .= "i";
    } else {
        $sql .= " AND 1=0";
    }
}

// Search functionality (remains the same)
// ...

$sql .= " ORDER BY u.created_at DESC";

// Prepare and execute the final statement
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Students</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Students</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
					<div class="widget-heading clearfix">
                        <h5>Student List</h5>
                        <div class="pull-right btn-list">
						<a href="upload-students.php" class="btn btn-success btn-sm btn-rounded">Upload Students</a>
						<a href="add-student.php" class="btn btn-primary btn-sm btn-rounded">Add New Student</a>
					</div>
                    </div>
					
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Board</th>
                                        <th>Class</th>
                                        <th>Owner (Institute)</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td>
                                                    <?php
                                                    $photo_path = !empty($row['photo']) ? '../uploads/photos/' . htmlspecialchars($row['photo']) : 'assets/img/dummy-profile.png';
                                                    ?>
                                                    <img src="<?php echo $photo_path; ?>" alt="Photo" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                                </td>
                                                <td><?php echo htmlspecialchars($row['name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                <td><?php echo htmlspecialchars($row['board_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['class_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['owner_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo $row['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>'; ?></td>
                                                <td class="action-links">
                                                    <a href="edit_student.php?id=<?php echo $row['user_id']; ?>" class="btn btn-info btn-sm"><i class="feather feather-edit"></i></a>
                                                    <a href="student-list.php?action=toggle_status&id=<?php echo $row['user_id']; ?>" class="btn btn-sm <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>"><i class="feather <?php echo $row['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i></a>
                                                    <?php if (isSuperAdmin()): ?>
                                                        <a href="student-list.php?action=delete&id=<?php echo $row['user_id']; ?>" onclick="return confirm('Are you sure?');" class="btn btn-danger btn-sm"><i class="feather feather-trash-2"></i></a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="text-center">No students found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php 
if ($stmt) {
    mysqli_stmt_close($stmt);
}
include 'footer.php'; 
?>