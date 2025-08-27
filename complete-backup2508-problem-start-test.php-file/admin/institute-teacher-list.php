<?php
// admin/institute-teacher-list.php

include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';

if (!isInstitute()) {
    header("Location: index.php");
    exit();
}

include 'sidebar-institute.php';

$message = '';
$institute_id = $_SESSION['user_id'];

// --- Handle Actions (Toggle Status) ---
if (isset($_GET['action']) && $_GET['action'] == 'toggle' && isset($_GET['id'])) {
    $teacher_id_to_toggle = (int)$_GET['id'];
    
    // Security Check: Make sure this teacher belongs to the logged-in institute before acting
    $stmt_check = $conn->prepare("SELECT is_active FROM users WHERE user_id = ? AND institute_id = ? AND role = 'teacher'");
    $stmt_check->bind_param("ii", $teacher_id_to_toggle, $institute_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 1) {
        $current_status = $result_check->fetch_assoc()['is_active'];
        $new_status = $current_status == 1 ? 0 : 1;
        
        $stmt_toggle = $conn->prepare("UPDATE users SET is_active = ? WHERE user_id = ?");
        $stmt_toggle->bind_param("ii", $new_status, $teacher_id_to_toggle);
        if ($stmt_toggle->execute()) {
            $message = '<div class="alert alert-success">Teacher status updated successfully!</div>';
        }
        $stmt_toggle->close();
    }
    $stmt_check->close();
}

// Fetch all teachers belonging to this institute
$stmt = $conn->prepare("SELECT user_id, name, username, email, mobile_number, is_active FROM users WHERE institute_id = ? AND role = 'teacher' ORDER BY name ASC");
$stmt->bind_param("i", $institute_id);
$stmt->execute();
$teachers = $stmt->get_result();

?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Manage Teachers</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="institute-dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">View Teachers</li></ol></div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Your Teachers</h5>
                        <div class="pull-right"><a href="institute-add-teacher.php" class="btn btn-primary btn-sm btn-rounded">Add New Teacher</a></div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Mobile</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($teachers->num_rows > 0): ?>
                                        <?php while ($teacher = $teachers->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                                <td><?php echo htmlspecialchars($teacher['username']); ?></td>
                                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                                <td><?php echo htmlspecialchars($teacher['mobile_number']); ?></td>
                                                <td>
                                                    <?php if ($teacher['is_active'] == 1): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="action-links">
                                                    <a href="institute-edit-teacher.php?id=<?php echo $teacher['user_id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="feather feather-edit"></i></a>
                                                    <a href="institute-teacher-list.php?action=toggle&id=<?php echo $teacher['user_id']; ?>" 
                                                       class="btn btn-sm <?php echo $teacher['is_active'] ? 'btn-warning' : 'btn-success'; ?>" 
                                                       title="<?php echo $teacher['is_active'] ? 'Deactivate' : 'Activate'; ?>"
                                                       onclick="return confirm('Are you sure you want to change this teacher\'s status?');">
                                                       <i class="feather <?php echo $teacher['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">You have not added any teachers yet.</td></tr>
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
$stmt->close();
include 'footer.php'; 
?>