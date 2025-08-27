<?php
// admin/import-questions.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/db.php'; 
include 'includes/auth.php'; 
include 'header.php'; 
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php';
}


if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
}

$message = '';

// Fetch data for dropdowns (reused from add-question.php)
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

// --- FILE UPLOAD AND PROCESSING LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_id = $_POST['chapter_id'] ?? null;
    $admin_id = $_SESSION['user_id'];
    $success_count = 0;
    $error_rows = [];

    // 1. Basic Validation
    if (empty($chapter_id)) {
        $message = '<div class="alert alert-danger">Please select a chapter before uploading the file.</div>';
    } elseif (!isset($_FILES['question_file']) || $_FILES['question_file']['error'] !== UPLOAD_ERR_OK) {
        $message = '<div class="alert alert-danger">File upload failed. Please try again.</div>';
    } else {
        $file_path = $_FILES['question_file']['tmp_name'];
        $file_name = $_FILES['question_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext !== 'csv') {
            $message = '<div class="alert alert-danger">Invalid file type. Please upload a CSV file.</div>';
        } else {
            // 2. Process the CSV File
            $file_handle = fopen($file_path, 'r');
            fgetcsv($file_handle); // Skip the header row

            mysqli_begin_transaction($conn);
            try {
                $row_number = 1;
                while (($row_data = fgetcsv($file_handle)) !== FALSE) {
                    $row_number++;
                    
                    // Map CSV columns to variables
                    $question_text = trim($row_data[0] ?? '');
                    $question_type = trim($row_data[1] ?? '');
                    $options = [trim($row_data[2] ?? ''), trim($row_data[3] ?? ''), trim($row_data[4] ?? ''), trim($row_data[5] ?? '')];
                    $correct_option_num = (int)($row_data[6] ?? 0);
                    $detailed_answer = trim($row_data[7] ?? '');
                    $video_url = trim($row_data[8] ?? '');

                    // Row-level validation
                    if (empty($question_text) || empty($question_type) || !in_array($question_type, ['multiple_choice', 'fill_in_the_blanks', 'true_false'])) {
                        $error_rows[] = "Row $row_number: Question text or question type is missing or invalid.";
                        continue;
                    }

                    // Insert the main question
                    $stmt_q = $conn->prepare("INSERT INTO questions (chapter_id, question_text, question_type, created_by_user_id) VALUES (?, ?, ?, ?)");
                    $stmt_q->bind_param("issi", $chapter_id, $question_text, $question_type, $admin_id);
                    $stmt_q->execute();
                    $question_id = $stmt_q->insert_id;
                    $stmt_q->close();

                    // Insert options based on type
                    if ($question_type === 'multiple_choice' || $question_type === 'fill_in_the_blanks') {
                        if ($correct_option_num < 1 || $correct_option_num > 4) {
                            throw new Exception("Invalid correct option number at row $row_number. Must be between 1 and 4.");
                        }
                        $stmt_o = $conn->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                        foreach ($options as $index => $option_text) {
                            $is_correct = (($index + 1) === $correct_option_num) ? 1 : 0;
                            if (!empty($option_text)) {
                                $stmt_o->bind_param("isi", $question_id, $option_text, $is_correct);
                                $stmt_o->execute();
                            }
                        }
                        $stmt_o->close();
                    } elseif ($question_type === 'true_false') {
                         if ($correct_option_num < 1 || $correct_option_num > 2) {
                            throw new Exception("Invalid correct option number for True/False at row $row_number. Must be 1 (True) or 2 (False).");
                        }
                        $stmt_o = $conn->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                        $stmt_o->bind_param("isi", $question_id, $true_text, $is_true);
                        $true_text = 'True'; $is_true = ($correct_option_num == 1) ? 1 : 0;
                        $stmt_o->execute();
                        $false_text = 'False'; $is_false = ($correct_option_num == 2) ? 1 : 0;
                        $stmt_o->bind_param("isi", $question_id, $false_text, $is_false);
                        $stmt_o->execute();
                        $stmt_o->close();
                    }

                    // Insert detailed answer
                    if (!empty($detailed_answer) || !empty($video_url)) {
                        $stmt_d = $conn->prepare("INSERT INTO detailed_answers (question_id, answer_text, video_url, created_by_user_id) VALUES (?, ?, ?, ?)");
                        $stmt_d->bind_param("issi", $question_id, $detailed_answer, $video_url, $admin_id);
                        $stmt_d->execute();
                        $stmt_d->close();
                    }
                    $success_count++;
                }

                if (!empty($error_rows)) {
                    throw new Exception("Some rows had errors and were skipped.");
                }

                mysqli_commit($conn);
                $message = '<div class="alert alert-success">Successfully imported ' . $success_count . ' questions.</div>';

            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error_list = implode('<br>', $error_rows);
                $message = '<div class="alert alert-danger">An error occurred: ' . $e->getMessage() . '<br>' . $error_list . '<br>No questions were imported.</div>';
            }
            fclose($file_handle);
        }
    }
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Import Questions</h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="question-list.php">Questions</a></li>
                <li class="breadcrumb-item active">Import from CSV</li>
            </ol>
        </div>
    </div>
    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title mr-b-0">Import Questions from a CSV File</h5>
                        <p class="text-muted">Select the chapter where you want to import questions, then upload the formatted CSV file.</p>
                        <?php echo $message; ?>
                        
                        <form action="import-questions.php" method="POST" enctype="multipart/form-data">
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="board_id">1. Select Academic Board</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="board_id" name="board_id" required>
                                        <option value="">Select Board</option>
                                        <?php foreach ($all_boards as $board): ?><option value="<?php echo htmlspecialchars($board['board_id']); ?>"><?php echo htmlspecialchars($board['board_name']); ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="class_id">2. Select Class</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="class_id" name="class_id" required>
                                        <option value="">Select a Board first</option>
                                        <?php foreach ($all_classes as $class_item): ?><option value="<?php echo htmlspecialchars($class_item['class_id']); ?>" data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"><?php echo htmlspecialchars($class_item['class_name']); ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="subject_id">3. Select Subject</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="subject_id" name="subject_id" required>
                                        <option value="">Select a Class first</option>
                                        <?php foreach ($all_subjects as $subject_item): ?><option value="<?php echo htmlspecialchars($subject_item['subject_id']); ?>" data-class-id="<?php echo htmlspecialchars($subject_item['class_id']); ?>"><?php echo htmlspecialchars($subject_item['subject_name']); ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="chapter_id">4. Select Chapter</label>
                                <div class="col-md-9">
                                    <select class="form-control" id="chapter_id" name="chapter_id" required>
                                        <option value="">Select a Subject first</option>
                                        <?php foreach ($all_chapters as $chapter_item): ?><option value="<?php echo htmlspecialchars($chapter_item['chapter_id']); ?>" data-subject-id="<?php echo htmlspecialchars($chapter_item['subject_id']); ?>"><?php echo htmlspecialchars($chapter_item['chapter_name']); ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <hr>

                            <div class="form-group row">
                                <label class="col-md-3 col-form-label" for="question_file">5. Upload CSV File</label>
                                <div class="col-md-9">
                                    <input type="file" class="form-control-file" id="question_file" name="question_file" accept=".csv" required>
                                    <small class="form-text text-muted">
                                        Please make sure your CSV file is formatted correctly. 
                                        <a href="path/to/your/template/question_template.csv" download>Download the template here.</a>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <div class="form-group row">
                                    <div class="col-md-9 ml-md-auto btn-list">
                                        <button class="btn btn-primary btn-rounded" type="submit">Import Questions</button>
                                        <a href="question-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // This JS is identical to add-question.php and will work here without changes.
    const allOptions = {
        classes: Array.from(document.getElementById('class_id').options),
        subjects: Array.from(document.getElementById('subject_id').options),
        chapters: Array.from(document.getElementById('chapter_id').options)
    };
    function updateDropdown(sourceSelect, targetSelect, optionsArray, dataAttribute) {
        const selectedValue = sourceSelect.value;
        targetSelect.length = 1; 
        optionsArray.forEach(option => {
            if (option.value !== '' && option.getAttribute(dataAttribute) === selectedValue) {
                targetSelect.add(option.cloneNode(true));
            }
        });
    }
    const boardSelect = document.getElementById('board_id');
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_id');
    const chapterSelect = document.getElementById('chapter_id');
    classSelect.length = 1;
    subjectSelect.length = 1;
    chapterSelect.length = 1;
    boardSelect.addEventListener('change', function() {
        updateDropdown(this, classSelect, allOptions.classes, 'data-board-id');
        classSelect.dispatchEvent(new Event('change')); 
    });
    classSelect.addEventListener('change', function() {
        updateDropdown(this, subjectSelect, allOptions.subjects, 'data-class-id');
        subjectSelect.dispatchEvent(new Event('change'));
    });
    subjectSelect.addEventListener('change', function() {
        updateDropdown(this, chapterSelect, allOptions.chapters, 'data-subject-id');
    });
});
</script>