<?php
// admin/manage-open-test-questions.php
include 'includes/db.php';
include 'includes/auth.php';

if (!isAdmin()) {
    header("Location: index.php");
    exit();
}

$test_id = $_GET['test_id'] ?? null;
if (!$test_id) {
    $_SESSION['error_message'] = "No test specified.";
    header("Location: open-test-list.php");
    exit();
}

// Handle Question Delete Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['question_id'])) {
    $question_id_to_delete = (int)$_GET['question_id'];
    $stmt_delete = $conn->prepare("DELETE FROM open_test_questions WHERE ot_question_id = ? AND open_test_id = ?");
    $stmt_delete->bind_param("ii", $question_id_to_delete, $test_id);
    if ($stmt_delete->execute()) $_SESSION['success_message'] = "Question deleted successfully.";
    else $_SESSION['error_message'] = "Error deleting question.";
    header("Location: manage-open-test-questions.php?test_id=" . $test_id);
    exit();
}

// Fetch test details
$stmt = $conn->prepare("SELECT test_title FROM open_tests WHERE open_test_id = ?");
$stmt->bind_param("i", $test_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    $_SESSION['error_message'] = "Test not found.";
    header("Location: open-test-list.php");
    exit();
}
$test = $result->fetch_assoc();
$test_title = $test['test_title'];

// Fetch questions for this test
$stmt_q = $conn->prepare("SELECT * FROM open_test_questions WHERE open_test_id = ? ORDER BY ot_question_id ASC");
$stmt_q->bind_param("i", $test_id);
$stmt_q->execute();
$questions = $stmt_q->get_result()->fetch_all(MYSQLI_ASSOC);

include 'header.php';
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Manage Questions</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">For Test: <?php echo htmlspecialchars($test_title); ?></p>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-heading clearfix">
                        <h5>Questions for "<?php echo htmlspecialchars($test_title); ?>"</h5>
                        <div class="pull-right">
                            <button class="btn btn-primary btn-sm btn-rounded" id="addNewQuestionBtn">Add New Question</button>
                            <a href="open-test-list.php" class="btn btn-secondary btn-sm btn-rounded">Back to Tests</a>
                        </div>
                    </div>
                    <div class="widget-body clearfix">
                        <div id="ajax-message"></div>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Question Text</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($questions)): ?>
                                    <?php foreach ($questions as $q): ?>
                                    <tr>
                                        <td><?php echo $q['ot_question_id']; ?></td>
                                        <td><?php echo htmlspecialchars($q['question_text']); ?></td>
                                        <td><?php echo ucwords(str_replace('_', ' ', $q['question_type'])); ?></td>
                                        <td>
                                            <button class="btn btn-primary btn-sm edit-btn" data-id="<?php echo $q['ot_question_id']; ?>" title="Edit Question"><i class="feather feather-edit"></i></button>
                                            <a href="manage-open-test-questions.php?test_id=<?php echo $test_id; ?>&action=delete&question_id=<?php echo $q['ot_question_id']; ?>" 
                                               class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?');" title="Delete Question"><i class="feather feather-trash-2"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center">No questions added yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="questionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="questionForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Question</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="modal-ajax-message"></div>
                    <input type="hidden" name="open_test_id" value="<?php echo $test_id; ?>">
                    <input type="hidden" name="ot_question_id" id="ot_question_id">
                    
                    <div class="form-group">
                        <label>Question Text</label>
                        <textarea name="question_text" id="question_text" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Question Type</label>
                        <select name="question_type" id="question_type_select" class="form-control" required>
                            <option value="">Select a Type</option>
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="fill_in_the_blanks">Fill in the Blanks</option>
                            <option value="true_false">True/False</option>
                        </select>
                    </div>

                    <div id="options_container" style="display: none;">
                        <label>Options</label>
                        <?php for ($i = 0; $i < 4; $i++): ?>
                        <div class="input-group mb-3">
                            <div class="input-group-prepend"><div class="input-group-text"><input type="radio" name="correct_option" value="<?php echo $i; ?>"></div></div>
                            <input type="text" name="options[]" class="form-control" placeholder="Option <?php echo $i + 1; ?>">
                        </div>
                        <?php endfor; ?>
                    </div>

                    <div id="true_false_container" style="display: none;">
                        <label>Correct Answer</label>
                        <div class="form-check"><input class="form-check-input" type="radio" name="correct_option_tf" value="true" id="tf_true"><label class="form-check-label" for="tf_true">True</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="correct_option_tf" value="false" id="tf_false"><label class="form-check-label" for="tf_false">False</label></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    function resetForm() {
        $('#questionForm')[0].reset();
        $('#modal-ajax-message').html('');
        $('#options_container').hide();
        $('#true_false_container').hide();
        $('#ot_question_id').val('');
        $('#modalTitle').text('Add New Question');
        $('#saveBtn').text('Save Question');
    }

    $('#addNewQuestionBtn').on('click', function() {
        resetForm();
        $('#questionModal').modal('show');
    });

    $('.edit-btn').on('click', function() {
        resetForm();
        const questionId = $(this).data('id');
        
        $.ajax({
            type: 'GET',
            url: 'ajax-get-ot-question-details.php',
            data: { question_id: questionId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    const q = response.data;
                    $('#ot_question_id').val(q.ot_question_id);
                    $('#question_text').val(q.question_text);
                    $('#question_type_select').val(q.question_type).trigger('change');

                    if (q.question_type === 'multiple_choice' || q.question_type === 'fill_in_the_blanks') {
                        q.options.forEach((opt, index) => {
                            $('input[name="options[]"]').eq(index).val(opt.option_text);
                            if (opt.is_correct == 1) {
                                $('input[name="correct_option"]').eq(index).prop('checked', true);
                            }
                        });
                    } else if (q.question_type === 'true_false') {
                        const correctVal = q.options.find(opt => opt.is_correct == 1).option_text.toLowerCase();
                        $('input[name="correct_option_tf"][value="' + correctVal + '"]').prop('checked', true);
                    }

                    $('#modalTitle').text('Edit Question');
                    $('#saveBtn').text('Save Changes');
                    $('#questionModal').modal('show');
                } else {
                    alert(response.message);
                }
            }
        });
    });

    $('#question_type_select').on('change', function() {
        const type = $(this).val();
        $('#options_container').hide();
        $('#true_false_container').hide();
        if (type === 'multiple_choice' || type === 'fill_in_the_blanks') {
            $('#options_container').show();
        } else if (type === 'true_false') {
            $('#true_false_container').show();
        }
    });

    $('#questionForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        
        $.ajax({
            type: 'POST',
            url: 'ajax-add-ot-question.php',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#questionModal').modal('hide');
                    $('#ajax-message').html('<div class="alert alert-success">' + response.message + '</div>');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    $('#modal-ajax-message').html('<div class="alert alert-danger">' + response.message + '</div>');
                }
            },
            error: function() {
                $('#modal-ajax-message').html('<div class="alert alert-danger">An unknown error occurred.</div>');
            }
        });
    });

    $('#questionModal').on('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>