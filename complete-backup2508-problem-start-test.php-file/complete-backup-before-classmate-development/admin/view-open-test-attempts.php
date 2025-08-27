<?php
// admin/view-open-test-attempts.php
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Security Check
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$test_id_filter = $_GET['test_id'] ?? null;
$page_title = "All My Test Attempts";

$sql = "SELECT att.*, ot.test_title 
        FROM open_test_attempts att
        JOIN open_tests ot ON att.open_test_id = ot.open_test_id
        WHERE att.test_creator_id = ?";

if ($test_id_filter) {
    $sql .= " AND att.open_test_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $admin_id, $test_id_filter);
    $test_info = $conn->query("SELECT test_title FROM open_tests WHERE open_test_id = " . (int)$test_id_filter)->fetch_assoc();
    $page_title = "Attempts for: " . htmlspecialchars($test_info['test_title']);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $admin_id);
}

$stmt->execute();
$attempts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5"><?php echo $page_title; ?></h6>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Student Leads / Attempts</h5>
                    </div>
                    <div class="widget-body clearfix">
                        <div class="table-responsive">
                            <table class="table" data-toggle="datatables">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Contact</th>
                                        <th>Location</th>
                                        <th>Test</th>
                                        <th>Score</th>
                                        <th>Remark</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($attempts)): ?>
                                        <?php foreach ($attempts as $att): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($att['student_name']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($att['student_email']); ?><br>
                                                <?php echo htmlspecialchars($att['student_mobile']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($att['student_city']); ?></td>
                                            <td><?php echo htmlspecialchars($att['test_title']); ?></td>
                                            <td><?php echo $att['score'] . ' / ' . $att['total_questions'] . ' (' . $att['percentage'] . '%)'; ?></td>
                                            <td>
                                                <span class="badge badge-info"><?php echo htmlspecialchars($att['remark']); ?></span>
                                            </td>
                                            <td><?php echo date('d M Y, h:i A', strtotime($att['attempt_timestamp'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center">No attempts found for your links yet.</td></tr>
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