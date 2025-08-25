<?php
// admin/chapters/edit.php (Dynamic Version)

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
$chapter_id = $_GET['id'] ?? null;

// --- Fetch all data needed for dynamic dropdowns ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id, exam_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);

if (!$chapter_id) {
    $_SESSION['error_message'] = "No Chapter ID specified for editing.";
    header("Location: chapter-list.php");
    exit();
}

// --- MODIFIED: Fetch chapter data and its full context ---
$stmt_fetch = mysqli_prepare($conn, "SELECT 
                                        ch.chapter_id, ch.subject_id, ch.chapter_name, ch.is_active,
                                        s.class_id, s.exam_id, c.board_id
                                    FROM chapters ch
                                    JOIN subjects s ON ch.subject_id = s.subject_id
                                    LEFT JOIN classes c ON s.class_id = c.class_id
                                    WHERE ch.chapter_id = ?");
mysqli_stmt_bind_param($stmt_fetch, "i", $chapter_id);
mysqli_stmt_execute($stmt_fetch);
$result_fetch = mysqli_stmt_get_result($stmt_fetch);
$chapter_data = mysqli_fetch_assoc($result_fetch);

if (!$chapter_data) {
    $_SESSION['error_message'] = "Chapter not found.";
    header("Location: chapter-list.php");
    exit();
}
mysqli_stmt_close($stmt_fetch);

// --- MODIFIED: Simplified and unified POST handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_id_post = $_POST['chapter_id'];
    $new_subject_id = $_POST['subject_id'] ?? null; // From hidden input
    $new_chapter_name = trim($_POST['chapter_name'] ?? '');
    $new_is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($new_subject_id) || empty($new_chapter_name)) {
        $message = '<div class="message error">A valid Subject and Chapter Name are required.</div>';
    } else {
        $stmt_check = mysqli_prepare($conn, "SELECT chapter_id FROM chapters WHERE subject_id = ? AND chapter_name = ? AND chapter_id != ?");
        mysqli_stmt_bind_param($stmt_check, "isi", $new_subject_id, $new_chapter_name, $chapter_id_post);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $message = '<div class="message error">A chapter with this name already exists under the selected subject.</div>';
        } else {
            $old_data = json_encode(['subject_id' => $chapter_data['subject_id'], 'chapter_name' => $chapter_data['chapter_name'], 'is_active' => $chapter_data['is_active']]);

            $stmt_update = mysqli_prepare($conn, "UPDATE chapters SET subject_id = ?, chapter_name = ?, is_active = ?, edited_by_user_id = ? WHERE chapter_id = ?");
            mysqli_stmt_bind_param($stmt_update, "isiii", $new_subject_id, $new_chapter_name, $new_is_active, $admin_id, $chapter_id_post);

            if (mysqli_stmt_execute($stmt_update)) {
                $new_data = json_encode(['subject_id' => $new_subject_id, 'chapter_name' => $new_chapter_name, 'is_active' => $new_is_active]);
                $table_name = 'chapters';
                $action_type = 'update';
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_history, "sisiss", $table_name, $chapter_id_post, $action_type, $admin_id, $old_data, $new_data);
                mysqli_stmt_execute($stmt_history);

                $_SESSION['success_message'] = "Chapter updated successfully!";
                header("Location: chapter-list.php");
                exit();
            } else {
                $message = '<div class="message error">Error updating chapter.</div>';
            }
        }
    }
}

