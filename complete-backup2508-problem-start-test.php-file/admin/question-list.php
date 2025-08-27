<?php
// admin/question-list.php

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
if (isset($_SESSION['success_message'])) {
    $message = '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

// --- PAGINATION SETUP ---
$results_per_page = 20; // Number of questions to display per page
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$start_limit = ($current_page - 1) * $results_per_page;

// --- Data fetching for both academic and competitive questions ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

// --- BASE SQL QUERY CONSTRUCTION ---
// We build the base query parts (FROM, JOINs, WHERE) once to use for both counting and data fetching
$sql_base_from = "FROM questions q
                  LEFT JOIN chapters ch ON q.chapter_id = ch.chapter_id
                  LEFT JOIN subjects sub ON ch.subject_id = sub.subject_id
                  LEFT JOIN users u ON q.created_by_user_id = u.user_id
                  LEFT JOIN classes cl ON sub.class_id = cl.class_id
                  LEFT JOIN academic_boards ab ON cl.board_id = ab.board_id
                  LEFT JOIN competitive_exams ce ON sub.exam_id = ce.exam_id";

$sql_where = " WHERE 1=1";
$params = [];
$types = "";

// Data Scoping Logic based on role
if ($logged_in_user_role === 'institute') {
    // Note: Corrected q.owner_id to q.created_by_user_id based on your SQL schema
    $sql_where .= " AND q.created_by_user_id = ?";
    $params[] = $logged_in_user_id;
    $types .= "i";
} elseif ($logged_in_user_role === 'teacher') {
    // Teacher scoping logic would go here if needed
    // Example:
    // $sql_where .= " AND u.institute_id = (SELECT institute_id FROM users WHERE user_id = ?)";
    // $params[] = $logged_in_user_id;
    // $types .= "i";
}

$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = trim($_GET['search']);
    $search_param = "%" . $search_query . "%";
    $sql_where .= " AND (q.question_text LIKE ? OR ch.chapter_name LIKE ? OR sub.subject_name LIKE ? OR ce.exam_name LIKE ?)";
    array_push($params, $search_param, $search_param, $search_param, $search_param);
    $types .= "ssss";
}


// --- GET TOTAL COUNT FOR PAGINATION ---
$count_sql = "SELECT COUNT(q.question_id) as total " . $sql_base_from . $sql_where;
$count_stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_row = mysqli_fetch_assoc($count_result);
$total_results = $total_row['total'] ?? 0;
$total_pages = ceil($total_results / $results_per_page);
mysqli_stmt_close($count_stmt);


// --- FETCH PAGINATED DATA ---
$data_sql = "SELECT q.*, ch.chapter_name, sub.subject_name, u.username AS creator_username,
                    cl.class_name, ab.board_name, ce.exam_name 
             " . $sql_base_from . $sql_where . "
             ORDER BY q.question_id DESC 
             LIMIT ?, ?";

// Add LIMIT parameters for pagination
$params[] = $start_limit;
$params[] = $results_per_page;
$types .= "ii";

$stmt = mysqli_prepare($conn, $data_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Questions</h6><p class="page-title-description mr-0 d-none d-md-inline-block">Manage All Questions</p></div>
        <div class="page-title-right d-none d-sm-inline-flex"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item active">Questions</li></ol></div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Question List <span class="badge badge-pill badge-primary"><?php echo $total_results; ?> total</span></h5>
                        <div class="pull-right">
                            <a href="add-question.php" class="btn btn-primary btn-sm btn-rounded">Add New Question</a>
                            <a href="import-questions.php" class="btn btn-info btn-sm btn-rounded">Upload Questions (CSV)</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        
                        <form method="GET" action="question-list.php" class="mb-4">
                            <div class="form-group row align-items-center">
                                <div class="col-md-5"><input class="form-control" type="text" name="search" placeholder="Search by question, chapter, subject, exam..." value="<?php echo htmlspecialchars($search_query); ?>"></div>
                                <div class="col-md-4"><button class="btn btn-primary btn-sm" type="submit">Search</button><?php if (!empty($search_query)): ?><a href="question-list.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?></div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Question</th>
                                        <th>Type</th>
                                        <th>Context</th>
                                        <th>Chapter</th>
                                        <th>Subject</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td><?php echo $row['question_id']; ?></td>
                                                <td><?php echo htmlspecialchars(substr($row['question_text'], 0, 40)) . '...'; ?></td>
                                                <td>
                                                    <?php if (!empty($row['class_name'])): ?>
                                                        <span class="badge badge-info">Academic</span>
                                                    <?php elseif (!empty($row['exam_name'])): ?>
                                                        <span class="badge badge-success">Competitive</span>
                                                    <?php else: ?>
                                                         <span class="badge badge-secondary">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                        if (!empty($row['class_name'])) {
                                                            echo htmlspecialchars($row['board_name'] . ' / ' . $row['class_name']);
                                                        } else {
                                                            echo htmlspecialchars($row['exam_name'] ?? 'N/A');
                                                        }
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($row['chapter_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($row['subject_name'] ?? 'N/A'); ?></td>
                                                <td class="action-links">
                                                    <a href="question-edit.php?id=<?php echo $row['question_id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="feather feather-edit"></i></a>
                                                    </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center">No questions found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&search=<?php echo urlencode($search_query); ?>">Previous</a>
                                </li>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_query); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&search=<?php echo urlencode($search_query); ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php 
if (isset($stmt)) { mysqli_stmt_close($stmt); }
include 'footer.php'; 
?>