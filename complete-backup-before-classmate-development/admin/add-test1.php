<?php
// admin/tests/add.php (Context-Aware Version)
include 'includes/db.php';
include 'includes/auth.php';
include 'header.php';
include 'sidebar.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
}

$message = '';
$context = 'manual'; // Default context
$context_data = [];

// --- CONTEXT DETECTION ---
$subject_id_context = $_GET['subject_id'] ?? null;
$chapter_id_context = $_GET['chapter_id'] ?? null;

if ($chapter_id_context) {
    $context = 'chapter';
    $stmt = mysqli_prepare($conn, "SELECT c.chapter_id, c.chapter_name, s.subject_id, s.subject_name, cl.class_id, cl.class_name, b.board_id, b.board_name FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id JOIN classes cl ON s.class_id = cl.class_id JOIN academic_boards b ON cl.board_id = b.board_id WHERE c.chapter_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $chapter_id_context);
    mysqli_stmt_execute($stmt);
    $context_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
} elseif ($subject_id_context) {
    $context = 'subject';
    $stmt = mysqli_prepare($conn, "SELECT s.subject_id, s.subject_name, cl.class_id, cl.class_name, b.board_id, b.board_name FROM subjects s JOIN classes cl ON s.class_id = cl.class_id JOIN academic_boards b ON cl.board_id = b.board_id WHERE s.subject_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $subject_id_context);
    mysqli_stmt_execute($stmt);
    $context_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Fetch all necessary data for dropdowns (for manual mode)
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form submission logic remains largely the same, but gets IDs from hidden fields in context mode
    $test_name = trim($_POST['test_name'] ?? '');
    $duration_minutes = $_POST['duration_minutes'] ?? null;
    $num_questions_to_display = $_POST['num_questions_to_display'] ?? null;
    $test_type = $_POST['test_type'] ?? '';
    $selected_questions = $_POST['selected_questions'] ?? [];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = $_SESSION['user_id'];

    $board_id = $_POST['board_id'] ?? null;
    $class_id = $_POST['class_id'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;
    $chapter_id = $_POST['chapter_id'] ?? null;

    if (empty($test_name) || !is_numeric($duration_minutes) || !is_numeric($num_questions_to_display) || empty($test_type) || empty($selected_questions)) {
        $message = '<div class="alert alert-danger">All fields are required, and at least one question must be selected.</div>';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $stmt_insert_test = mysqli_prepare($conn, "INSERT INTO tests (test_name, test_type, duration_minutes, num_questions_to_display, board_id, class_id, subject_id, chapter_id, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert_test, "ssiiiiiiii", $test_name, $test_type, $duration_minutes, $num_questions_to_display, $board_id, $class_id, $subject_id, $chapter_id, $is_active, $admin_id);
            mysqli_stmt_execute($stmt_insert_test);
            $test_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_insert_test);

            $stmt_insert_test_q = mysqli_prepare($conn, "INSERT INTO test_questions (test_id, question_id) VALUES (?, ?)");
            foreach ($selected_questions as $q_id) {
                mysqli_stmt_bind_param($stmt_insert_test_q, "ii", $test_id, $q_id);
                mysqli_stmt_execute($stmt_insert_test_q);
            }
            mysqli_stmt_close($stmt_insert_test_q);

            mysqli_commit($conn);
            $_SESSION['success_message'] = "Test '" . htmlspecialchars($test_name) . "' added successfully!";
            header("Location: test-list.php");
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = '<div class="alert alert-danger">An error occurred: ' . $e->getMessage() . '</div>';
        }
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Tests</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="test-list.php">Tests</a></li>
                <li class="breadcrumb-item active">Add Test</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add New Test</h5>
                        <?php if ($context === 'chapter'): ?>
                            <p class="text-muted">Creating a new test for Chapter: <strong><?php echo htmlspecialchars($context_data['chapter_name']); ?></strong></p>
                        <?php elseif ($context === 'subject'): ?>
                             <p class="text-muted">Creating a new test for Subject: <strong><?php echo htmlspecialchars($context_data['subject_name']); ?></strong></p>
                        <?php endif; ?>
                        <?php echo $message; ?>

                        <form action="add-test.php<?php echo $chapter_id_context ? '?chapter_id='.$chapter_id_context : ($subject_id_context ? '?subject_id='.$subject_id_context : ''); ?>" method="POST">
                            
                            <!-- Hidden fields to carry context data -->
                            <input type="hidden" name="test_type" value="<?php echo ($context === 'chapter') ? 'academic_chapter' : (($context === 'subject') ? 'academic_subject' : ''); ?>">
                            <?php if ($context !== 'manual'): ?>
                                <input type="hidden" name="board_id" value="<?php echo $context_data['board_id']; ?>">
                                <input type="hidden" name="class_id" value="<?php echo $context_data['class_id']; ?>">
                                <input type="hidden" name="subject_id" value="<?php echo $context_data['subject_id']; ?>">
                                <?php if ($context === 'chapter'): ?>
                                    <input type="hidden" name="chapter_id" value="<?php echo $context_data['chapter_id']; ?>">
                                <?php endif; ?>
                            <?php endif; ?>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="test_name">Test Name</label>
                                <div class="col-md-9"><input class="form-control" id="test_name" name="test_name" type="text" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="duration_minutes">Duration (Minutes)</label>
                                <div class="col-md-9"><input class="form-control" id="duration_minutes" name="duration_minutes" type="number" min="1" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="num_questions_to_display">Questions to Display</label>
                                <div class="col-md-9"><input class="form-control" id="num_questions_to_display" name="num_questions_to_display" type="number" min="1" required></div>
                            </div>
                            
                            <!-- Scope selection is only shown in manual mode -->
                            <div id="manual_scope_section" style="<?php echo ($context !== 'manual') ? 'display: none;' : ''; ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Test Type</label>
                                    <div class="col-md-9">
                                        <select class="form-control" id="test_type_manual" name="test_type" <?php echo ($context !== 'manual') ? 'disabled' : 'required'; ?>>
                                            <option value="">Select Test Type</option>
                                            <option value="academic_chapter">Academic - Chapter Wise</option>
                                            <option value="academic_subject">Academic - Subject Wise</option>
                                        </select>
                                    </div>
                                </div>
                                <div id="academic_scope_section" style="display: none;">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_id">Board</label>
                                        <div class="col-md-9"><select class="form-control" id="board_id" name="board_id"><option value="">Select Board</option><?php foreach ($all_boards as $board) echo "<option value='{$board['board_id']}'>{$board['board_name']}</option>"; ?></select></div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="class_id">Class</label>
                                        <div class="col-md-9"><select class="form-control" id="class_id" name="class_id"><option value="">Select Class</option></select></div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="subject_id">Subject</label>
                                        <div class="col-md-9"><select class="form-control" id="subject_id" name="subject_id"><option value="">Select Subject</option></select></div>
                                    </div>
                                    <div class="form-group row" id="chapter_row" style="display: none;">
                                        <label class="col-md-3 col-form-label" for="chapter_id">Chapter</label>
                                        <div class="col-md-9"><select class="form-control" id="chapter_id" name="chapter_id"><option value="">Select Chapter</option></select></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Select Questions</label>
                                <div class="col-md-9">
                                    <button type="button" id="load_questions_btn" class="btn btn-info" data-toggle="modal" data-target="#questionsModal" <?php echo ($context === 'manual') ? 'disabled' : ''; ?>>Load & Select Questions</button>
                                    <p class="text-muted mt-2">Selected Questions: <span id="selected_count">0</span></p>
                                </div>
                            </div>
                            <div id="hidden_selected_questions"></div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Status</label>
                                <div class="col-md-9"><input type="checkbox" name="is_active" value="1" checked> Active</div>
                            </div>
                            <div class="form-actions">
                                <div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Submit</button><a href="test-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Questions Modal -->
<div class="modal fade" id="questionsModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Select Questions</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body" id="questions_modal_body" style="max-height: 60vh; overflow-y: auto;"></div>
      <div class="modal-footer"><button type="button" class="btn btn-primary" id="save_questions_btn">Save Selections</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<style>
#questions_modal_body .form-check { padding-left: 0; }
#questions_modal_body .form-check-input { position: static !important; margin-left: 0 !important; margin-right: 10px !important; float: left; }
#questions_modal_body .form-check-label { display: block; overflow: hidden; padding-left: 5px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const allData = {
        classes: <?php echo json_encode($all_classes); ?>,
        subjects: <?php echo json_encode($all_subjects); ?>,
        chapters: <?php echo json_encode($all_chapters); ?>
    };
    const context = '<?php echo $context; ?>';
    const contextData = <?php echo json_encode($context_data); ?>;
    let selectedQuestions = new Set();

    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_id');
    const chapterSelect = document.getElementById('chapter_id');
    const testTypeManualSelect = document.getElementById('test_type_manual');
    const academicScope = document.getElementById('academic_scope_section');
    const chapterRow = document.getElementById('chapter_row');
    const loadBtn = document.getElementById('load_questions_btn');

    function resetAndRepopulate(selectElement, items, placeholder) {
        selectElement.innerHTML = `<option value="">${placeholder}</option>`;
        items.forEach(item => {
            const value = item[Object.keys(item)[0]];
            const text = item[Object.keys(item)[1]];
            selectElement.add(new Option(text, value));
        });
    }

    boardSelect.addEventListener('change', function() {
        const boardId = this.value;
        const filteredClasses = allData.classes.filter(c => c.board_id == boardId);
        resetAndRepopulate(classSelect, filteredClasses, 'Select Class');
        classSelect.dispatchEvent(new Event('change'));
    });

    classSelect.addEventListener('change', function() {
        const classId = this.value;
        const filteredSubjects = allData.subjects.filter(s => s.class_id == classId);
        resetAndRepopulate(subjectSelect, filteredSubjects, 'Select Subject');
        subjectSelect.dispatchEvent(new Event('change'));
    });

    subjectSelect.addEventListener('change', function() {
        const subjectId = this.value;
        const filteredChapters = allData.chapters.filter(c => c.subject_id == subjectId);
        resetAndRepopulate(chapterSelect, filteredChapters, 'Select Chapter');
        chapterSelect.dispatchEvent(new Event('change'));
    });
    
    function checkLoadButtonState() {
        const type = (context === 'manual') ? testTypeManualSelect.value : document.querySelector('input[name="test_type"]').value;
        let isEnabled = false;
        if (type === 'academic_chapter' && (chapterSelect.value || contextData.chapter_id)) {
            isEnabled = true;
        } else if (type === 'academic_subject' && (subjectSelect.value || contextData.subject_id)) {
            isEnabled = true;
        }
        loadBtn.disabled = !isEnabled;
    }

    if (context === 'manual') {
        testTypeManualSelect.addEventListener('change', function() {
            academicScope.style.display = this.value ? 'block' : 'none';
            chapterRow.style.display = this.value === 'academic_chapter' ? 'flex' : 'none';
            document.querySelector('input[name="test_type"]').value = this.value; // Update hidden field
            checkLoadButtonState();
        });
        [boardSelect, classSelect, subjectSelect, chapterSelect].forEach(sel => sel.addEventListener('change', checkLoadButtonState));
    } else {
        // Pre-fill and disable dropdowns for context modes
        boardSelect.innerHTML = `<option value="${contextData.board_id}">${contextData.board_name}</option>`;
        classSelect.innerHTML = `<option value="${contextData.class_id}">${contextData.class_name}</option>`;
        subjectSelect.innerHTML = `<option value="${contextData.subject_id}">${contextData.subject_name}</option>`;
        if (context === 'chapter') {
            chapterSelect.innerHTML = `<option value="${contextData.chapter_id}">${contextData.chapter_name}</option>`;
        }
        [boardSelect, classSelect, subjectSelect, chapterSelect].forEach(sel => sel.disabled = true);
        academicScope.style.display = 'block';
        chapterRow.style.display = context === 'chapter' ? 'flex' : 'none';
    }

    loadBtn.addEventListener('click', function() {
        const type = document.querySelector('input[name="test_type"]').value;
        let id, paramName, scopeName;
        
        if (type === 'academic_chapter') {
            id = (context === 'chapter') ? contextData.chapter_id : chapterSelect.value;
            scopeName = (context === 'chapter') ? contextData.chapter_name : chapterSelect.options[chapterSelect.selectedIndex].text;
            paramName = 'chapter_id';
        } else {
            id = (context === 'subject') ? contextData.subject_id : subjectSelect.value;
            scopeName = (context === 'subject') ? contextData.subject_name : subjectSelect.options[subjectSelect.selectedIndex].text;
            paramName = 'subject_id';
        }

        const modalBody = document.getElementById('questions_modal_body');
        const fetchUrl = `get_questions_by_scope.php?type=${type}&${paramName}=${id}`;
        
        modalBody.innerHTML = `<p class="text-info small">Fetching from: <code>${fetchUrl}</code></p><hr><p>Loading...</p>`;

        fetch(fetchUrl)
            .then(response => response.json())
            .then(data => {
                let content = `<p class="text-info">Showing questions for: <strong>${scopeName}</strong></p><hr>`;
                if (data.status === 'success' && data.data && data.data.length > 0) {
                    data.data.forEach(group => {
                        if (data.data.length > 1) {
                            content += `<h6 class="mt-3 font-weight-bold">${group.chapter_name}</h6>`;
                        }
                        if (group.questions && group.questions.length > 0) {
                            group.questions.forEach(q => {
                                const isChecked = selectedQuestions.has(q.question_id.toString());
                                content += `
                                    <div class="form-check">
                                        <input class="form-check-input question-checkbox" type="checkbox" value="${q.question_id}" id="q_${q.question_id}" ${isChecked ? 'checked' : ''}>
                                        <label class="form-check-label" for="q_${q.question_id}">${q.question_text}</label>
                                    </div>`;
                            });
                        } else {
                             content += '<p>No questions found in this chapter group.</p>';
                        }
                    });
                } else {
                    content += `<p>No questions found for the selected scope. (Server response: ${data.message || 'Empty data'})</p>`;
                }
                modalBody.innerHTML = content;
            });
    });

    document.getElementById('questionsModal').addEventListener('change', function(e) {
        if (e.target.classList.contains('question-checkbox')) {
            if (e.target.checked) {
                selectedQuestions.add(e.target.value);
            } else {
                selectedQuestions.delete(e.target.value);
            }
        }
    });

    document.getElementById('save_questions_btn').addEventListener('click', function() {
        const hiddenContainer = document.getElementById('hidden_selected_questions');
        hiddenContainer.innerHTML = '';
        selectedQuestions.forEach(id => {
            hiddenContainer.innerHTML += `<input type="hidden" name="selected_questions[]" value="${id}">`;
        });
        document.getElementById('selected_count').textContent = selectedQuestions.size;
        $('#questionsModal').modal('hide');
    });
});
</script>
