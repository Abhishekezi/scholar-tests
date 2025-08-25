<?php
// admin/notes-list.php - CORRECTED

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    // MODIFIED: This should point to your admin sidebar file
    include 'sidebar-admin.php'; 
}

// --- PERMISSION CHECK ---
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';

// --- MESSAGE & ACTION HANDLING ---
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
// ... (rest of your action handling code) ...

// --- DEFINE UPLOAD PATHS ---
$project_folder_url = '/scholar-test-new'; 
$notes_upload_path = '/admin/uploads/notes/';
$notes_upload_base_url = $project_folder_url . $notes_upload_path;
$notes_upload_base_dir = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . $project_folder_url . $notes_upload_path;
// --- END PATHS ---


// --- DATA FETCHING & SCOPING LOGIC ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

// Base SQL Query
$sql = "SELECT cn.*, ch.chapter_name, sub.subject_name, u.username AS owner_username
        FROM chapter_notes cn
        LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id
        LEFT JOIN subjects sub ON ch.subject_id = sub.subject_id
        LEFT JOIN users u ON cn.owner_id = u.user_id
        WHERE 1=1"; 

$params = [];
$types = "";

if ($logged_in_user_role === 'institute') {
    $sql .= " AND cn.owner_id = ?";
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
        $sql .= " AND cn.owner_id = ?";
        $params[] = &$institute_id;
        $types .= "i";
    } else {
        $sql .= " AND 1=0";
    }
}

// Handle search functionality
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = trim($_GET['search']);
    $search_param = "%" . $search_query . "%";
    $sql .= " AND (cn.note_title LIKE ? OR ch.chapter_name LIKE ? OR sub.subject_name LIKE ?)";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $params[] = &$search_param;
    $types .= "sss";
}

$sql .= " ORDER BY cn.note_id DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>


<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Chapter Notes</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Academic Chapter Notes list</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Chapter Notes</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Chapter Notes List</h5>
                        <div class="pull-right">
                            <a href="add-notes.php" class="btn btn-primary btn-sm btn-rounded">Add New Note</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>

                        <form method="GET" action="notes-list.php" class="mb-4">
                            </form>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Note Title</th>
                                        <th>Chapter</th>
                                        <th>Subject</th>
                                        <th>Owner</th>
                                        <th>File</th>
                                        <th>Last Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['note_id']); ?></td>
                                                <td><?php echo htmlspecialchars($row['note_title']); ?></td>
                                                <td><?php echo htmlspecialchars($row['chapter_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['subject_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['owner_username'] ?? 'Admin'); ?></td>
                                                <td>
                                                    <?php
                                                    $file_path = $notes_upload_base_dir . $row['note_content'];
                                                    $file_url = $notes_upload_base_url . $row['note_content'];
                                                    if (!empty($row['note_content']) && file_exists($file_path)): ?>
                                                        <a href="<?php echo htmlspecialchars($file_url); ?>" target="_blank" class="btn btn-sm btn-info" title="View Note File">
                                                            <i class="feather feather-eye"></i> View File
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No File</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d M Y, h:i A', strtotime($row['updated_at'])); ?></td>
                                                <td class="action-links">
                                                    <a href="notes-edit.php?id=<?php echo $row['note_id']; ?>" class="btn btn-info btn-sm"><i class="feather feather-edit"></i></a>
                                                    </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No chapter notes found.</td>
                                        </tr>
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