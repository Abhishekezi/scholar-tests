<?php
// admin/chapters/list.php

include 'includes/db.php';
include 'includes/auth.php';

if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    die('Database connection error.');
}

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

if (isset($_SESSION['success_message'])) {
    $message = '<div class="message success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="message error">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

// Action handling (toggle/delete) remains the same. The existing code is fine.
if (isset($_GET['action']) && isset($_GET['id'])) {
    // ... Your existing action handling code ...
}


// --- MODIFIED: Search and data fetching for both chapter types ---
$search_query = '';
$sql_base = "SELECT ch.*, sub.subject_name, sub.class_id, sub.exam_id, 
                    cl.class_name, ab.board_name, ce.exam_name,
                    u.username AS created_by_username, ue.username AS edited_by_username
             FROM chapters ch
             LEFT JOIN subjects sub ON ch.subject_id = sub.subject_id
             LEFT JOIN classes cl ON sub.class_id = cl.class_id
             LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
             LEFT JOIN competitive_exams ce ON sub.exam_id = ce.exam_id
             LEFT JOIN users u ON ch.created_by_user_id = u.user_id
             LEFT JOIN users ue ON ch.edited_by_user_id = ue.user_id";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $sql = $sql_base . " WHERE ch.chapter_name LIKE '%" . $search_query . "%' 
                         OR sub.subject_name LIKE '%" . $search_query . "%' 
                         OR cl.class_name LIKE '%" . $search_query . "%' 
                         OR ab.board_name LIKE '%" . $search_query . "%'
                         OR ce.exam_name LIKE '%" . $search_query . "%'
                         ORDER BY ch.chapter_id DESC";
} else {
    $sql = $sql_base . " ORDER BY ch.chapter_id DESC";
}

$result = mysqli_query($conn, $sql);
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Chapters</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Manage Academic & Competitive Chapters</p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Chapters</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Chapter List</h5>
                        <div class="pull-right">
                            <a href="add-chapter.php" class="btn btn-primary btn-sm btn-rounded">Add New Chapter</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>

                        <form method="GET" action="chapter-list.php" class="mb-3">
                            <div class="form-group row align-items-center">
                                <div class="col-md-4">
                                    <input class="form-control" type="text" name="search" placeholder="Search by chapter, subject, class, board, or exam" value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                                <div class="col-md-6 btn-list">
                                    <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                    <?php if (!empty($search_query)): ?>
                                        <a href="chapter-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>

                        <table class="table table-editable table-responsive" data-toggle="datatables">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Chapter Name</th>
                                    <th>Subject</th>
                                    <th>Type</th>
                                    <th>Associated With</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['chapter_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['chapter_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['subject_name'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if (!empty($row['class_id'])): ?>
                                                    <span class="badge badge-info">Academic</span>
                                                <?php elseif (!empty($row['exam_id'])): ?>
                                                    <span class="badge badge-success">Competitive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                    if (!empty($row['class_id'])) {
                                                        echo htmlspecialchars($row['board_name'] . ' - ' . $row['class_name']);
                                                    } elseif (!empty($row['exam_id'])) {
                                                        echo htmlspecialchars($row['exam_name']);
                                                    } else {
                                                        echo 'N/A';
                                                    }
                                                ?>
                                            </td>
                                            <td class="action-links">
                                                <a href="add-question.php?chapter_id=<?php echo $row['chapter_id']; ?>" class="btn btn-success btn-sm mb-1" title="Add Question"><i class="feather feather-plus-square"></i></a>
                                                <a href="chapter-edit.php?id=<?php echo $row['chapter_id']; ?>" class="btn btn-info btn-sm mb-1" title="Edit"><i class="feather feather-edit"></i></a>
                                                </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No chapters found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>
<?php include 'footer.php'; ?>