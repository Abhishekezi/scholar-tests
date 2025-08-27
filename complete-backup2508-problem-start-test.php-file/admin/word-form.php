<?php
// admin/word-form.php
include 'includes/db.php'; 
include 'includes/auth.php'; 

// Only allow users who can create content
if (!isSuperAdmin() && !isSubAdmin() && !isInstitute() && !isTeacher()) {
    header("Location: index.php");
    exit();
}
$current_user_id = $_SESSION['user_id'];

$word_id = $_GET['id'] ?? null;
$is_editing = !is_null($word_id);
$message = '';

$word_data = ['word' => '', 'meaning' => '', 'details_or_sentence' => '', 'is_active' => 1];
$linked_classes = [];

// If editing, fetch existing data
if ($is_editing) {
    $stmt = $conn->prepare("SELECT * FROM daily_words WHERE word_id = ?");
    $stmt->bind_param("i", $word_id);
    $stmt->execute();
    $word_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt_classes = $conn->prepare("SELECT class_id FROM daily_word_classes WHERE word_id = ?");
    $stmt_classes->bind_param("i", $word_id);
    $stmt_classes->execute();
    $result_classes = $stmt_classes->get_result();
    while($row = $result_classes->fetch_assoc()) {
        $linked_classes[] = $row['class_id'];
    }
    $stmt_classes->close();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $word = $_POST['word'];
    $meaning = $_POST['meaning'];
    $details = $_POST['details_or_sentence'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $target_classes = $_POST['classes'] ?? [];

    $conn->begin_transaction();
    try {
        if ($is_editing) { // Update existing word
            $stmt = $conn->prepare("UPDATE daily_words SET word = ?, meaning = ?, details_or_sentence = ?, is_active = ? WHERE word_id = ?");
            $stmt->bind_param("sssii", $word, $meaning, $details, $is_active, $word_id);
            $stmt->execute();
            $stmt->close();
            
            // Delete old class links and re-insert new ones
            $stmt_delete = $conn->prepare("DELETE FROM daily_word_classes WHERE word_id = ?");
            $stmt_delete->bind_param("i", $word_id);
            $stmt_delete->execute();
            $stmt_delete->close();

        } else { // Insert new word
            $stmt = $conn->prepare("INSERT INTO daily_words (word, meaning, details_or_sentence, owner_id, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssis", $word, $meaning, $details, $current_user_id, $is_active);
            $stmt->execute();
            $word_id = $conn->insert_id; // Get new word ID
            $stmt->close();
        }

        // Link word to selected classes
        if (!empty($target_classes)) {
            $stmt_link = $conn->prepare("INSERT INTO daily_word_classes (word_id, class_id) VALUES (?, ?)");
            foreach($target_classes as $class_id) {
                $stmt_link->bind_param("ii", $word_id, $class_id);
                $stmt_link->execute();
            }
            $stmt_link->close();
        }
        
        $conn->commit();
        $_SESSION['success_message'] = "Word saved successfully!";
        header("Location: manage-words.php");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error saving word: ' . $e->getMessage() . '</div>';
    }
}

// Fetch all available classes to populate the form
$all_classes_result = $conn->query("SELECT c.class_id, c.class_name, b.board_name FROM classes c JOIN academic_boards b ON c.board_id = b.board_id ORDER BY b.board_name, c.class_name");

include 'header.php'; 
include 'sidebar-admin.php'; 
?>
<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5"><?php echo $is_editing ? 'Edit Word' : 'Add New Word'; ?></h6></div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <?php echo $message; ?>
                        <form action="word-form.php<?php if ($is_editing) echo '?id=' . $word_id; ?>" method="POST">
                            <div class="form-group">
                                <label for="word">Word</label>
                                <input type="text" class="form-control" id="word" name="word" value="<?php echo htmlspecialchars($word_data['word']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="meaning">Meaning</label>
                                <textarea class="form-control" id="meaning" name="meaning" rows="3" required><?php echo htmlspecialchars($word_data['meaning']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="details_or_sentence">Example Sentence</label>
                                <textarea class="form-control" id="details_or_sentence" name="details_or_sentence" rows="3"><?php echo htmlspecialchars($word_data['details_or_sentence']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Target Classes</label>
                                <select class="form-control" name="classes[]" multiple size="8">
                                    <?php while ($class = $all_classes_result->fetch_assoc()): ?>
                                        <option value="<?php echo $class['class_id']; ?>" <?php echo in_array($class['class_id'], $linked_classes) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($class['board_name'] . ' - ' . $class['class_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <small class="text-muted">Hold CTRL (or Command on Mac) to select multiple classes. Words created by Super Admins are shown to all students regardless of selection.</small>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?php echo $word_data['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">Save Word</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>