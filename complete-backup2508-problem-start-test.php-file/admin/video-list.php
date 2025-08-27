<?php
// admin/video-list.php - MODIFIED to include view links

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}
// --- PERMISSION CHECK ---
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

$message = '';
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}

// --- NEW: DEFINE UPLOAD PATHS FOR VIDEOS ---
// IMPORTANT: Adjust '/scholar-test-new' if your project folder name is different.
$project_folder_url = '/scholar-test-new'; 
$video_upload_path = '/admin/uploads/videos/';

// This is the URL used in <a href="..."> links for the browser
$video_upload_base_url = $project_folder_url . $video_upload_path;

// --- DATA FETCHING & SCOPING LOGIC (Unchanged) ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

$sql = "SELECT v.*, ch.chapter_name, sub.subject_name, u.username AS owner_username
        FROM video_tutorials v
        LEFT JOIN chapters ch ON v.chapter_id = ch.chapter_id
        LEFT JOIN subjects sub ON ch.subject_id = sub.subject_id
        LEFT JOIN users u ON v.owner_id = u.user_id
        WHERE 1=1";

$params = [];
$types = "";

if ($logged_in_user_role === 'institute') {
    $sql .= " AND v.owner_id = ?";
    $params[] = $logged_in_user_id; // Pass by value
    $types .= "i";
} elseif ($logged_in_user_role === 'teacher') {
    // A helper function would be cleaner, but for now a direct query is fine.
    $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_teacher, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_teacher);
    $result_teacher = mysqli_stmt_get_result($stmt_teacher);
    $teacher_data = mysqli_fetch_assoc($result_teacher);
    
    if ($teacher_data && !empty($teacher_data['institute_id'])) {
        $institute_id = $teacher_data['institute_id'];
        $sql .= " AND v.owner_id = ?";
        $params[] = $institute_id; // Pass by value
        $types .= "i";
    } else {
        $sql .= " AND 1=0"; 
    }
}


$sql .= " ORDER BY v.video_id DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    // Use call_user_func_array for passing params by reference if needed, otherwise direct passing is fine
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Video Tutorials</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item active">Videos</li></ol></div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Video Tutorial List</h5>
                        <div class="pull-right"><a href="add-video1.php" class="btn btn-primary btn-sm btn-rounded">Add New Video</a></div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Chapter</th>
                                        <th>Type</th>
                                        <th>Owner</th>
                                        <th>Preview</th> <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['video_title']); ?></td>
                                                <td><?php echo htmlspecialchars($row['chapter_name'] ?? 'N/A'); ?></td>
                                                <td><span class="badge badge-info"><?php echo ucfirst($row['video_type']); ?></span></td>
                                                <td><?php echo htmlspecialchars($row['owner_username'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <?php if ($row['video_type'] === 'youtube'): ?>
                                                        <a href="<?php echo htmlspecialchars($row['video_source']); ?>" target="_blank" class="btn btn-danger btn-sm">
                                                            <i class="feather feather-youtube"></i> YouTube
                                                        </a>
                                                    <?php elseif ($row['video_type'] === 'upload' && !empty($row['video_source'])): ?>
                                                        <a href="<?php echo $video_upload_base_url . htmlspecialchars($row['video_source']); ?>" target="_blank" class="btn btn-success btn-sm">
                                                            <i class="feather feather-video"></i> View Upload
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="edit-video.php?id=<?php echo $row['video_id']; ?>" class="btn btn-info btn-sm">Edit</a>
                                                    </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No video tutorials found.</td></tr>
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
<?php include 'footer.php'; ?>