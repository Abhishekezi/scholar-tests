<?php
// admin/manage-words.php
include 'includes/db.php'; 
include 'includes/auth.php'; 
include 'header.php'; 
include 'sidebar-admin.php'; 

// Only allow users who can create content
if (!isSuperAdmin() && !isSubAdmin() && !isInstitute() && !isTeacher()) {
    header("Location: index.php");
    exit();
}
$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role'];

$message = '';
// Handle Delete Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $word_id_to_delete = $_POST['word_id'];
    $stmt_delete = $conn->prepare("DELETE FROM daily_words WHERE word_id = ?");
    $stmt_delete->bind_param("i", $word_id_to_delete);
    if ($stmt_delete->execute()) {
        $message = '<div class="alert alert-success">Word deleted successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting word.</div>';
    }
    $stmt_delete->close();
}

// Fetch words for display
// Super/Sub admins see all words. Institutes/Teachers only see their own.
$sql = "SELECT dw.*, u.name as owner_name 
        FROM daily_words dw 
        JOIN users u ON dw.owner_id = u.user_id";
if ($current_user_role === 'institute' || $current_user_role === 'teacher') {
    $sql .= " WHERE dw.owner_id = ?";
}
$sql .= " ORDER BY dw.created_at DESC";

$stmt_fetch = $conn->prepare($sql);
if ($current_user_role === 'institute' || $current_user_role === 'teacher') {
    $stmt_fetch->bind_param("i", $current_user_id);
}
$stmt_fetch->execute();
$words_result = $stmt_fetch->get_result();
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Manage Daily Vocab</h6></div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <div class="mb-3">
                            <a href="word-form.php" class="btn btn-primary">Add New Word</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Word</th>
                                        <th>Meaning</th>
                                        <th>Owner</th>
                                        <th>Date Added</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($word = $words_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($word['word']); ?></td>
                                        <td><?php echo htmlspecialchars($word['meaning']); ?></td>
                                        <td><?php echo htmlspecialchars($word['owner_name']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($word['created_at'])); ?></td>
                                        <td><?php echo $word['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>'; ?></td>
                                        <td>
                                            <a href="word-form.php?id=<?php echo $word['word_id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                            <form action="manage-words.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this word?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="word_id" value="<?php echo $word['word_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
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