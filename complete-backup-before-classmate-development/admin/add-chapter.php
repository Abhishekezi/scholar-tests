<?php
// admin/chapters/add.php (Dynamic Version)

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

// --- MODIFIED: Fetch all data needed for dynamic dropdowns ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);
// Fetch all subjects with their context (class_id or exam_id) for JavaScript filtering
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id, exam_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);


// --- MODIFIED: Simplified POST handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = $_POST['subject_id'] ?? null; // This will come from the hidden input
    $chapter_name = trim($_POST['chapter_name'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();

    if (empty($subject_id) || empty($chapter_name)) {
        $message = '<div class="message error">A valid Subject and Chapter Name are required.</div>';
    } else {
        // Check if chapter name already exists under this subject (this logic is generic and works for both types)
        $stmt_check_chapter = mysqli_prepare($conn, "SELECT chapter_id FROM chapters WHERE subject_id = ? AND chapter_name = ?");
        mysqli_stmt_bind_param($stmt_check_chapter, "is", $subject_id, $chapter_name);
        mysqli_stmt_execute($stmt_check_chapter);
        mysqli_stmt_store_result($stmt_check_chapter);

        if (mysqli_stmt_num_rows($stmt_check_chapter) > 0) {
            $message = '<div class="message error">A chapter with this name already exists under the selected subject.</div>';
        } else {
            // Insert new chapter
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO chapters (subject_id, chapter_name, is_active, created_by_user_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "isii", $subject_id, $chapter_name, $is_active, $admin_id);

            if (mysqli_stmt_execute($stmt_insert)) {
                $new_chapter_id = mysqli_insert_id($conn);
                
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                $table_name = 'chapters';
                $action_type = 'create';
                $new_data = json_encode([
                    'subject_id' => $subject_id,
                    'chapter_name' => $chapter_name,
                    'is_active' => $is_active
                ]);
                mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_chapter_id, $action_type, $admin_id, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                $_SESSION['success_message'] = "Chapter '" . htmlspecialchars($chapter_name) . "' added successfully!";
                header("Location: chapter-list.php");
                exit();
            } else {
                $message = '<div class="message error">Error adding chapter: ' . mysqli_error($conn) . '</div>';
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check_chapter);
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Chapters</h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="chapter-list.php">Chapters</a></li>
                <li class="breadcrumb-item active">Add Chapter</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add Chapter</h5>
                        <?php echo $message; ?>
                        <form action="add-chapter.php" method="POST">
                            <input type="hidden" name="subject_id" id="final_subject_id">

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Chapter Type</label>
                                <div class="col-md-9">
                                    <div class="radio-inline">
                                        <label class="form-check-label"><input class="form-check-input" type="radio" name="chapter_type" value="academic" checked> Academic</label>
                                    </div>
                                    <div class="radio-inline">
                                        <label class="form-check-label"><input class="form-check-input" type="radio" name="chapter_type" value="competitive"> Competitive</label>
                                    </div>
                                </div>
                            </div>

                            <div id="academic_fields">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="board_id">Select Board</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="board_id">
                                            <option value="">Select Board</option>
                                            <?php foreach ($all_boards as $board): ?>
                                                <option value="<?php echo htmlspecialchars($board['board_id']); ?>"><?php echo htmlspecialchars($board['board_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="class_id">
                                            <option value="">Select Class</option>
                                            <?php foreach ($all_classes as $class_item): ?>
                                                <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>" data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"><?php echo htmlspecialchars($class_item['class_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="academic_subject_id">Select Subject</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="academic_subject_id">
                                            <option value="">Select Subject</option>
                                            </select>
                                    </div>
                                </div>
                            </div>

                            <div id="competitive_fields" style="display:none;">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="exam_id">Select Exam</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="exam_id">
                                            <option value="">Select Exam</option>
                                            <?php foreach ($all_exams as $exam): ?>
                                                <option value="<?php echo htmlspecialchars($exam['exam_id']); ?>"><?php echo htmlspecialchars($exam['exam_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label" for="competitive_subject_id">Select Subject</label>
                                    <div class="col-md-3">
                                        <select class="form-control" id="competitive_subject_id">
                                            <option value="">Select Subject</option>
                                            </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="chapter_name">Chapter Name</label>
                                <div class="col-md-3">
                                    <input class="form-control" id="chapter_name" name="chapter_name" placeholder="Chapter Name" type="text" required>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Status</label>
                                <div class="col-md-1.5">
                                    <input type="checkbox" name="is_active" value="1" checked> Active
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <div class="form-group row">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Submit</button>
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
    // Store all subjects in a JS variable
    const allSubjects = <?php echo json_encode($all_subjects); ?>;

    // Get all the DOM elements we need to work with
    const finalSubjectIdInput = document.getElementById('final_subject_id');
    
    const academicFields = document.getElementById('academic_fields');
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const academicSubjectSelect = document.getElementById('academic_subject_id');

    const competitiveFields = document.getElementById('competitive_fields');
    const examSelect = document.getElementById('exam_id');
    const competitiveSubjectSelect = document.getElementById('competitive_subject_id');

    // Function to filter and populate subjects for ACADEMIC dropdown
    function populateAcademicSubjects() {
        const selectedClassId = classSelect.value;
        academicSubjectSelect.innerHTML = '<option value="">Select Subject</option>'; // Clear previous options
        finalSubjectIdInput.value = ''; // Clear final ID

        if (selectedClassId) {
            allSubjects.forEach(subject => {
                if (subject.class_id == selectedClassId) {
                    const option = new Option(subject.subject_name, subject.subject_id);
                    academicSubjectSelect.add(option);
                }
            });
        }
    }

    // Function to filter and populate subjects for COMPETITIVE dropdown
    function populateCompetitiveSubjects() {
        const selectedExamId = examSelect.value;
        competitiveSubjectSelect.innerHTML = '<option value="">Select Subject</option>';
        finalSubjectIdInput.value = '';

        if (selectedExamId) {
            allSubjects.forEach(subject => {
                if (subject.exam_id == selectedExamId) {
                    const option = new Option(subject.subject_name, subject.subject_id);
                    competitiveSubjectSelect.add(option);
                }
            });
        }
    }

    // Event listeners for dependent dropdowns
    if (typeof setupDependentDropdown === 'function') {
        setupDependentDropdown('board_id', 'class_id', 'boardId');
    }
    classSelect.addEventListener('change', populateAcademicSubjects);
    examSelect.addEventListener('change', populateCompetitiveSubjects);

    // Event listeners to update the final hidden input
    academicSubjectSelect.addEventListener('change', () => finalSubjectIdInput.value = academicSubjectSelect.value);
    competitiveSubjectSelect.addEventListener('change', () => finalSubjectIdInput.value = competitiveSubjectSelect.value);

    // Main logic to toggle between Academic and Competitive fields
    document.querySelectorAll('input[name="chapter_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            finalSubjectIdInput.value = ''; // Reset on type change
            if (this.value === 'academic') {
                academicFields.style.display = 'block';
                competitiveFields.style.display = 'none';
                // Reset competitive dropdowns
                examSelect.value = '';
                competitiveSubjectSelect.innerHTML = '<option value="">Select Subject</option>';
            } else { // competitive
                academicFields.style.display = 'none';
                competitiveFields.style.display = 'block';
                // Reset academic dropdowns
                boardSelect.value = '';
                classSelect.value = '';
                classSelect.dispatchEvent(new Event('change')); // Clear class dropdown
                academicSubjectSelect.innerHTML = '<option value="">Select Subject</option>';
            }
        });
    });
});
</script>