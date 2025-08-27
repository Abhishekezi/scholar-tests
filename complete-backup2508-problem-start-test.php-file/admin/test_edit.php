<?php
// admin/test_edit.php - FULLY UPDATED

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
$test_id = $_GET['id'] ?? null;

if (!$test_id) {
    $_SESSION['error_message'] = "No Test ID specified for editing.";
    header("Location: test-list.php");
    exit();
}

// Fetch existing test data
$stmt_fetch_test = mysqli_prepare($conn, "SELECT * FROM tests WHERE test_id = ?");
mysqli_stmt_bind_param($stmt_fetch_test, "i", $test_id);
mysqli_stmt_execute($stmt_fetch_test);
$test_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fetch_test));
mysqli_stmt_close($stmt_fetch_test);

if (!$test_data) {
    $_SESSION['error_message'] = "Test not found for editing.";
    header("Location: test-list.php");
    exit();
}

// Fetch currently selected questions for this test
$result_selected_q = mysqli_query($conn, "SELECT question_id FROM test_questions WHERE test_id = " . (int)$test_id);
$selected_questions_ids = array_column(mysqli_fetch_all($result_selected_q, MYSQLI_ASSOC), 'question_id');

// --- Fetch all necessary data for dropdowns (UPDATED) ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id, exam_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Form submission logic (UPDATED) ---
    $test_name = trim($_POST['test_name'] ?? '');
    $duration_minutes = $_POST['duration_minutes'] ?? null;
    $num_questions_to_display = $_POST['num_questions_to_display'] ?? null;
    $test_type = $_POST['test_type'] ?? '';
    $selected_questions = $_POST['selected_questions'] ?? [];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $current_user_id = $_SESSION['user_id'];

    $board_id = !empty($_POST['board_id']) ? (int)$_POST['board_id'] : null;
    $class_id = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $exam_id = !empty($_POST['exam_id']) ? (int)$_POST['exam_id'] : null;
    $subject_id = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
    $chapter_id = !empty($_POST['chapter_id']) ? (int)$_POST['chapter_id'] : null;

    if (empty($test_name) || !is_numeric($duration_minutes) || !is_numeric($num_questions_to_display) || empty($test_type) || empty($selected_questions)) {
        $message = '<div class="alert alert-danger">All fields are required, and at least one question must be selected.</div>';
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Update the main test record
            $stmt_update_test = mysqli_prepare($conn, "UPDATE tests SET test_name=?, test_type=?, duration_minutes=?, num_questions_to_display=?, board_id=?, class_id=?, subject_id=?, chapter_id=?, exam_id=?, is_active=?, edited_by_user_id=? WHERE test_id=?");
            mysqli_stmt_bind_param($stmt_update_test, "ssiiiiiiiiii", $test_name, $test_type, $duration_minutes, $num_questions_to_display, $board_id, $class_id, $subject_id, $chapter_id, $exam_id, $is_active, $current_user_id, $test_id);
            mysqli_stmt_execute($stmt_update_test);
            mysqli_stmt_close($stmt_update_test);

            // Sync questions: Delete all existing and re-insert the new selection
            mysqli_query($conn, "DELETE FROM test_questions WHERE test_id = " . (int)$test_id);
            
            $stmt_insert_test_q = mysqli_prepare($conn, "INSERT INTO test_questions (test_id, question_id) VALUES (?, ?)");
            foreach ($selected_questions as $q_id) {
                mysqli_stmt_bind_param($stmt_insert_test_q, "ii", $test_id, $q_id);
                mysqli_stmt_execute($stmt_insert_test_q);
            }
            mysqli_stmt_close($stmt_insert_test_q);

            mysqli_commit($conn);
            $_SESSION['success_message'] = "Test '" . htmlspecialchars($test_name) . "' updated successfully!";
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
                <li class="breadcrumb-item active">Edit Test</li>
            </ol>
        </div>
    </div>
    
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Test: "<?php echo htmlspecialchars($test_data['test_name']); ?>"</h5>
                        <?php echo $message; ?>
                        
                        <form action="test_edit.php?id=<?php echo $test_id; ?>" method="POST">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="test_name">Test Name</label>
                                <div class="col-md-9"><input class="form-control" id="test_name" name="test_name" type="text" value="<?php echo htmlspecialchars($test_data['test_name']); ?>" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="duration_minutes">Duration (Minutes)</label>
                                <div class="col-md-9"><input class="form-control" id="duration_minutes" name="duration_minutes" type="number" min="1" value="<?php echo htmlspecialchars($test_data['duration_minutes']); ?>" required></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="num_questions_to_display">Questions to Display</label>
                                <div class="col-md-9"><input class="form-control" id="num_questions_to_display" name="num_questions_to_display" type="number" min="1" value="<?php echo htmlspecialchars($test_data['num_questions_to_display']); ?>" required></div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Test Type</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="test_type" name="test_type" required>
                                        <option value="">Select Test Type</option>
                                        <option value="academic_chapter" <?php echo ($test_data['test_type'] === 'academic_chapter') ? 'selected' : ''; ?>>Academic - Chapter Wise</option>
                                        <option value="academic_subject" <?php echo ($test_data['test_type'] === 'academic_subject') ? 'selected' : ''; ?>>Academic - Subject Wise</option>
                                        <option value="competitive_chapter" <?php echo ($test_data['test_type'] === 'competitive_chapter') ? 'selected' : ''; ?>>Competitive - Chapter Wise</option>
                                        <option value="competitive_exam" <?php echo ($test_data['test_type'] === 'competitive_exam') ? 'selected' : ''; ?>>Competitive - Exam/Subject Wise</option>
                                    </select>
                                </div>
                            </div>

                            <div id="academic_scope_section" style="display: none;">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Board</label>
                                    <div class="col-md-9"><select class="form-control" id="board_id" name="board_id"><option value="">Select Board</option><?php foreach ($all_boards as $board) echo "<option value='{$board['board_id']}' " . ($board['board_id'] == $test_data['board_id'] ? 'selected' : '') . ">{$board['board_name']}</option>"; ?></select></div>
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

                            <div id="competitive_scope_section" style="display: none;">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="exam_id">Exam</label>
                                    <div class="col-md-9"><select class="form-control" id="exam_id" name="exam_id"><option value="">Select Exam</option><?php foreach ($all_exams as $exam) echo "<option value='{$exam['exam_id']}' " . ($exam['exam_id'] == $test_data['exam_id'] ? 'selected' : '') . ">{$exam['exam_name']}</option>"; ?></select></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="comp_subject_id">Subject</label>
                                    <div class="col-md-9"><select class="form-control" id="comp_subject_id" name="subject_id"><option value="">Select Subject</option></select></div>
                                </div>
                                <div class="form-group row" id="comp_chapter_row" style="display: none;">
                                    <label class="col-md-3 col-form-label" for="comp_chapter_id">Chapter</label>
                                    <div class="col-md-9"><select class="form-control" id="comp_chapter_id" name="chapter_id"><option value="">Select Chapter</option></select></div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Select Questions</label>
                                <div class="col-md-9">
                                    <button type="button" id="load_questions_btn" class="btn btn-info" data-toggle="modal" data-target="#questionsModal" disabled>Load & Select Questions</button>
                                    <p class="text-muted mt-2">Selected Questions: <span id="selected_count"><?php echo count($selected_questions_ids); ?></span></p>
                                </div>
                            </div>
                            <div id="hidden_selected_questions">
                                <?php foreach($selected_questions_ids as $qid) echo "<input type='hidden' name='selected_questions[]' value='{$qid}'>"; ?>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Status</label>
                                <div class="col-md-9"><input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($test_data['is_active'] == 1) ? 'checked' : ''; ?>> Active</div>
                            </div>
                            <div class="form-actions">
                                <div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Update Test</button><a href="test-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="questionsModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Select Questions</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body" id="questions_modal_body" style="max-height: 60vh; overflow-y: auto;"></div><div class="modal-footer"><button type="button" class="btn btn-primary" id="save_questions_btn">Save Selections</button><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div></div></div>
</div>

<?php include 'footer.php'; ?>

<style>
/* Modal checkbox style */
#questions_modal_body .form-check { padding-left: 0; }
#questions_modal_body .form-check-input { position: static !important; margin-left: 0 !important; margin-right: 10px !important; float: left; }
#questions_modal_body .form-check-label { display: block; overflow: hidden; padding-left: 5px; }
</style>

// ... keep all the PHP and HTML code above this line the same ...
?>

<?php include 'footer.php'; ?>

<style>
/* Modal checkbox style */
#questions_modal_body .form-check { padding-left: 0; }
#questions_modal_body .form-check-input { position: static !important; margin-left: 0 !important; margin-right: 10px !important; float: left; }
#questions_modal_body .form-check-label { display: block; overflow: hidden; padding-left: 5px; }
</style>

<script>
// --- START: REPLACE YOUR ENTIRE SCRIPT SECTION WITH THIS ---
document.addEventListener('DOMContentLoaded', function() {
    const allData = {
        classes: <?php echo json_encode($all_classes); ?>,
        subjects: <?php echo json_encode($all_subjects); ?>,
        chapters: <?php echo json_encode($all_chapters); ?>,
        exams: <?php echo json_encode($all_exams); ?>
    };
    
    // CORRECTED: Added board_id to the initial selections object
    const initialSelections = {
        board_id: '<?php echo $test_data['board_id']; ?>',
        class_id: '<?php echo $test_data['class_id']; ?>',
        exam_id: '<?php echo $test_data['exam_id']; ?>',
        subject_id: '<?php echo $test_data['subject_id']; ?>',
        chapter_id: '<?php echo $test_data['chapter_id']; ?>'
    };
    let selectedQuestions = new Set(<?php echo json_encode($selected_questions_ids); ?>.map(String));

    // Selectors
    const testTypeSelect = document.getElementById('test_type');
    const loadBtn = document.getElementById('load_questions_btn');
    const academicScope = document.getElementById('academic_scope_section');
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_id');
    const chapterSelect = document.getElementById('chapter_id');
    const chapterRow = document.getElementById('chapter_row');
    const competitiveScope = document.getElementById('competitive_scope_section');
    const examSelect = document.getElementById('exam_id');
    const compSubjectSelect = document.getElementById('comp_subject_id');
    const compChapterSelect = document.getElementById('comp_chapter_id');
    const compChapterRow = document.getElementById('comp_chapter_row');

    function resetAndRepopulate(selectElement, items, placeholder, selectedValue = null) {
        let wasSelected = false;
        selectElement.innerHTML = `<option value="">${placeholder}</option>`;
        items.forEach(item => {
            const value = item[Object.keys(item)[0]];
            const text = item[Object.keys(item)[1]];
            const option = new Option(text, value);
            if (value && value == selectedValue) {
                option.selected = true;
                wasSelected = true;
            }
            selectElement.add(option);
        });
        return wasSelected;
    }

    // --- CORRECTED: More robust cascade logic ---
    boardSelect.addEventListener('change', function() {
        const boardId = this.value;
        const filteredClasses = allData.classes.filter(c => c.board_id == boardId);
        if (resetAndRepopulate(classSelect, filteredClasses, 'Select Class', initialSelections.class_id)) {
            classSelect.dispatchEvent(new Event('change'));
        }
    });

    classSelect.addEventListener('change', function() {
        const classId = this.value;
        const filteredSubjects = allData.subjects.filter(s => s.class_id == classId);
        if (resetAndRepopulate(subjectSelect, filteredSubjects, 'Select Subject', initialSelections.subject_id)) {
            subjectSelect.dispatchEvent(new Event('change'));
        }
    });

    subjectSelect.addEventListener('change', function() {
        const subjectId = this.value;
        const filteredChapters = allData.chapters.filter(c => c.subject_id == subjectId);
        resetAndRepopulate(chapterSelect, filteredChapters, 'Select Chapter', initialSelections.chapter_id);
    });

    examSelect.addEventListener('change', function() {
        const examId = this.value;
        const filteredSubjects = allData.subjects.filter(s => s.exam_id == examId);
        if (resetAndRepopulate(compSubjectSelect, filteredSubjects, 'Select Subject', initialSelections.subject_id)) {
            compSubjectSelect.dispatchEvent(new Event('change'));
        }
    });

    compSubjectSelect.addEventListener('change', function() {
        const subjectId = this.value;
        const filteredChapters = allData.chapters.filter(c => c.subject_id == subjectId);
        resetAndRepopulate(compChapterSelect, filteredChapters, 'Select Chapter', initialSelections.chapter_id);
    });
    
    // --- Main Control Logic ---
    function checkLoadButtonState() {
        const type = testTypeSelect.value;
        let isEnabled = false;
        if ((type === 'academic_chapter' && chapterSelect.value) ||
            (type === 'academic_subject' && subjectSelect.value) ||
            (type === 'competitive_chapter' && compChapterSelect.value) ||
            (type === 'competitive_exam' && compSubjectSelect.value)) {
            isEnabled = true;
        }
        loadBtn.disabled = !isEnabled;
    }

    testTypeSelect.addEventListener('change', function() {
        const type = this.value;
        const isAcademic = type.startsWith('academic');
        const isCompetitive = type.startsWith('competitive');

        academicScope.style.display = isAcademic ? 'block' : 'none';
        Array.from(academicScope.querySelectorAll('select')).forEach(sel => sel.disabled = !isAcademic);
        competitiveScope.style.display = isCompetitive ? 'block' : 'none';
        Array.from(competitiveScope.querySelectorAll('select')).forEach(sel => sel.disabled = !isCompetitive);
        chapterRow.style.display = type === 'academic_chapter' ? 'flex' : 'none';
        compChapterRow.style.display = type === 'competitive_chapter' ? 'flex' : 'none';
        checkLoadButtonState();
    });
    
    [chapterSelect, subjectSelect, compChapterSelect, compChapterSelect].forEach(sel => sel.addEventListener('change', checkLoadButtonState));
    
    // --- CORRECTED: Initial setup on page load ---
    testTypeSelect.dispatchEvent(new Event('change'));
    if (initialSelections.board_id) { boardSelect.dispatchEvent(new Event('change')); }
    if (initialSelections.exam_id) { examSelect.dispatchEvent(new Event('change')); }
    
    // The loadBtn click handler and modal logic
    loadBtn.addEventListener('click', function() {
        const type = testTypeSelect.value;
        let id, paramName, scopeName;
        
        switch(type) {
            case 'academic_chapter':
                id = chapterSelect.value; paramName = 'chapter_id';
                scopeName = chapterSelect.options[chapterSelect.selectedIndex].text;
                break;
            case 'academic_subject':
                id = subjectSelect.value; paramName = 'subject_id';
                scopeName = subjectSelect.options[subjectSelect.selectedIndex].text;
                break;
            case 'competitive_chapter':
                id = compChapterSelect.value; paramName = 'chapter_id';
                scopeName = compChapterSelect.options[compChapterSelect.selectedIndex].text;
                break;
            case 'competitive_exam':
                id = compSubjectSelect.value; paramName = 'subject_id';
                scopeName = compSubjectSelect.options[compSubjectSelect.selectedIndex].text;
                break;
            default:
                return; 
        }

        const modalBody = document.getElementById('questions_modal_body');
        const fetchUrl = `get_questions_by_scope.php?type=${type}&${paramName}=${id}`;
        
        modalBody.innerHTML = `<p>Loading...</p>`;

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
                    content += `<p>No questions found for the selected scope.</p>`;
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
// --- END: SCRIPT REPLACEMENT ---
</script>