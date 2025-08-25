// js/student-test.js
$(document).ready(function() {
    let timerInterval;
    let testSubmitted = false;
    let currentAttemptId = null;

    // --- Function to display questions ---
    function renderQuestions() {
        const container = $('#questionsContainer');
        container.empty();
        questions.forEach((q, index) => {
            let optionsHtml = '';
            if (q.options && q.options.length > 0) {
                q.options.forEach(opt => {
                    optionsHtml += `
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="answers[${q.question_id}]" id="option_${opt.option_id}" value="${opt.option_id}" required>
                            <label class="form-check-label" for="option_${opt.option_id}">${opt.option_text}</label>
                        </div>
                    `;
                });
            }
            const questionHtml = `
                <div class="card mb-3">
                    <div class="card-body">
                        <p class="font-weight-bold">${index + 1}. ${q.question}</p>
                        ${optionsHtml}
                    </div>
                </div>
            `;
            container.append(questionHtml);
        });
    }

    // --- Function to start the timer ---
    function startTimer(duration) {
        let timer = duration * 60;
        timerInterval = setInterval(function() {
            let minutes = parseInt(timer / 60, 10);
            let seconds = parseInt(timer % 60, 10);
            minutes = minutes < 10 ? "0" + minutes : minutes;
            seconds = seconds < 10 ? "0" + seconds : seconds;
            $('#timer').text("Time Left: " + minutes + ":" + seconds);
            if (--timer < 0) {
                clearInterval(timerInterval);
                if (!testSubmitted) {
                    $('#testForm').submit(); // Auto-submit when time is up
                }
            }
        }, 1000);
    }

    // --- Event Handlers ---

    $('#startBtn').on('click', function() {
        $('#startScreen').hide();
        $('#test-area').show();
        renderQuestions();
        startTimer(durationMinutes);
    });

    $('#testForm').on('submit', function(e) {
        e.preventDefault();
        if (testSubmitted) return;
        testSubmitted = true;
        clearInterval(timerInterval);
        
        const formData = $(this).serialize() + '&test_id=' + testId + '&subject_id=' + subjectId;
        
        $('#test-area').html('<h3 class="text-center my-5">Submitting and calculating results... <i class="fa fa-spinner fa-spin"></i></h3>');

        $.ajax({
            url: 'submit-test-ajax.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    currentAttemptId = response.attempt_id;
                    displayResults(response);
                } else {
                    $('#test-area').html(`<h3 class="text-center text-danger">Error: ${response.message}</h3>`);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                $('#test-area').html('<h3 class="text-center text-danger">An error occurred while submitting your test. Please contact support.</h3><p class="text-center text-muted"><small>Error: ' + textStatus + '</small></p>');
            }
        });
    });

    $(document).on('click', '#viewDetailsBtn', function() {
        $('#detailsModalBody').html('<p class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading details...</p>');
        $('#detailsModal').modal('show');

        $.ajax({
            url: 'get_detailed_answers.php',
            type: 'GET',
            data: { attempt_id: currentAttemptId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    renderDetailedAnswers(response.answers);
                } else {
                    $('#detailsModalBody').html(`<p class="text-danger">${response.message}</p>`);
                }
            },
            error: function() {
                 $('#detailsModalBody').html(`<p class="text-danger">Could not load detailed answers.</p>`);
            }
        });
    });

    // --- Helper function to display the results card ---
    function displayResults(data) {
        const percentage = data.total_questions > 0 ? Math.round((data.score / data.total_questions) * 100) : 0;
        let progressBarClass = 'bg-danger';
        if (percentage >= 75) progressBarClass = 'bg-success';
        else if (percentage >= 40) progressBarClass = 'bg-warning';

        const resultsHtml = `
            <div class="text-center">
                <h2 class="mb-3">Test Results</h2>
                <h4 class="mb-4">Your Score: ${data.score} out of ${data.total_questions}</h4>
                
                <div class="progress" style="height: 25px; font-size: 1rem;">
                    <div class="progress-bar ${progressBarClass}" role="progressbar" style="width: ${percentage}%;" aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="100">${percentage}%</div>
                </div>

                <div class="row justify-content-center mt-4">
                    <div class="col-4 col-md-2">
                        <p class="font-weight-bold text-success mb-0 h4">${data.correct_answers}</p>
                        <small class="text-muted">Correct</small>
                    </div>
                    <div class="col-4 col-md-2">
                        <p class="font-weight-bold text-danger mb-0 h4">${data.incorrect_answers}</p>
                        <small class="text-muted">Incorrect</small>
                    </div>
                    <div class="col-4 col-md-2">
                        <p class="font-weight-bold text-warning mb-0 h4">${data.unanswered}</p>
                        <small class="text-muted">Unanswered</small>
                    </div>
                </div>

                <hr>
                <div class="mt-4">
                    <button id="viewDetailsBtn" class="btn btn-info">View Detailed Answers</button>
                    <a href="view-subject-tests.php?subject_id=${data.subject_id}" class="btn btn-primary">Attempt Another Test</a>
                    <a href="index-student.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
        `;
        $('#resultContainer').html(resultsHtml).show();
        $('#test-area').hide();
    }

    // MONU: FINAL FIX - This function now uses the corrected JSON keys from the server
    // to render the detailed answers modal, fixing the "N/A" issue.
    function renderDetailedAnswers(answers) {
        let detailsHtml = '';
        if (!answers || answers.length === 0) {
            $('#detailsModalBody').html('<p>No detailed answers could be loaded for this attempt.</p>');
            return;
        }

        answers.forEach((answer, index) => {
            const resultClass = answer.is_correct == 1 ? 'bg-success-light' : 'bg-danger-light';
            const userAnswerText = answer.user_answer_text || '<em>Not Answered</em>';
            
            // FIX: Using correct keys from the AJAX response ('correct_answer_text' and 'detailed_explanation').
            const correctAnswerText = answer.correct_answer_text || 'N/A';
            const explanationText = answer.detailed_explanation || '';

            let incorrectAnswerHtml = '';
            if (answer.is_correct != 1) {
                incorrectAnswerHtml = `<p class="mb-1"><strong>Correct Answer:</strong> <span class="text-success">${correctAnswerText}</span></p>`;
            }

            let explanationHtml = '';
            if (explanationText) {
                explanationHtml = `<hr class="my-2"><p class="mb-0 small"><strong>Explanation:</strong> ${explanationText}</p>`;
            }

            detailsHtml += `
                <div class="mb-3 p-3 rounded ${resultClass}">
                    <p class="font-weight-bold">${index + 1}. ${answer.question_text}</p>
                    <p class="mb-1"><strong>Your Answer:</strong> <span class="${answer.is_correct == 1 ? 'text-success' : 'text-danger'}">${userAnswerText}</span></p>
                    ${incorrectAnswerHtml}
                    ${explanationHtml}
                </div>
            `;
        });
        $('#detailsModalBody').html(detailsHtml);
    }
});