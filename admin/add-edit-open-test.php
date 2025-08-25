<?php
// admin/add-edit-open-test.php
include 'includes/db.php';
include 'includes/auth.php';

// Security Check
if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$is_edit_mode = false;
$test_id = $_GET['id'] ?? null;
$test_data = ['test_title' => '', 'description' => '', 'is_active' => 1];

if ($test_id) {
    $is_edit_mode = true;
    $stmt = $conn->prepare("SELECT * FROM open_tests WHERE open_test_id = ?");
    $stmt->bind_param("i", $test_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $test_data = $result->fetch_assoc();
    } else {
        $_SESSION['error_message'] = "Test not found.";
        header("Location: open-test-list.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['test_title']);
    $description = trim($_POST['description']);
    $is_active = $_POST['is_active'];
    $admin_id = $_SESSION['user_id'];

    if (empty($title)) {
        $message = '<div class="alert alert-danger">Test title is required.</div>';
    } else {
        if ($is_edit_mode) {
            // Update existing test
            $stmt = $conn->prepare("UPDATE open_tests SET test_title = ?, description = ?, is_active = ? WHERE open_test_id = ?");
            $stmt->bind_param("ssii", $title, $description, $is_active, $test_id);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Test updated successfully!";
            } else {
                $_SESSION['error_message'] = "Error updating test.";
            }
            header("Location: open-test-list.php");
            exit();
        } else {
            // Insert new test
            $stmt = $conn->prepare("INSERT INTO open_tests (test_title, description, is_active, created_by_user_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssii", $title, $description, $is_active, $admin_id);
            if ($stmt->execute()) {
                $new_test_id = $stmt->insert_id;
                $_SESSION['success_message'] = "Test created successfully! Now add questions.";
                header("Location: manage-open-test-questions.php?test_id=" . $new_test_id);
                exit();
            } else {
                $_SESSION['error_message'] = "Error creating test.";
                header("Location: open-test-list.php");
                exit();
            }
        }
    }
}

include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5"><?php echo $is_edit_mode ? 'Edit Open Test' : 'Add Open Test'; ?></h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="open-test-list.php">Open Tests</a></li>
                <li class="breadcrumb-item active"><?php echo $is_edit_mode ? 'Edit' : 'Add'; ?></li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-8 offset-md-2 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title"><?php echo $is_edit_mode ? 'Edit Test Details' : 'Create New Test'; ?></h5>
                        <?php echo $message ?? ''; ?>
                        <form action="" method="POST">
                            <div class="form-group">
                                <label for="test_title">Test Title</label>
                                <input type="text" class="form-control" id="test_title" name="test_title" value="<?php echo htmlspecialchars($test_data['test_title']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($test_data['description']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="is_active">Status</label>
                                <select class="form-control" id="is_active" name="is_active">
                                    <option value="1" <?php echo ($test_data['is_active'] == 1) ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo ($test_data['is_active'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Test</button>
                            <a href="open-test-list.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>