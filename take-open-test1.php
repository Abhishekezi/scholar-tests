<?php
// take-open-test1.php (Updated with Student Lookup Feature)

include 'admin/includes/db.php';

// --- PHP Data Fetching Logic (Unchanged) ---
// ... (The PHP code to fetch test and question details is the same as the previous version)
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
$open_test_id = isset($_GET['test_id']) ? (int)$_GET['test_id'] : 0; 
$creator_id = isset($_GET['creator_id']) ? (int)$_GET['creator_id'] : 0; 
if ($open_test_id === 0 || $creator_id === 0) { die("Invalid test link."); }
$sql = "SELECT ot.test_title, ot.description, otq.ot_question_id, otq.question_text, oto.ot_option_id, oto.option_text FROM open_tests ot JOIN open_test_questions otq ON ot.open_test_id = otq.open_test_id LEFT JOIN open_test_options oto ON otq.ot_question_id = oto.ot_question_id WHERE ot.open_test_id = ? AND ot.is_active = 1 ORDER BY otq.ot_question_id, oto.ot_option_id;";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $open_test_id);
$stmt->execute();
$result = $stmt->get_result();
$test_details = [];
$questions_raw = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if (empty($test_details)) { $test_details = [ 'name' => htmlspecialchars($row['test_title']), 'description' => htmlspecialchars($row['description'])]; }
        $qid = $row['ot_question_id'];
        if (!isset($questions_raw[$qid])) { $questions_raw[$qid] = [ 'question' => htmlspecialchars($row['question_text']), 'options' => [] ]; }
        if ($row['ot_option_id']) { $questions_raw[$qid]['options'][] = [ 'id' => $row['ot_option_id'], 'text' => htmlspecialchars($row['option_text']) ]; }
    }
}
$questions_for_js = [];
foreach ($questions_raw as $qid => $q) {
    if (!empty($q['options'])) { $questions_for_js[] = [ 'id' => $qid, 'question' => $q['question'], 'options' => $q['options'] ]; }
}
if(empty($test_details)) { $test_details = ['name' => 'Test Not Found', 'description' => 'This test could not be found or has no questions.']; }
$test_details['total_questions'] = count($questions_for_js);
$questions_json = json_encode($questions_for_js);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $test_details['name']; ?> | Scholar Test</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* Your existing CSS is fine. Omitted for brevity. */
        :root { --primary-color: #3498db; --secondary-color: #2980b9; --success-color: #2ecc71; --danger-color: #e74c3c; } body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; background-color: #f5f5f5; margin: 0; padding: 0; } .container { max-width: 1000px; margin: 0 auto; padding: 20px; } header { background-color: var(--primary-color); color: white; padding: 15px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 30px; text-align: center; } .test-container { background-color: white; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); padding: 25px; margin-bottom: 30px; } .question { margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #eee; } .question:last-child { border-bottom: none; } .question-text { font-weight: 600; margin-bottom: 15px; font-size: 1.1rem; } .options { margin-left: 20px; } .option { margin-bottom: 10px; display: flex; align-items: center; } .option input { margin-right: 10px; } .submit-btn, .start-btn, .lookup-btn { background-color: var(--primary-color); color: white; border: none; padding: 12px 25px; font-size: 1.1rem; border-radius: 5px; cursor: pointer; transition: background-color 0.3s; display: block; margin: 20px auto; } .submit-btn:hover, .start-btn:hover, .lookup-btn:hover { background-color: var(--secondary-color); } .result-container { display: none; background-color: white; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); padding: 30px; text-align: center; } .score { font-size: 2.5rem; font-weight: bold; } .start-screen { text-align: center; background-color: white; padding: 40px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); } .start-screen h2 { color: var(--primary-color); margin-bottom: 20px; } .start-screen input { display: block; margin: 10px auto; padding: 10px; width: 80%; max-width: 300px; border: 1px solid #ccc; border-radius: 4px; } .spinner { border: 4px solid #f3f3f3; border-top: 4px solid var(--primary-color); border-radius: 50%; width: 30px; height: 30px; animation: spin 1s linear infinite; margin: 20px auto; display: none; } @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <header><h1><?php echo $test_details['name']; ?></h1></header>
    
    <div class="container">
        <div class="start-screen" id="startScreen">
            <h2><?php echo $test_details['name']; ?></h2>
            <p><?php echo $test_details['description']; ?></p>
            <p>This test contains <?php echo $test_details['total_questions']; ?> questions.</p>
            <hr>

            <div id="mobileLookupScreen">
                <p>Please enter your mobile number to begin.</p>
                <form id="mobileLookupForm">
                    <input type="tel" id="lookupMobile" placeholder="10-Digit Mobile Number" required pattern="[0-9]{10}">
                    <button type="submit" class="lookup-btn">Proceed</button>
                </form>
                <div class="spinner" id="lookupSpinner"></div>
            </div>

            <div id="welcomeScreen" style="display:none;">
                <h3 id="welcomeName"></h3>
                <p>Welcome back! Click the button below to start your test.</p>
                <button class="start-btn">Start Test</button>
            </div>

            <div id="registrationScreen" style="display:none;">
                <p>We couldn't find an account with that number. Please provide your details to continue.</p>
                <form id="registrationForm">
                    <input type="text" id="regName" placeholder="Full Name" required>
                    <input type="email" id="regEmail" placeholder="Email Address" required>
                    <input type="text" id="regMobile" readonly> <input type="text" id="regClass" placeholder="Your Class (e.g., 12th)">
                    <input type="text" id="regCity" placeholder="Your City">
                    <button type="submit" class="start-btn">Start Test</button>
                </form>
            </div>
        </div>
        
        <form id="testForm" style="display:none;">
            <div class="test-container" id="questionsContainer"></div>
            <button type="submit" class="submit-btn">Submit Test</button>
        </form>
        
        <div class="result-container" id="resultContainer">
            <h2 class="result-title">Test Submitted!</h2>
            <div id="result-content">Loading results...</div>
        </div>

        <input type="hidden" id="final_registered_user_id">
        <input type="hidden" id="final_student_name">
        <input type="hidden" id="final_student_email">
        <input type="hidden" id="final_mobile_number">
        <input type="hidden" id="final_student_class">
        <input type="hidden" id="final_student_city">
    </div>

    <script>
    $(document).ready(function() {
        const questions = <?php echo $questions_json; ?>;
        const testId = <?php echo $open_test_id; ?>;
        const creatorId = <?php echo $creator_id; ?>;

        // --- 1. LOGIC FOR MOBILE LOOKUP ---
        $('#mobileLookupForm').on('submit', function(e) {
            e.preventDefault();
            const mobileNumber = $('#lookupMobile').val();
            $('#lookupSpinner').show();

            $.ajax({
                url: 'check-student1.php',
                type: 'POST',
                data: { mobile_number: mobileNumber },
                success: function(response) {
                    $('#lookupSpinner').hide();
                    $('#mobileLookupScreen').hide();

                    if (response.status === 'found') {
                        // Student exists: Show welcome screen
                        $('#welcomeName').text('Welcome, ' + response.student.name + '!');
                        // Store their data
                        $('#final_registered_user_id').val(response.student.id);
                        $('#final_student_name').val(response.student.name);
                        $('#final_student_email').val(response.student.email);
                        $('#final_mobile_number').val(mobileNumber);
                        $('#welcomeScreen').fadeIn();
                    } else {
                        // Student does not exist: Show registration form
                        $('#regMobile').val(mobileNumber); // Pre-fill mobile number
                        $('#final_mobile_number').val(mobileNumber); // Store for submission
                        $('#registrationScreen').fadeIn();
                    }
                },
                error: function() {
                    $('#lookupSpinner').hide();
                    alert('An error occurred. Please try again.');
                }
            });
        });

        // --- 2. LOGIC TO START THE TEST ---
        // This is triggered by buttons in Welcome OR Registration screens
        $('#welcomeScreen .start-btn, #registrationForm').on('submit', function(e) {
            e.preventDefault();
            
            // If it's the registration form, capture the new details
            if ($(this).attr('id') === 'registrationForm') {
                $('#final_student_name').val($('#regName').val());
                $('#final_student_email').val($('#regEmail').val());
                $('#final_student_class').val($('#regClass').val());
                $('#final_student_city').val($('#regCity').val());
            }

            // Hide the start screen and show the test
            $('#startScreen').fadeOut(function() {
                $('#testForm').css('display', 'block').fadeIn();
            });
        });

        // --- 3. RENDER THE QUESTIONS ---
        const questionsContainer = $('#questionsContainer');
        questions.forEach((q, index) => {
            let inputName = `answers[${q.id}]`; 
            const optionsHtml = q.options.map(opt => `
                <div class="option">
                    <input type="radio" name="${inputName}" value="${opt.id}" required>
                    <label>${opt.text}</label>
                </div>`).join('');
            const questionHtml = `<div class="question"><div class="question-text">${index + 1}. ${q.question}</div><div class="options">${optionsHtml}</div></div>`;
            questionsContainer.append(questionHtml);
        });

        // --- 4. HANDLE FINAL TEST SUBMISSION ---
        $('#testForm').on('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            // Append all the student data we stored earlier
            formData.append('test_id', testId);
            formData.append('creator_id', creatorId);
            formData.append('registered_user_id', $('#final_registered_user_id').val());
            formData.append('student_name', $('#final_student_name').val());
            formData.append('student_email', $('#final_student_email').val());
            formData.append('mobile_number', $('#final_mobile_number').val());
            formData.append('student_class', $('#final_student_class').val());
            formData.append('student_city', $('#final_student_city').val());

            $('#testForm').hide();
            $('#resultContainer').fadeIn();

            $.ajax({
                url: 'submit-open-test1.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.status === 'success') {
                        const resultHtml = `<div class="score">Score: ${response.score} / ${response.total_questions}</div><h3>Remark: ${response.remark}</h3><p>Your test has been submitted successfully. Thank you!</p>`;
                        $('#resultContainer').html(resultHtml);
                    } else {
                        $('#resultContainer').html(`<p style="color:red;">Error: ${response.message || 'Could not submit test.'}</p>`);
                    }
                },
                error: function() {
                    $('#resultContainer').html('<p style="color:red;">An unexpected error occurred. Please try again.</p>');
                }
            });
        });
    });
    </script>
</body>
</html>