$current_chapter_type = !empty($chapter_data['class_id']) ? 'academic' : 'competitive';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Chapters</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="chapter-list.php">Chapters</a></li>
                <li class="breadcrumb-item active">Edit Chapter</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Edit Chapter</h5>
                        <?php echo $message; ?>
                        <form action="chapter-edit.php?id=<?php echo $chapter_id; ?>" method="POST">
                            <input type="hidden" name="chapter_id" value="<?php echo htmlspecialchars($chapter_data['chapter_id']); ?>">
                            <input type="hidden" name="subject_id" id="final_subject_id" value="<?php echo htmlspecialchars($chapter_data['subject_id']); ?>">

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Chapter Type</label>
                                <div class="col-md-9">
                                    <div class="radio-inline">
                                        <label class="form-check-label"><input class="form-check-input" type="radio" name="chapter_type" value="academic" <?php echo ($current_chapter_type === 'academic') ? 'checked' : ''; ?>> Academic</label>
                                    </div>
                                    <div class="radio-inline">
                                        <label class="form-check-label"><input class="form-check-input" type="radio" name="chapter_type" value="competitive" <?php echo ($current_chapter_type === 'competitive') ? 'checked' : ''; ?>> Competitive</label>
                                    </div>
                                </div>
                            </div>

                            <div id="academic_fields" style="<?php echo ($current_chapter_type !== 'academic') ? 'display:none;' : ''; ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Select Board</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="board_id">
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo $board['board_id']; ?>" <?php echo ($board['board_id'] == $chapter_data['board_id']) ? 'selected' : ''; ?>><?php echo $board['board_name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="class_id" data-previous-value="<?php echo htmlspecialchars($chapter_data['class_id']); ?>">
                                            <option value="">Select Class</option>
                                            <?php foreach ($all_classes as $class_item): ?>
                                                <option value="<?php echo $class_item['class_id']; ?>" data-board-id="<?php echo $class_item['board_id']; ?>"><?php echo $class_item['class_name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="academic_subject_id">Select Subject</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="academic_subject_id" data-previous-value="<?php echo htmlspecialchars($chapter_data['subject_id']); ?>">
                                            <option value="">Select Subject</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div id="competitive_fields" style="<?php echo ($current_chapter_type !== 'competitive') ? 'display:none;' : ''; ?>">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="exam_id">Select Exam</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="exam_id">
                                            <option value="">Select Exam</option>
                                            <?php foreach ($all_exams as $exam): ?>
                                                <option value="<?php echo $exam['exam_id']; ?>" <?php echo ($exam['exam_id'] == $chapter_data['exam_id']) ? 'selected' : ''; ?>><?php echo $exam['exam_name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="competitive_subject_id">Select Subject</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="competitive_subject_id" data-previous-value="<?php echo htmlspecialchars($chapter_data['subject_id']); ?>">
                                            <option value="">Select Subject</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="chapter_name">Chapter Name</label>
                                <div class="col-md-3">
                                    <input class="form-control" id="chapter_name" name="chapter_name" type="text" value="<?php echo htmlspecialchars($chapter_data['chapter_name']); ?>" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Status</label>
                                <div class="col-md-1.5">
                                    <input type="checkbox" name="is_active" value="1" <?php echo $chapter_data['is_active'] ? 'checked' : ''; ?>> Active
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <div class="form-group row">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Update Chapter</button>
                                        <a href="chapter-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>
<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const allSubjects = <?php echo json_encode($all_subjects); ?>;

    const finalSubjectIdInput = document.getElementById('final_subject_id');
    const academicFields = document.getElementById('academic_fields');
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const academicSubjectSelect = document.getElementById('academic_subject_id');

    const competitiveFields = document.getElementById('competitive_fields');
    const examSelect = document.getElementById('exam_id');
    const competitiveSubjectSelect = document.getElementById('competitive_subject_id');

    function populateAcademicSubjects() {
        const selectedClassId = classSelect.value;
        academicSubjectSelect.innerHTML = '<option value="">Select Subject</option>';
        if (selectedClassId) {
            allSubjects.forEach(subject => {
                if (subject.class_id == selectedClassId) {
                    academicSubjectSelect.add(new Option(subject.subject_name, subject.subject_id));
                }
            });
        }
    }

    function populateCompetitiveSubjects() {
        const selectedExamId = examSelect.value;
        competitiveSubjectSelect.innerHTML = '<option value="">Select Subject</option>';
        if (selectedExamId) {
            allSubjects.forEach(subject => {
                if (subject.exam_id == selectedExamId) {
                    competitiveSubjectSelect.add(new Option(subject.subject_name, subject.subject_id));
                }
            });
        }
    }

    if (typeof setupDependentDropdown === 'function') {
        setupDependentDropdown('board_id', 'class_id', 'boardId');
    }
    classSelect.addEventListener('change', populateAcademicSubjects);
    examSelect.addEventListener('change', populateCompetitiveSubjects);

    academicSubjectSelect.addEventListener('change', () => finalSubjectIdInput.value = academicSubjectSelect.value);
    competitiveSubjectSelect.addEventListener('change', () => finalSubjectIdInput.value = competitiveSubjectSelect.value);

    document.querySelectorAll('input[name="chapter_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            finalSubjectIdInput.value = '';
            if (this.value === 'academic') {
                academicFields.style.display = 'block';
                competitiveFields.style.display = 'none';
                examSelect.value = '';
                populateCompetitiveSubjects();
            } else {
                academicFields.style.display = 'none';
                competitiveFields.style.display = 'block';
                boardSelect.value = '';
                classSelect.innerHTML = '<option value="">Select Class</option>';
                populateAcademicSubjects();
            }
        });
    });

    // --- INITIALIZATION LOGIC FOR EDIT PAGE ---
    function initializeForm() {
        // Trigger filters for pre-populated dropdowns
        boardSelect.dispatchEvent(new Event('change'));
        
        // Restore class selection after board filter
        const intendedClassId = classSelect.getAttribute('data-previous-value');
        if (intendedClassId) {
            classSelect.value = intendedClassId;
        }
        
        // Trigger class change to populate subjects
        classSelect.dispatchEvent(new Event('change'));

        // Restore academic subject selection
        const intendedAcademicSubjectId = academicSubjectSelect.getAttribute('data-previous-value');
        if (intendedAcademicSubjectId) {
             // A small delay might be needed for options to populate
            setTimeout(() => {
                academicSubjectSelect.value = intendedAcademicSubjectId;
            }, 100);
        }

        // Trigger filter for competitive subjects
        examSelect.dispatchEvent(new Event('change'));
        
        // Restore competitive subject selection
        const intendedCompetitiveSubjectId = competitiveSubjectSelect.getAttribute('data-previous-value');
        if (intendedCompetitiveSubjectId) {
            setTimeout(() => {
                competitiveSubjectSelect.value = intendedCompetitiveSubjectId;
            }, 100);
        }
    }
    
    initializeForm();
});
</script>