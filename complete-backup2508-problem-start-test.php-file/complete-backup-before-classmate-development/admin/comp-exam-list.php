<?php
// admin/competitive_exams/list.php
// This file will now manage Competitive Exams, integrating PHP logic with the provided design.

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in Comp-exam-list.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---


// -- AJAX ACTION to get classes for an exam --
if (isset($_GET['action']) && $_GET['action'] === 'get_exam_classes' && isset($_GET['exam_id'])) {
    header('Content-Type: application/json');
    $exam_id = intval($_GET['exam_id']);
    
    // Fetch all active classes
    $all_classes = [];
    $class_sql = "SELECT c.class_id, c.class_name, b.board_name FROM classes c JOIN academic_boards b ON c.board_id = b.board_id WHERE c.is_active = 1 ORDER BY b.board_name, c.class_name";
    $class_result = mysqli_query($conn, $class_sql);
    if ($class_result) {
        while ($row = mysqli_fetch_assoc($class_result)) {
            $all_classes[] = $row;
        }
    }

    // Fetch currently assigned classes for this exam
    $assigned_classes = [];
    $assigned_sql = "SELECT class_id FROM competitive_exam_classes WHERE exam_id = ?";
    $stmt = mysqli_prepare($conn, $assigned_sql);
    mysqli_stmt_bind_param($stmt, "i", $exam_id);
    mysqli_stmt_execute($stmt);
    $assigned_result = mysqli_stmt_get_result($stmt);
    if ($assigned_result) {
        while ($row = mysqli_fetch_assoc($assigned_result)) {
            // Ensure class_id is an integer for correct JS comparison
            $assigned_classes[] = intval($row['class_id']);
        }
    }
    mysqli_stmt_close($stmt);

    echo json_encode(['all_classes' => $all_classes, 'assigned_classes' => $assigned_classes]);
    exit(); // Terminate script after sending JSON response
}
// -- END AJAX ACTION --


// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Ensure user is logged in and is an admin
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}
$message = '';

// --- Handle class assignment form submission ---
if (isset($_POST['action']) && $_POST['action'] === 'assign_classes') {
    $exam_id = intval($_POST['exam_id']);
    $assigned_classes = $_POST['class_ids'] ?? [];

    mysqli_begin_transaction($conn);

    try {
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM competitive_exam_classes WHERE exam_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $exam_id);
        mysqli_stmt_execute($stmt_delete);
        mysqli_stmt_close($stmt_delete);

        if (!empty($assigned_classes)) {
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO competitive_exam_classes (exam_id, class_id) VALUES (?, ?)");
            foreach ($assigned_classes as $class_id) {
                $class_id_int = intval($class_id);
                mysqli_stmt_bind_param($stmt_insert, "ii", $exam_id, $class_id_int);
                mysqli_stmt_execute($stmt_insert);
            }
            mysqli_stmt_close($stmt_insert);
        }

        mysqli_commit($conn);
        $_SESSION['success_message'] = "Classes assigned successfully!";

    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Error assigning classes: " . $exception->getMessage();
    }
    
    header("Location: comp-exam-list.php");
    exit();
}
// --- END class assignment handling ---

if (isset($_SESSION['success_message'])) {
    $message = '<div class="message success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = '<div class="message error">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}

