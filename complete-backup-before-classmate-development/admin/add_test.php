<?php
// admin/subjects/add_test.php
// This file allows adding a new test specifically for a selected subject.

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in add_test.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
include 'sidebar.php';

// Ensure user is logged in and is an admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'sub_admin')) {
    header("Location: login.php");
    exit();
}

$message = '';
$subject_id = $_GET['id'] ?? null; // Get subject_id from URL
$subject_data = null; // To hold subject, class, board data for display

if ($subject_id) {
    // Fetch subject, class, and board details for context
    $stmt_fetch_subject = mysqli_prepare($conn, "SELECT s.subject_id, s.subject_name, c.class_id, c.class_name, b.board_id, b.board_name
                                                FROM subjects s
                                                LEFT JOIN classes c ON s.class_id = c.class_id
                                                LEFT JOIN academic_boards b ON c.board_id = b.board_id
                                                WHERE s.subject_id = ? AND s.is_active = 1");
    mysqli_stmt_bind_param($stmt_fetch_subject, "i", $subject_id);
    mysqli_stmt_execute($stmt_fetch_subject);
    $result_fetch_subject = mysqli_stmt_get_result($stmt_fetch_subject);
    $subject_data = mysqli_fetch_assoc($result_fetch_subject);
    mysqli_stmt_close($stmt_fetch_subject);

    if (!$subject_data) {
        $_SESSION['error_message'] = "Subject not found or is inactive for test creation.";
        header("Location: list.php"); // Redirect back to subject list
        exit();
    }
} else {
    $_SESSION['error_message'] = "No Subject ID specified for test creation.";
    header("Location: list.php"); // Redirect back to subject list
    exit();
}


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_name = trim($_POST['test_name'] ?? '');
    $duration_minutes = $_POST['duration_minutes'] ?? null;
    $num_questions_to_display = $_POST['num_questions_to_display'] ?? null;
    $selected_questions_csv = trim($_POST['selected_questions_csv'] ?? ''); // Get CSV of question IDs
    $selected_questions_array = $selected_questions_csv ? explode(',', $selected_questions_csv) : []; // Convert to array
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = getCurrentAdminId();
    $current_subject_id = $_POST['subject_id_hidden'] ?? null; // Get from hidden field

    // Validate that the subject ID is still valid and questions are selected
    if ($current_subject_id != $subject_data['subject_id']) {
         $message = '<div class="message error">Security error: Subject ID mismatch.</div>';
    } elseif (empty($test_name) || empty($duration_minutes) || empty($num_questions_to_display)) {
        $message = '<div class="message error">Test Name, Duration, and Number of Questions to Display are required.</div>';
    } elseif (!is_numeric($duration_minutes) || $duration_minutes <= 0) {
        $message = '<div class="message error">Duration must be a positive number.</div>';
    } elseif (!is_numeric($num_questions_to_display) || $num_questions_to_display <= 0) {
        $message = '<div class="message error">Number of Questions to Display must be a positive number.</div>';
    } elseif (empty($selected_questions_array)) {
        $message = '<div class="message error">Please select at least one question for the test.</div>';
    } elseif ($num_questions_to_display > count($selected_questions_array)) {
        $message = '<div class="message error">Number of questions to display cannot exceed the total selected questions (' . count($selected_questions_array) . ').</div>';
    } else {
        // All validation passed, insert test data
        $test_type = 'academic_subject'; // Hardcode test type for this form
        $board_id = $subject_data['board_id'];
        $class_id = $subject_data['class_id'];
        $subject_id_db = $subject_data['subject_id']; // Use the ID fetched from DB, not from POST directly

        $stmt_insert_test = mysqli_prepare($conn, "INSERT INTO tests (test_name, test_type, duration_minutes, num_questions_to_display, board_id, class_id, subject_id, is_active, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_insert_test, "ssiiiiiii",
            $test_name, $test_type, $duration_minutes, $num_questions_to_display, $board_id, $class_id, $subject_id_db, $is_active, $admin_id);

        if (mysqli_stmt_execute($stmt_insert_test)) {
            $new_test_id = mysqli_insert_id($conn);
            $success = true;

            // Insert selected questions into test_questions table
            foreach ($selected_questions_array as $q_id) {
                $q_id = (int)$q_id; // Ensure it's an integer
                $stmt_insert_test_q = mysqli_prepare($conn, "INSERT INTO test_questions (test_id, question_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt_insert_test_q, "ii", $new_test_id, $q_id);
                if (!mysqli_stmt_execute($stmt_insert_test_q)) {
                    $message = '<div class="message error">Error linking question ' . $q_id . ' to test: ' . mysqli_error($conn) . '</div>';
                    $success = false;
                    break;
                }
                mysqli_stmt_close($stmt_insert_test_q);
            }

            if ($success) {
                // Insert into history table
                $stmt_history = mysqli_prepare($conn, "INSERT INTO history (table_name, record_id, action_type, user_id, new_data) VALUES (?, ?, ?, ?, ?)");
                $table_name = 'tests';
                $action_type = 'create';
                $new_data = json_encode([
                    'test_name' => $test_name, 'test_type' => $test_type,
                    'duration_minutes' => $duration_minutes, 'num_questions_to_display' => $num_questions_to_display,
                    'board_id' => $board_id, 'class_id' => $class_id, 'subject_id' => $subject_id_db,
                    'is_active' => $is_active, 'selected_questions_count' => count($selected_questions_array)
                ]);
                mysqli_stmt_bind_param($stmt_history, "sisss", $table_name, $new_test_id, $action_type, $admin_id, $new_data);
                mysqli_stmt_execute($stmt_history);
                mysqli_stmt_close($stmt_history);

                // Redirect to tests list with success message
                $_SESSION['success_message'] = "Subject Test '" . htmlspecialchars($test_name) . "' added successfully for " . htmlspecialchars($subject_data['subject_name']) . "!";
                header("Location: list.php"); // Redirect to general tests list
                exit();

            } else {
                // If any part of the process failed, clean up partially created test/links
                mysqli_query($conn, "DELETE FROM tests WHERE test_id = $new_test_id");
                mysqli_query($conn, "DELETE FROM test_questions WHERE test_id = $new_test_id");
                $message = '<div class="message error">An error occurred during test creation. Please correct the issues and try again.</div>';
            }
            mysqli_stmt_close($stmt_insert_test);
        } else {
            $message = '<div class="message error">Error adding test: ' . mysqli_error($conn) . '</div>';
        }
    }
}
?>

        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Tests</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">Add Subject-wise Test</p>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="list.php">Subjects</a></li>
                        <li class="breadcrumb-item active">Add Subject Test</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Test for Subject: "<?php echo htmlspecialchars($subject_data['subject_name']); ?>"</h5>
                                <p class="text-muted">Board: <?php echo htmlspecialchars($subject_data['board_name']); ?>, Class: <?php echo htmlspecialchars($subject_data['class_name']); ?></p>
                                <?php echo $message; ?>
                                <form action="" method="POST">
                                    <input type="hidden" name="subject_id_hidden" value="<?php echo htmlspecialchars($subject_data['subject_id']); ?>">
                                    <input type="hidden" name="selected_questions_csv" id="selected_questions_csv" value="<?php echo htmlspecialchars($_POST['selected_questions_csv'] ?? ''); ?>">

                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="test_name">Test Name</label>
                                        <div class="col-md-6">
                                            <input class="form-control" id="test_name" name="test_name" placeholder="e.g., Algebra Mid-term Test" type="text"
                                                   value="<?php echo htmlspecialchars($_POST['test_name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="duration_minutes">Duration (Minutes)</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="duration_minutes" name="duration_minutes" placeholder="e.g., 60" type="number" min="1"
                                                   value="<?php echo htmlspecialchars($_POST['duration_minutes'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="num_questions_to_display">Questions to Display</label>
                                        <div class="col-md-3">
                                            <input class="form-control" id="num_questions_to_display" name="num_questions_to_display" placeholder="e.g., 20" type="number" min="1"
                                                   value="<?php echo htmlspecialchars($_POST['num_questions_to_display'] ?? ''); ?>" required>
                                            <small>Total selected: <span id="total_selected_questions_count">0</span></small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label">Test Type</label>
                                        <div class="col-md-6">
                                            <select class="form-control" id="test_type_selection" name="test_type_selection" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['test_type_selection'] ?? 'academic_subject'); ?>">
                                                <option value="academic_subject" <?php echo (isset($_POST['test_type_selection']) && $_POST['test_type_selection'] === 'academic_subject') ? 'selected' : ''; ?>>Academic - Subject Wise</option>
                                                </select>
                                            <input type="hidden" name="test_type" value="academic_subject"> </div>
                                    </div>

                                    <div class="form-group row mr-t-30">
                                        <label class="col-md-3 col-form-label">Select Questions:</label>
                                        <div class="col-md-9">
                                            <button type="button" class="btn btn-primary btn-rounded" data-toggle="modal" data-target="#questionsModal" id="openQuestionsModalBtn">
                                                Select Questions <span id="selected_q_count_display" class="badge badge-light ml-1">0</span>
                                            </button>
                                            <small class="col-md-12 text-muted">Click to open question selection for this subject.</small>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="is_active">Status</label>
                                        <div class="col-md-1.5">
                                            <input type="checkbox" id="is_active" name="is_active" value="1"
                                                <?php echo (($_POST['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>> Active
                                        </div>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Create Test</button>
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
    <div class="modal fade" id="questionsModal" tabindex="-1" role="dialog" aria-labelledby="questionsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="questionsModalLabel">Select Questions for Test</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <input type="text" class="form-control" id="modalQuestionSearch" placeholder="Search questions...">
                    </div>
                    <div id="modal_questions_list" style="max-height: 400px; overflow-y: auto; border: 1px solid #eee; padding: 10px;">
                        <p class="text-muted">Loading questions...</p>
                    </div>
                    <nav aria-label="Question Pagination" class="mt-3">
                        <ul class="pagination justify-content-center" id="question_pagination">
                            </ul>
                    </nav>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveSelectedQuestionsBtn">Save Selection</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure setupDependentDropdown function is defined in assets/js/script.js
    // Call for Board -> Class -> Subject -> Chapter dependencies (if used for other test types or context)
    // No dependent dropdowns for this form's main inputs, but keeping for reference if future forms use them.

    const openQuestionsModalBtn = document.getElementById('openQuestionsModalBtn');
    const questionsModal = $('#questionsModal'); // Using jQuery for Bootstrap modal
    const modalQuestionsList = document.getElementById('modal_questions_list');
    const modalQuestionSearch = document.getElementById('modalQuestionSearch');
    const questionPagination = document.getElementById('question_pagination');
    const saveSelectedQuestionsBtn = document.getElementById('saveSelectedQuestionsBtn');
    const selectedQuestionsCsvInput = document.getElementById('selected_questions_csv');
    const totalSelectedQuestionsCountSpan = document.getElementById('total_selected_questions_count');
    const selectedQCountDisplayBadge = document.getElementById('selected_q_count_display');

    const subjectId = <?php echo json_encode($subject_data['subject_id']); ?>; // Get subject ID from PHP
    const questionsPerPage = 10; // Number of questions per page in modal
    let currentModalPage = 1;
    let currentSearchTerm = '';
    let selectedQuestionsMap = new Map(); // Use a Map to store selected questions globally {id: text}

    // Initialize selectedQuestionsMap from hidden input on page load
    if (selectedQuestionsCsvInput.value) {
        selectedQuestionsCsvInput.value.split(',').forEach(id => {
            if (id) selectedQuestionsMap.set(parseInt(id), ''); // Store ID, text will be fetched when modal loads
        });
        updateSelectedCountDisplay();
    }


    // Function to load questions into the modal
    function loadQuestionsForModal(page, searchTerm) {
        modalQuestionsList.innerHTML = '<p class="text-info">Loading questions...</p>';
        const params = {
            type: 'subject', // Always subject-wise for this form
            subject_id: subjectId,
            page: page,
            limit: questionsPerPage,
            search: searchTerm
        };

        fetch('get_questions_by_scope.php?' + new URLSearchParams(params))
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    modalQuestionsList.innerHTML = ''; // Clear previous questions

                    if (data.questions.length > 0) {
                        data.questions.forEach(q => {
                            const questionDiv = document.createElement('div');
                            questionDiv.className = 'form-check mb-1';
                            const isChecked = selectedQuestionsMap.has(q.question_id); // Check against global map
                            questionDiv.innerHTML = `
                                <input class="form-check-input" type="checkbox" id="modal_q_${q.question_id}" value="${q.question_id}" ${isChecked ? 'checked' : ''}>
                                <label class="form-check-label" for="modal_q_${q.question_id}">${q.question_text.substring(0, 150)}...</label>
                            `;
                            modalQuestionsList.appendChild(questionDiv);

                            // Attach event listener for checkbox changes within modal
                            const checkbox = questionDiv.querySelector('input');
                            checkbox.addEventListener('change', function() {
                                if (this.checked) {
                                    selectedQuestionsMap.set(parseInt(this.value), this.nextElementSibling.textContent);
                                } else {
                                    selectedQuestionsMap.delete(parseInt(this.value));
                                }
                                updateSelectedCountDisplay(); // Update badge in modal footer/header (optional)
                            });
                        });
                    } else {
                        modalQuestionsList.innerHTML = '<p class="text-muted">No questions found for this subject.</p>';
                    }
                    setupPagination(data.total_questions, page); // Setup pagination links
                    updateSelectedCountDisplay(); // Update badge on modal open
                } else {
                    modalQuestionsList.innerHTML = `<p class="text-danger">Error loading questions: ${data.message}</p>`;
                    console.error('Error from get_questions_by_scope.php:', data.message);
                }
            })
            .catch(error => {
                modalQuestionsList.innerHTML = `<p class="text-danger">Network error: Could not load questions.</p>`;
                console.error('Fetch error:', error);
            });
    }

    // Function to setup pagination links
    function setupPagination(totalQuestions, currentPage) {
        questionPagination.innerHTML = '';
        const totalPages = Math.ceil(totalQuestions / questionsPerPage);

        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#" aria-label="Previous"><span aria-hidden="true">&laquo;</span></a>`;
        questionPagination.appendChild(prevLi);
        if (currentPage > 1) {
            prevLi.querySelector('a').addEventListener('click', (e) => { e.preventDefault(); loadQuestionsForModal(currentPage - 1, currentSearchTerm); });
        }

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            const pageLi = document.createElement('li');
            pageLi.className = `page-item ${i === currentPage ? 'active' : ''}`;
            pageLi.innerHTML = `<a class="page-link" href="#">${i}</a>`;
            pageLi.querySelector('a').addEventListener('click', (e) => { e.preventDefault(); loadQuestionsForModal(i, currentSearchTerm); });
            questionPagination.appendChild(pageLi);
        }

        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#" aria-label="Next"><span aria-hidden="true">&raquo;</span></a>`;
        questionPagination.appendChild(nextLi);
        if (currentPage < totalPages) {
            nextLi.querySelector('a').addEventListener('click', (e) => { e.preventDefault(); loadQuestionsForModal(currentPage + 1, currentSearchTerm); });
        }
    }

    // Function to update the display of selected questions count
    function updateSelectedCountDisplay() {
        totalSelectedQuestionsCountSpan.textContent = selectedQuestionsMap.size;
        selectedQCountDisplayBadge.textContent = selectedQuestionsMap.size;
    }

    // Event listener for opening the modal
    if (openQuestionsModalBtn) {
        openQuestionsModalBtn.addEventListener('click', function() {
            currentModalPage = 1;
            currentSearchTerm = modalQuestionSearch.value; // Get initial search term when modal opens
            loadQuestionsForModal(currentModalPage, currentSearchTerm);
        });
    }

    // Event listener for search input in modal (debounce for performance)
    let searchTimeout;
    if (modalQuestionSearch) {
        modalQuestionSearch.addEventListener('keyup', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearchTerm = this.value;
                loadQuestionsForModal(1, currentSearchTerm); // Reset to first page on new search
            }, 300); // 300ms debounce
        });
    }

    // Event listener for saving selection from modal
    if (saveSelectedQuestionsBtn) {
        saveSelectedQuestionsBtn.addEventListener('click', function() {
            // Convert Map keys (question IDs) to a comma-separated string
            const selectedIds = Array.from(selectedQuestionsMap.keys()).join(',');
            selectedQuestionsCsvInput.value = selectedIds; // Update the hidden input in the main form
            questionsModal.modal('hide'); // Hide the modal
            updateSelectedCountDisplay(); // Update main page display
        });
    }

    // Initial display update on page load
    updateSelectedCountDisplay();
});
</script>