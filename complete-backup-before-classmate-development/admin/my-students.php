<?php
// admin/my-students.php
include 'includes/db.php';
include 'includes/auth.php';

// Redirect if not an institute or teacher
if (!isInstitute() && !isTeacher()) {
    header("Location: index.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$owner_ids_to_query = [$current_user_id];
$page_title = "My Students";

// If the logged-in user is an Institute, they can also see students of their teachers.
if (isInstitute()) {
    $page_title = "All Students in My Institute";
    $stmt_teachers = $conn->prepare("SELECT user_id FROM users WHERE institute_id = ? AND role = 'teacher'");
    $stmt_teachers->bind_param("i", $current_user_id);
    $stmt_teachers->execute();
    $result_teachers = $stmt_teachers->get_result();
    while ($teacher = $result_teachers->fetch_assoc()) {
        $owner_ids_to_query[] = $teacher['user_id'];
    }
    $stmt_teachers->close();
}

// Prepare the query to fetch students created by the logged-in user (and their teachers if they are an institute)
$placeholders = implode(',', array_fill(0, count($owner_ids_to_query), '?'));
$sql = "SELECT * FROM users WHERE role = 'student' AND created_by_user_id IN ($placeholders) ORDER BY created_at DESC";

$stmt_students = $conn->prepare($sql);
$stmt_students->bind_param(str_repeat('i', count($owner_ids_to_query)), ...$owner_ids_to_query);
$stmt_students->execute();
$students = $stmt_students->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_students->close();

include 'header.php';
include 'sidebar-institute.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5"><?php echo $page_title; ?></h6></div>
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
                    </div
					
                    <div class="widget-body clearfix">
                        <table class="table table-striped" data-toggle="datatables">
                            <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Mobile</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php if (!empty($students)): ?>
                                    <?php foreach($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['mobile_number']); ?></td>
                                        <td><a href="edit-student.php?id=<?php echo $student['user_id']; ?>" class="btn btn-sm btn-info">Edit</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center">You have not added any students yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>