// Handle actions (toggle status or delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $exam_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action'];

    if ($action === 'toggle_status') {
        $stmt_select = mysqli_prepare($conn, "SELECT is_active FROM competitive_exams WHERE exam_id = ?");
        mysqli_stmt_bind_param($stmt_select, "i", $exam_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        if ($row = mysqli_fetch_assoc($result_select)) {
            $new_status = !$row['is_active'];
            $stmt_update = mysqli_prepare($conn, "UPDATE competitive_exams SET is_active = ?, edited_by_user_id = ?, updated_at = CURRENT_TIMESTAMP WHERE exam_id = ?");
            $admin_id = getCurrentAdminId();
            mysqli_stmt_bind_param($stmt_update, "iii", $new_status, $admin_id, $exam_id);
            if (mysqli_stmt_execute($stmt_update)) {
                $_SESSION['success_message'] = "Exam status updated successfully!";
            } else {
                $_SESSION['error_message'] = "Error updating exam status: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $_SESSION['error_message'] = "Competitive Exam not found.";
        }
        mysqli_stmt_close($stmt_select);
        header("Location: comp-exam-list.php");
        exit();

    } elseif ($action === 'delete') {
        if (!isSuperAdmin()) {
            $_SESSION['error_message'] = "You do not have permission to delete records.";
            header("Location: comp-exam-list.php");
            exit();
        }
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM competitive_exams WHERE exam_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $exam_id);
        if (mysqli_stmt_execute($stmt_delete)) {
            $_SESSION['success_message'] = "Competitive Exam deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting exam: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_delete);
        header("Location: comp-exam-list.php");
        exit();
    }
}

// Search and data fetching logic
// MODIFIED SQL to fetch class names instead of count
$search_query = '';
$base_sql = "SELECT ce.*, 
            (SELECT GROUP_CONCAT(c.class_name SEPARATOR ', ')
             FROM competitive_exam_classes cec
             JOIN classes c ON cec.class_id = c.class_id
             WHERE cec.exam_id = ce.exam_id
            ) as assigned_class_names
            FROM competitive_exams ce";

$where_clause = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $where_clause = " WHERE ce.exam_name LIKE '%" . $search_query . "%'";
}
$sql = $base_sql . $where_clause . " ORDER BY ce.exam_name";
$result = mysqli_query($conn, $sql);
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Competitive Exams</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Manage competitive exams and assign them to classes.</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Competitive Exams</li>
                    </ol>
                </div>
            </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-heading clearfix">
                                <h5>Competitive Exams List</h5>
                                <div class="pull-right">
                                    <a href="add-comp-exam.php" class="btn btn-primary btn-sm btn-rounded">Add New Exam</a>
                                </div>
                            </div>
                            <div class="widget-body clearfix">
                                <?php echo $message; ?>

                                <form method="GET" action="comp-exam-list.php" style="margin-bottom: 20px;">
                                    <div class="form-group row" style="align-items: center;">
                                        <label class="col-md-2 col-form-label" for="search_exam">Search Exam:</label>
                                        <div class="col-md-4">
                                            <input class="form-control" id="search_exam" type="text" name="search" placeholder="Search by exam name" value="<?php echo htmlspecialchars($search_query); ?>">
                                        </div>
                                        <div class="col-md-6 btn-list">
                                            <button class="btn btn-primary btn-rounded btn-sm" type="submit">Search</button>
                                            <?php if (!empty($search_query)): ?>
                                                <a href="comp-exam-list.php" class="btn btn-outline-default btn-rounded btn-sm">Clear Search</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>

                                <table class="table table-editable table-responsive" data-toggle="datatables">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Exam Name</th>
                                            <th>Description</th>
                                            <th>Assigned Classes</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['exam_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['exam_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['description'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <?php echo htmlspecialchars($row['assigned_class_names'] ?? 'Not Assigned'); ?>
                                                    </td>
                                                    <td class="action-links">
                                                        <button type="button" class="btn btn-primary btn-sm assign-classes-btn" 
                                                                data-toggle="modal" 
                                                                data-target="#assignClassesModal"
                                                                data-exam-id="<?php echo $row['exam_id']; ?>"
                                                                data-exam-name="<?php echo htmlspecialchars($row['exam_name']); ?>"
                                                                title="Assign Classes">
                                                            <i class="feather feather-layers"></i>
                                                        </button>
                                                        <a href="comp-exam-edit.php?id=<?php echo $row['exam_id']; ?>" class="btn btn-info btn-sm"><i class="feather feather-edit"></i></a>
                                                        <a href="comp-exam-list.php?action=toggle_status&id=<?php echo $row['exam_id']; ?>"
                                                           onclick="return confirm('Are you sure you want to change the status of this exam?');"
                                                           class="btn btn-sm <?php echo $row['is_active'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                           <i class="feather <?php echo $row['is_active'] ? 'feather-slash' : 'feather-check-circle'; ?>"></i>
                                                        </a>
                                                        <?php if (isSuperAdmin()): ?>
                                                            <a href="comp-exam-list.php?action=delete&id=<?php echo $row['exam_id']; ?>"
                                                               onclick="return confirm('Are you absolutely sure you want to DELETE this competitive exam? This action cannot be undone and may affect associated data.');"
                                                               class="btn btn-danger btn-sm"><i class="feather feather-trash-2"></i></a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No competitive exams found.</td>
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

<div class="modal fade" id="assignClassesModal" tabindex="-1" role="dialog" aria-labelledby="assignClassesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="assignClassesModalLabel">Assign Classes for Exam</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="assignClassesForm" action="comp-exam-list.php" method="POST">
          <div class="modal-body">
              <input type="hidden" name="action" value="assign_classes">
              <input type="hidden" id="modal_exam_id" name="exam_id" value="">
              
              <p>Select the classes that should have access to this competitive exam.</p>
              
              <div id="classListContainer" style="max-height: 400px; overflow-y: auto;">
                  <p class="text-center">Loading classes...</p>
              </div>

          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
      </form>
    </div>
  </div>
</div>
<style>
#assignClassesModal .form-check {
    padding-left: 2rem;
    position: relative;
    margin-bottom: 0.5rem;
}

#assignClassesModal .form-check-input {
    -webkit-appearance: checkbox !important;
    -moz-appearance: checkbox !important;
    appearance: checkbox !important;
    display: inline-block !important;
    opacity: 1 !important;
    visibility: visible !important;
    cursor: pointer;
    position: absolute;
    left: 0.5rem;
    top: 0.2rem;
    height: 1rem;
    width: 1rem;
    margin: 0;
}

