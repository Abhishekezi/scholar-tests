<?php
// admin/add-question.php (Corrected and Complete)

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

// --- Fetch all data needed for the dynamic form ---
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_exams = mysqli_fetch_all(mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id, exam_id FROM subjects WHERE is_active = 1"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1"), MYSQLI_ASSOC);


// --- POST handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // *** FIX STARTS HERE: REFINED OWNERSHIP LOGIC ***
    $owner_id = NULL; // Default for admins
    $can_proceed = true;
    $creator_id = $_SESSION['user_id']; // The user actually creating the question
    $current_user_role = $_SESSION['role'];

    if ($current_user_role == 'institute') {
        // If the user is an institute, they are the owner.
        $owner_id = $creator_id;
    } elseif ($current_user_role == 'teacher') {
        // If the user is a teacher, their institute is the owner.
        $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_teacher, "i", $creator_id);
        mysqli_stmt_execute($stmt_teacher);
        $result_teacher = mysqli_stmt_get_result($stmt_teacher);
        $teacher_data = mysqli_fetch_assoc($result_teacher);
        mysqli_stmt_close($stmt_teacher);

        if ($teacher_data && !empty($teacher_data['institute_id'])) {
            $owner_id = $teacher_data['institute_id'];
        } else {
            // Teacher not mapped to an institute. They cannot add a question.
            $message = '<div class="alert alert-danger">Error: You are not associated with an institute and cannot add questions.</div>';
            $can_proceed = false;
        }
    }
    // For super_admin and sub_admin, $owner_id remains NULL.
    // *** FIX ENDS HERE ***
    
    if ($can_proceed) {
        $chapter_id = $_POST['chapter_id'] ?? null; 
        $question_text = trim($_POST['question_text'] ?? '');
        $question_type = $_POST['question_type'] ?? '';
        $detailed_answer_text = trim($_POST['detailed_answer_text'] ?? '');
        $video_url = trim($_POST['video_url'] ?? '');
        
        if (empty($chapter_id) || empty($question_text) || empty($question_type)) {
            $message = '<div class="alert alert-danger">Please select a chapter and fill in the Question Text and Type.</div>';
        } else {
            mysqli_begin_transaction($conn);
            try {
                // *** FIX STARTS HERE: Corrected the bind parameters ***
                $stmt_insert_question = mysqli_prepare($conn, "INSERT INTO questions (chapter_id, question_text, question_type, owner_id, created_by_user_id) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_insert_question, "issii", $chapter_id, $question_text, $question_type, $owner_id, $creator_id);
                // *** FIX ENDS HERE ***
                mysqli_stmt_execute($stmt_insert_question);
                $question_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_insert_question);

                if (!$question_id) {
                    throw new Exception("Failed to create the question record.");
                }
                
                if ($question_type === 'multiple_choice' || $question_type === 'fill_in_the_blanks') {
                    $options = $_POST['options'] ?? [];
                    $correct_option_index = $_POST['correct_option'] ?? null;
                    if ($correct_option_index === null) throw new Exception("Please select a correct option.");
                    
                    $stmt_insert_option = mysqli_prepare($conn, "INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                    foreach ($options as $index => $option_text) {
                        if (!empty(trim($option_text))) {
                            $is_correct = ((string)$index === (string)$correct_option_index) ? 1 : 0;
                            mysqli_stmt_bind_param($stmt_insert_option, "isi", $question_id, trim($option_text), $is_correct);
                            mysqli_stmt_execute($stmt_insert_option);
                        }
                    }
                    mysqli_stmt_close($stmt_insert_option);

                } elseif ($question_type === 'true_false') {
                    if (!isset($_POST['correct_option_tf'])) throw new Exception("Please select 'True' or 'False'.");
                    $correct_answer = $_POST['correct_option_tf'];
                    
                    $stmt_insert_option = mysqli_prepare($conn, "INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                    
                    $option_text_true = 'True';
                    $is_correct_true = ($correct_answer === 'true') ? 1 : 0;
                    mysqli_stmt_bind_param($stmt_insert_option, "isi", $question_id, $option_text_true, $is_correct_true);
                    mysqli_stmt_execute($stmt_insert_option);

                    $option_text_false = 'False';
                    $is_correct_false = ($correct_answer === 'false') ? 1 : 0;
                    mysqli_stmt_bind_param($stmt_insert_option, "isi", $question_id, $option_text_false, $is_correct_false);
                    mysqli_stmt_execute($stmt_insert_option);
                    
                    mysqli_stmt_close($stmt_insert_option);
                }

                if (!empty($detailed_answer_text) || !empty($video_url)) {
                    $stmt_insert_detailed_answer = mysqli_prepare($conn, "INSERT INTO detailed_answers (question_id, answer_text, video_url, created_by_user_id) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_insert_detailed_answer, "issi", $question_id, $detailed_answer_text, $video_url, $creator_id);
                    mysqli_stmt_execute($stmt_insert_detailed_answer);
                    mysqli_stmt_close($stmt_insert_detailed_answer);
                }

                mysqli_commit($conn);
                $_SESSION['success_message'] = "Question added successfully!";
                header("Location: question-list.php");
                exit();

            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = '<div class="alert alert-danger">An error occurred: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left"><h6 class="page-title-heading mr-0 mr-r-5">Questions</h6></div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="question-list.php">Questions</a></li>
                <li class="breadcrumb-item active">Add Question</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Add Question</h5>
                        <?php echo $message; ?>
                        <form action="add-question.php" method="POST">
                            <input type="hidden" name="chapter_id" id="final_chapter_id">

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Question For</label>
                                <div class="col-md-9">
                                    <div class="radio-inline"><label class="form-check-label"><input class="form-check-input" type="radio" name="question_for" value="academic" checked> Academic</label></div>
                                    <div class="radio-inline"><label class="form-check-label"><input class="form-check-input" type="radio" name="question_for" value="competitive"> Competitive</label></div>
                                </div>
                            </div>

                            <div id="academic_fields">
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="board_id">Board</label><div class="col-md-9"><select class="form-control" id="board_id"><option value="">Select Board</option><?php foreach ($all_boards as $board): ?><option value="<?php echo htmlspecialchars($board['board_id']); ?>"><?php echo htmlspecialchars($board['board_name']); ?></option><?php endforeach; ?></select></div></div>
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="class_id">Class</label><div class="col-md-9"><select class="form-control" id="class_id"><option value="">Select Class</option></select></div></div>
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="academic_subject_id">Subject</label><div class="col-md-9"><select class="form-control" id="academic_subject_id"><option value="">Select Subject</option></select></div></div>
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="academic_chapter_id">Chapter</label><div class="col-md-9"><select class="form-control" id="academic_chapter_id"><option value="">Select Chapter</option></select></div></div>
                            </div>

                            <div id="competitive_fields" style="display:none;">
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="exam_id">Exam</label><div class="col-md-9"><select class="form-control" id="exam_id"><option value="">Select Exam</option><?php foreach ($all_exams as $exam): ?><option value="<?php echo htmlspecialchars($exam['exam_id']); ?>"><?php echo htmlspecialchars($exam['exam_name']); ?></option><?php endforeach; ?></select></div></div>
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="competitive_subject_id">Subject</label><div class="col-md-9"><select class="form-control" id="competitive_subject_id"><option value="">Select Subject</option></select></div></div>
                                <div class="form-group row"><label class="col-md-3 col-form-label" for="competitive_chapter_id">Chapter</label><div class="col-md-9"><select class="form-control" id="competitive_chapter_id"><option value="">Select Chapter</option></select></div></div>
                            </div>
                            <hr>
                            
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="question_type">Question Type</label><div class="col-md-9"><select class="form-control" id="question_type" name="question_type" required><option value="">Select Type</option><option value="multiple_choice">Multiple Choice</option><option value="fill_in_the_blanks">Fill in the Blanks</option><option value="true_false">True/False</option></select></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="question_text">Question Text</label><div class="col-md-9"><textarea class="form-control" id="question_text" name="question_text" rows="4" required></textarea></div></div>

                            <div id="options_container" style="display: none;">
                                <div class="form-group row">
                                    <label class="col-md-3 col-form-label">Options</label>
                                    <div class="col-md-9">
                                        <p>Enter the options below and select the radio button for the correct answer.</p>
                                        <?php for ($i = 0; $i < 4; $i++): ?>
                                            <div class="input-group mb-3">
                                                <div class="input-group-prepend"><div class="input-group-text"><input type="radio" name="correct_option" value="<?php echo $i; ?>"></div></div>
                                                <input type="text" name="options[]" class="form-control" placeholder="Option <?php echo $i + 1; ?>">
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <div id="true_false_options" class="form-group row" style="display: none;">
                                <label class="col-md-3 col-form-label">Correct Answer</label>
                                <div class="col-md-9">
                                    <div class="form-check"><input class="form-check-input" type="radio" name="correct_option_tf" value="true" id="true_option"><label class="form-check-label" for="true_option">True</label></div>
                                    <div class="form-check"><input class="form-check-input" type="radio" name="correct_option_tf" value="false" id="false_option"><label class="form-check-label" for="false_option">False</label></div>
                                </div>
                            </div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="detailed_answer_text">Detailed Explanation</label><div class="col-md-9"><textarea class="form-control" id="detailed_answer_text" name="detailed_answer_text" rows="6"></textarea></div></div>
                            <div class="form-group row"><label class="col-md-3 col-form-label" for="video_url">Explanation Video URL</label><div class="col-md-9"><input type="url" id="video_url" name="video_url" class="form-control"></div></div>
                            
                            <div class="form-actions"><div class="form-group row"><div class="col-md-9 ml-md-auto btn-list"><button class="btn btn-primary btn-rounded" type="submit">Submit</button><a href="question-list.php" class="btn btn-outline-default btn-rounded">Cancel</a></div></div></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

<script>
// The JavaScript from the previous step is correct and does not need changes.
document.addEventListener('DOMContentLoaded', function() {
    const allData = {
        classes: <?php echo json_encode($all_classes); ?>,
        subjects: <?php echo json_encode($all_subjects); ?>,
        chapters: <?php echo json_encode($all_chapters); ?>
    };

    const finalChapterIdInput = document.getElementById('final_chapter_id');
    const academicFields = document.getElementById('academic_fields');
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const academicSubjectSelect = document.getElementById('academic_subject_id');
    const academicChapterSelect = document.getElementById('academic_chapter_id');

    const competitiveFields = document.getElementById('competitive_fields');
    const examSelect = document.getElementById('exam_id');
    const competitiveSubjectSelect = document.getElementById('competitive_subject_id');
    const competitiveChapterSelect = document.getElementById('competitive_chapter_id');

    function populateDropdown(selectElement, items, valueField, textField) {
        let placeholder = selectElement.id.split('_')[1] || '...';
        placeholder = placeholder.charAt(0).toUpperCase() + placeholder.slice(1);
        selectElement.innerHTML = `<option value="">Select ${placeholder}</option>`;
        items.forEach(item => {
            selectElement.add(new Option(item[textField], item[valueField]));
        });
    }

    document.querySelectorAll('input[name="question_for"]').forEach(radio => {
        radio.addEventListener('change', function() {
            finalChapterIdInput.value = '';
            if (this.value === 'academic') {
                academicFields.style.display = 'block';
                competitiveFields.style.display = 'none';
                examSelect.value = '';
                examSelect.dispatchEvent(new Event('change'));
            } else {
                academicFields.style.display = 'none';
                competitiveFields.style.display = 'block';
                boardSelect.value = '';
                boardSelect.dispatchEvent(new Event('change'));
            }
        });
    });

    boardSelect.addEventListener('change', () => {
        const filteredClasses = allData.classes.filter(c => c.board_id == boardSelect.value);
        populateDropdown(classSelect, filteredClasses, 'class_id', 'class_name');
        classSelect.dispatchEvent(new Event('change'));
    });
    classSelect.addEventListener('change', () => {
        const filteredSubjects = allData.subjects.filter(s => s.class_id == classSelect.value);
        populateDropdown(academicSubjectSelect, filteredSubjects, 'subject_id', 'subject_name');
        academicSubjectSelect.dispatchEvent(new Event('change'));
    });
    academicSubjectSelect.addEventListener('change', () => {
        const filteredChapters = allData.chapters.filter(ch => ch.subject_id == academicSubjectSelect.value);
        populateDropdown(academicChapterSelect, filteredChapters, 'chapter_id', 'chapter_name');
        academicChapterSelect.dispatchEvent(new Event('change'));
    });
    academicChapterSelect.addEventListener('change', () => finalChapterIdInput.value = academicChapterSelect.value);

    examSelect.addEventListener('change', () => {
        const filteredSubjects = allData.subjects.filter(s => s.exam_id == examSelect.value);
        populateDropdown(competitiveSubjectSelect, filteredSubjects, 'subject_id', 'subject_name');
        competitiveSubjectSelect.dispatchEvent(new Event('change'));
    });
    competitiveSubjectSelect.addEventListener('change', () => {
        const filteredChapters = allData.chapters.filter(ch => ch.subject_id == competitiveSubjectSelect.value);
        populateDropdown(competitiveChapterSelect, filteredChapters, 'chapter_id', 'chapter_name');
        competitiveChapterSelect.dispatchEvent(new Event('change'));
    });
    competitiveChapterSelect.addEventListener('change', () => finalChapterIdInput.value = competitiveChapterSelect.value);

    const questionTypeSelect = document.getElementById('question_type');
    const mcqFibOptionsDiv = document.getElementById('options_container');
    const tfOptionsDiv = document.getElementById('true_false_options');
    questionTypeSelect.addEventListener('change', function() {
        mcqFibOptionsDiv.style.display = (this.value === 'multiple_choice' || this.value === 'fill_in_the_blanks') ? 'block' : 'none';
        tfOptionsDiv.style.display = this.value === 'true_false' ? 'block' : 'none';
    });
});
</script>