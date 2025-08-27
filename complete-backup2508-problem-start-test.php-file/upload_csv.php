<?php
// admin/questions/upload_csv.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in upload_csv.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// Ensure user is logged in and is an admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: student-login.php");
    exit();
}

$message = '';
$processed_count = 0;
$skipped_count = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['csv_file']['tmp_name'];
        $file_name = $_FILES['csv_file']['name'];
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_extension !== 'csv') {
            $message = '<div class="message error">Invalid file type. Please upload a CSV file.</div>';
        } else {
            // Open the uploaded file
            if (($handle = fopen($file_tmp_name, "r")) !== false) {
                // Get the header row and skip it
                $header = fgetcsv($handle);
                $required_headers = [
                    'chapter_id', 'question_text', 'question_type', 'option_1', 'option_2',
                    'option_3', 'option_4', 'correct_option', 'correct_option_tf',
                    'detailed_answer', 'video_url', 'is_active'
                ];

                // Validate headers
                if (count($header) !== count($required_headers) || array_diff($header, $required_headers)) {
                    $message = '<div class="message error">Invalid CSV file format. Please use the provided sample file as a template.</div>';
                } else {
                    $admin_id = getCurrentAdminId();
                    
                    // Process each row in the CSV
                    while (($row = fgetcsv($handle)) !== false) {
                        $data = array_combine($required_headers, $row);

                        // Basic validation for required fields in the CSV row
                        if (empty($data['chapter_id']) || empty($data['question_text']) || empty($data['question_type'])) {
                            $skipped_count++;
                            continue; // Skip invalid rows
                        }

                        // Start a transaction for atomicity
                        mysqli_begin_transaction($conn);
                        $success = true;

                        // Insert question
                        $stmt_insert_question = mysqli_prepare($conn, "INSERT INTO questions (chapter_id, question_text, question_type, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt_insert_question, "isiii", $data['chapter_id'], $data['question_text'], $data['question_type'], $data['is_active'], $admin_id);
                        if (!mysqli_stmt_execute($stmt_insert_question)) {
                            $success = false;
                            error_log("CSV Upload Error: Question insert failed. " . mysqli_error($conn));
                        }
                        $question_id = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt_insert_question);

                        // Insert options
                        if ($success) {
                            if ($data['question_type'] === 'multiple_choice' || $data['question_type'] === 'fill_in_the_blanks') {
                                $options = [
                                    $data['option_1'], $data['option_2'], $data['option_3'], $data['option_4']
                                ];
                                $correct_option_index = $data['correct_option'];

                                foreach ($options as $index => $option_text) {
                                    if (!empty(trim($option_text))) {
                                        $is_correct = ((string)$index === (string)$correct_option_index) ? 1 : 0;
                                        $stmt_insert_option = mysqli_prepare($conn, "INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                                        mysqli_stmt_bind_param($stmt_insert_option, "isi", $question_id, $option_text, $is_correct);
                                        if (!mysqli_stmt_execute($stmt_insert_option)) {
                                            $success = false;
                                            error_log("CSV Upload Error: Option insert failed. " . mysqli_error($conn));
                                            break;
                                        }
                                        mysqli_stmt_close($stmt_insert_option);
                                    }
                                }
                            } elseif ($data['question_type'] === 'true_false') {
                                $is_correct_tf = strtolower($data['correct_option_tf']) === 'true' ? 1 : 0;
                                
                                $stmt_insert_true = mysqli_prepare($conn, "INSERT INTO options (question_id, option_text, is_correct) VALUES (?, 'True', ?)");
                                mysqli_stmt_bind_param($stmt_insert_true, "ii", $question_id, $is_correct_tf);
                                mysqli_stmt_execute($stmt_insert_true);
                                mysqli_stmt_close($stmt_insert_true);

                                $stmt_insert_false = mysqli_prepare($conn, "INSERT INTO options (question_id, option_text, is_correct) VALUES (?, 'False', ?)");
                                mysqli_stmt_bind_param($stmt_insert_false, "ii", $question_id, (int)!$is_correct_tf);
                                mysqli_stmt_execute($stmt_insert_false);
                                mysqli_stmt_close($stmt_insert_false);
                            }
                        }

                        // Insert detailed answer
                        if ($success && (!empty($data['detailed_answer']) || !empty($data['video_url']))) {
                            $stmt_insert_da = mysqli_prepare($conn, "INSERT INTO detailed_answers (question_id, answer_text, video_url, created_by_user_id) VALUES (?, ?, ?, ?)");
                            mysqli_stmt_bind_param($stmt_insert_da, "issi", $question_id, $data['detailed_answer'], $data['video_url'], $admin_id);
                            if (!mysqli_stmt_execute($stmt_insert_da)) {
                                $success = false;
                                error_log("CSV Upload Error: Detailed answer insert failed. " . mysqli_error($conn));
                            }
                            mysqli_stmt_close($stmt_insert_da);
                        }

                        // Commit or rollback transaction
                        if ($success) {
                            mysqli_commit($conn);
                            $processed_count++;
                        } else {
                            mysqli_rollback($conn);
                            $skipped_count++;
                        }
                    }
                }
                fclose($handle);
                
                // Final message
                $_SESSION['success_message'] = "CSV processed successfully. Processed: {$processed_count}, Skipped: {$skipped_count}.";
                header("Location: question-list.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Could not open uploaded CSV file.";
                header("Location: upload_csv.php");
                exit();
            }

        }
    } else {
        $message = '<div class="message error">Please select a file to upload.</div>';
    }
}
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Bulk Upload Questions</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Questions</a></li>
                        <li class="breadcrumb-item active">Bulk Upload</li>
                    </ol>
                </div>
            </div>
            
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Upload Questions via CSV</h5>
                                <?php echo $message; ?>
                                <p class="text-muted">
                                    Use this form to upload questions in bulk. First, download the sample CSV file to understand the required format.
                                </p>
                                <div class="btn-list mb-4">
                                    <a href="sample_questions.csv" download class="btn btn-primary btn-sm btn-rounded">Download Sample CSV</a>
                                </div>
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="csv_file">Select CSV File</label>
                                        <div class="col-md-9">
                                            <input type="file" id="csv_file" name="csv_file" class="form-control-file" accept=".csv" required>
                                        </div>
                                    </div>
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Upload CSV</button>
                                                <a href="list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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