#assignClassesModal .form-check-label,
#assignClassesModal h6 {
    padding-left: 0.5rem;
    display: inline-block;
    color: #333 !important; /* Force a dark, visible color */
}
</style>
<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    $('.assign-classes-btn').on('click', function() {
        var examId = $(this).data('exam-id');
        var examName = $(this).data('exam-name');
        
        $('#assignClassesModalLabel').text('Assign Classes for: ' + examName);
        $('#modal_exam_id').val(examId);
        
        var container = $('#classListContainer');
        container.html('<p class="text-center">Loading classes...</p>');

        $.ajax({
            url: 'comp-exam-list.php',
            type: 'GET',
            data: {
                action: 'get_exam_classes',
                exam_id: examId
            },
            dataType: 'json',
            cache: false, // Prevents browser from showing stale data
            success: function(response) {
                container.empty();
                
                if (response.all_classes && response.all_classes.length > 0) {
                    var currentBoard = '';
                    $.each(response.all_classes, function(index, classItem) {
                        if (classItem.board_name !== currentBoard) {
                            if (currentBoard !== '') {
                                container.append('<hr>');
                            }
                            currentBoard = classItem.board_name;
                            container.append('<h6>' + currentBoard + '</h6>');
                        }
                        
                        // FIX: Compare numbers to numbers, not strings
                        var isChecked = response.assigned_classes.includes(classItem.class_id);
                        
                        var checkbox = `
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="class_ids[]" value="${classItem.class_id}" id="class_${classItem.class_id}" ${isChecked ? 'checked' : ''}>
                                <label class="form-check-label" for="class_${classItem.class_id}">
                                    ${classItem.class_name}
                                </label>
                            </div>
                        `;
                        container.append(checkbox);
                    });
                } else {
                    container.html('<p class="text-center text-danger">No active classes found to assign.</p>');
                }
            },
            error: function() {
                container.html('<p class="text-center text-danger">An error occurred while fetching the class list.</p>');
            }
        });
    });
});
</script>