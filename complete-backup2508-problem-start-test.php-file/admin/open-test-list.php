<?php
// admin/open-test-list.php
include 'includes/db.php';
include 'includes/auth.php'; // This will now include the clean version from Step 1
include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Security Check is now handled by auth.php, but we can double-check
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id']) && isSuperAdmin()) {
    $test_id_to_delete = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM open_tests WHERE open_test_id = ?");
    $stmt->bind_param("i", $test_id_to_delete);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Open test deleted successfully.";
    } else {
        $_SESSION['error_message'] = "Error deleting test.";
    }
    header("Location: open-test-list.php");
    exit();
}

// Fetch all open tests with a safer LEFT JOIN
$sql = "SELECT ot.*, u.username as creator_name 
        FROM open_tests ot 
        LEFT JOIN users u ON ot.created_by_user_id = u.user_id 
        ORDER BY ot.created_at DESC";
$result = mysqli_query($conn, $sql);

// Use a compatible while loop to fetch data
$open_tests = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $open_tests[] = $row;
    }
} else {
    // This will help debug if the SQL query itself is the problem
    die("Error fetching open tests: " . mysqli_error($conn));
}

// URL Generation Logic
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domain = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $domain . '/scholar-test-new/';

?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Open Scholarship Tests</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Manage public-facing tests for lead generation</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Open Tests</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Test List</h5>
                        <div class="pull-right">
                            <a href="add-edit-open-test.php" class="btn btn-primary btn-sm btn-rounded">Add New Test</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Test Title</th>
                                        <th>Shareable Link</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($open_tests)): ?>
                                        <?php foreach ($open_tests as $test): ?>
                                            <?php
                                                $share_link = $base_url . "take-open-test.php?test_id=" . $test['open_test_id'] . "&creator_id=" . $_SESSION['user_id'];
                                            ?>
                                            <tr>
                                                <td><?php echo $test['open_test_id']; ?></td>
                                                <td><?php echo htmlspecialchars($test['test_title']); ?></td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control form-control-sm" id="shareLink<?php echo $test['open_test_id']; ?>" value="<?php echo $share_link; ?>" readonly>
                                                        <div class="input-group-append">
                                                            <button class="btn btn-sm btn-outline-secondary copy-btn" type="button" data-target="#shareLink<?php echo $test['open_test_id']; ?>">Copy</button>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $test['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo $test['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td class="text-nowrap">
                                                    <a href="manage-open-test-questions.php?test_id=<?php echo $test['open_test_id']; ?>" class="btn btn-info btn-sm" title="Manage Questions"><i class="feather feather-list"></i></a>
                                                    <a href="view-open-test-attempts.php?test_id=<?php echo $test['open_test_id']; ?>" class="btn btn-success btn-sm" title="View Attempts"><i class="feather feather-users"></i></a>
                                                    <a href="add-edit-open-test.php?id=<?php echo $test['open_test_id']; ?>" class="btn btn-primary btn-sm" title="Edit Test Details"><i class="feather feather-edit"></i></a>
                                                    <?php if(isSuperAdmin()): ?>
                                                        <a href="open-test-list.php?action=delete&id=<?php echo $test['open_test_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this test and all its questions?');" title="Delete Test"><i class="feather feather-trash-2"></i></a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center">No open tests found. Click "Add New Test" to create one.</td></tr>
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

<script>
// JavaScript for the copy button
document.querySelectorAll('.copy-btn').forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.dataset.target;
        const input = document.querySelector(targetId);
        input.select();
        input.setSelectionRange(0, 99999);
        document.execCommand('copy');
        this.textContent = 'Copied!';
        setTimeout(() => { this.textContent = 'Copy'; }, 2000);
    });
});
</script>