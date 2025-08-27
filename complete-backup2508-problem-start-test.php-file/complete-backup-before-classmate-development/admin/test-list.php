<?php
// admin/test-list.php - CORRECTED & UPDATED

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
// Handle messages from other pages (e.g., after adding/editing a test)
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}

// --- DATA FETCHING & SCOPING LOGIC ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

// --- UPDATED: SQL Query with all necessary LEFT JOINs to fetch scope names ---
$sql = "SELECT 
            t.*, 
            u.username AS owner_username,
            b.board_name,
            c.class_name,
            s.subject_name,
            ch.chapter_name,
            ce.exam_name,
            (SELECT COUNT(*) FROM attempted_tests WHERE test_id = t.test_id) AS total_attempts
        FROM tests t
        LEFT JOIN users u ON t.owner_id = u.user_id
        LEFT JOIN academic_boards b ON t.board_id = b.board_id
        LEFT JOIN classes c ON t.class_id = c.class_id
        LEFT JOIN subjects s ON t.subject_id = s.subject_id
        LEFT JOIN chapters ch ON t.chapter_id = ch.chapter_id
        LEFT JOIN competitive_exams ce ON t.exam_id = ce.exam_id
        WHERE 1=1";

$params = [];
$types = "";

// Data Scoping based on user role
if ($logged_in_user_role === 'institute') {
    $sql .= " AND t.owner_id = ?";
    $params[] = $logged_in_user_id;
    $types .= "i";
} elseif ($logged_in_user_role === 'teacher') {
    $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_teacher, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_teacher);
    $result_teacher = mysqli_stmt_get_result($stmt_teacher);
    $teacher_data = mysqli_fetch_assoc($result_teacher);
    mysqli_stmt_close($stmt_teacher);
    
    $institute_id = $teacher_data['institute_id'] ?? -1; // Default to an impossible ID if no institute
    $sql .= " AND t.owner_id = ?";
    $params[] = $institute_id;
    $types .= "i";
}

// Handle search functionality
$search_query = '';
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
    $search_param = "%" . $search_query . "%";
    $sql .= " AND (t.test_name LIKE ? OR t.test_type LIKE ?)";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Tests</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Tests</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Test List</h5>
                        <div class="pull-right"><a href="add-test.php" class="btn btn-primary btn-sm btn-rounded">Add New Test</a></div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>

                        <form method="GET" action="test-list.php" class="my-3">
                            <div class="form-group row" style="align-items: center;">
                                <label class="col-md-2 col-form-label" for="search_test">Search Test:</label>
                                <div class="col-md-4">
                                    <input class="form-control" id="search_test" type="text" name="search" placeholder="Search by test name or type" value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                                <div class="col-md-6 btn-list">
                                    <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                    <?php if (!empty($search_query)): ?>
                                        <a href="test-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Test Name</th>
                                        <th>Type</th>
                                        <th>Duration</th>
                                        <th>Display Qs</th>
                                        <th>Scope</th>
                                        <th>Attempts</th>
                                        <th>Last Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['test_id']); ?></td>
                                                <td><?php echo htmlspecialchars($row['test_name']); ?></td>
                                                <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['test_type']))); ?></td>
                                                <td><?php echo htmlspecialchars($row['duration_minutes']); ?> mins</td>
                                                <td><?php echo htmlspecialchars($row['num_questions_to_display']); ?></td>
                                                <td>
                                                    <?php
                                                        // --- UPDATED: Scope Display Logic ---
                                                        $scope_parts = [];
                                                        // This logic now works because the query provides all the name keys
                                                        if (!empty($row['exam_name']))    $scope_parts[] = $row['exam_name'];
                                                        if (!empty($row['board_name']))   $scope_parts[] = $row['board_name'];
                                                        if (!empty($row['class_name']))   $scope_parts[] = $row['class_name'];
                                                        if (!empty($row['subject_name'])) $scope_parts[] = $row['subject_name'];
                                                        if (!empty($row['chapter_name'])) $scope_parts[] = $row['chapter_name'];
                                                        
                                                        echo htmlspecialchars(implode(' -> ', $scope_parts));
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($row['total_attempts']); ?></td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($row['updated_at'])); ?></td>
                                                <td class="action-links">
                                                    <a href="test_edit.php?id=<?php echo $row['test_id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="feather feather-edit"></i></a>
                                                    </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">No tests found.</td>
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