 <?php  
 include 'header1.php'; 
 include 'sidebar.php'; 
 ?>
               <!-- /.site-sidebar -->
        <main class="main-wrapper clearfix">
            <!-- Page Title Area -->
            <div class="row page-title clearfix">
               <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Dashboard</h6>
                    <p class="page-title-description mr-0 d-none d-md-inline-block">statistics, charts and events</p>
                </div>
                <!-- /.page-title-left -->
                <div class="page-title-right d-none d-sm-inline-flex">
					
				    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item active">Home</li>
                    </ol>
					
                </div>
				
                <!-- /.page-title-right -->
            </div>
            <!-- /.page-title -->
            <!-- =================================== -->
            <!-- Different data widgets ============ -->
            <!-- =================================== -->
			<hr>
			<div class="container">
			<div class="container header-content">
					<h1>Class 7 Math Practice Test</h1>
					<div class="timer-container" id="timerContainer" style="display: none;">
					<span class="timer-icon">⏱️</span>
					<span id="timer">30:00</span>
					</div>
					</div>
        <div class="start-screen" id="startScreen">
            <h2>Math Practice Test</h2>
            <p>This test contains 25 questions (20 multiple-choice and 5 fill-in-the-blank) with a time limit of 30 minutes.</p>
            <p>All questions are mandatory. The timer will start when you click the "Start Test" button.</p>
            <button class="start-btn" id="startBtn">Start Test</button>
        </div>
        
        <div class="progress-bar" id="progressBar">
            <div class="progress" id="progress"></div>
        </div>
        
        <form id="testForm">
            <div class="test-container" id="questionsContainer">
                <!-- Questions will be inserted here by JavaScript -->
            </div>
            
            <button type="submit" class="submit-btn">Submit Test</button>
        </form>
        
        <div class="result-container" id="resultContainer">
            <h2 class="result-title">Test Results</h2>
            <div class="score">Your Score: <span id="finalScore">0</span>/25</div>
            <div>Correct Answers: <span class="correct-answers" id="correctCount">0</span></div>
            <div>Wrong Answers: <span class="wrong-answers" id="wrongCount">0</span></div>
            <div id="percentageScore" style="margin-top: 15px; font-size: 1.2rem;"></div>
            <button class="view-detail-btn" id="viewDetailBtn">View Detailed Solutions</button>
        </div>
        
        <div class="detail-container" id="detailContainer">
            <h2 style="text-align: center; color: var(--primary-color); margin-bottom: 20px;">Detailed Solutions</h2>
            <div id="detailedQuestions">
                <!-- Detailed solutions will be inserted here -->
            </div>
            <a class="back-to-results" id="backToResults">← Back to Results</a>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Sample questions for Class 7 Math with solutions
            const questions = [
                {
                    type: 'mcq',
                    question: 'What is the value of 5 × (10 - 3)?',
                    options: ['35', '25', '15', '50'],
                    answer: '35',
                    solution: 'First solve the parentheses: 10 - 3 = 7. Then multiply by 5: 5 × 7 = 35.'
                },
                {
                    type: 'mcq',
                    question: 'Which of the following is a prime number?',
                    options: ['9', '15', '21', '17'],
                    answer: '17',
                    solution: 'A prime number has exactly two distinct factors: 1 and itself. 17 is only divisible by 1 and 17, while the other options have more factors (9:1,3,9; 15:1,3,5,15; 21:1,3,7,21).'
                },
                {
                    type: 'mcq',
                    question: 'What is the square root of 144?',
                    options: ['11', '12', '13', '14'],
                    answer: '12',
                    solution: '12 × 12 = 144, so √144 = 12.'
                },
                {
                    type: 'mcq',
                    question: 'If a triangle has angles of 45°, 45°, and 90°, what type of triangle is it?',
                    options: ['Equilateral', 'Isosceles', 'Scalene', 'Right-angled'],
                    answer: 'Isosceles',
                    solution: 'An isosceles triangle has two equal angles (45° and 45°) and two equal sides. It is also right-angled, but the most specific classification is isosceles.'
                },
                {
                    type: 'mcq',
                    question: 'What is the sum of the angles in a quadrilateral?',
                    options: ['180°', '270°', '360°', '450°'],
                    answer: '360°',
                    solution: 'The sum of interior angles in any quadrilateral is always 360°. You can divide it into two triangles (each 180°) to verify this.'
                },
                {
                    type: 'mcq',
                    question: 'Which of these fractions is equivalent to 3/4?',
                    options: ['6/8', '5/8', '9/16', '2/3'],
                    answer: '6/8',
                    solution: 'When we simplify 6/8 by dividing numerator and denominator by 2, we get 3/4.'
                },
                {
                    type: 'mcq',
                    question: 'What is the next number in the sequence: 2, 4, 8, 16, ___?',
                    options: ['24', '32', '30', '20'],
                    answer: '32',
                    solution: 'This is a geometric sequence where each term is multiplied by 2: 2×2=4, 4×2=8, 8×2=16, so next is 16×2=32.'
                },
                {
                    type: 'mcq',
                    question: 'If x + 7 = 15, what is the value of x?',
                    options: ['7', '8', '9', '10'],
                    answer: '8',
                    solution: 'Subtract 7 from both sides: x + 7 - 7 = 15 - 7 → x = 8.'
                },
                {
                    type: 'mcq',
                    question: 'What is the area of a rectangle with length 8 cm and width 5 cm?',
                    options: ['13 cm²', '26 cm²', '40 cm²', '45 cm²'],
                    answer: '40 cm²',
                    solution: 'Area of rectangle = length × width = 8 cm × 5 cm = 40 cm².'
                },
                {
                    type: 'mcq',
                    question: 'How many millimeters are in 1 meter?',
                    options: ['100', '500', '1000', '10000'],
                    answer: '1000',
                    solution: 'The metric system prefix "milli-" means one-thousandth (1/1000), so 1 meter = 1000 millimeters.'
                },
                {
                    type: 'fill',
                    question: 'The sum of the angles in a triangle is _____ degrees.',
                    answer: '180',
                    solution: 'The sum of interior angles in any triangle is always 180°. This is a fundamental property of triangles.'
                },
                {
                    type: 'fill',
                    question: 'The perimeter of a square with side length 5 cm is _____ cm.',
                    answer: '20',
                    solution: 'Perimeter of a square = 4 × side length = 4 × 5 cm = 20 cm.'
                },
                {
                    type: 'fill',
                    question: 'The decimal equivalent of 3/4 is _____.',
                    answer: '0.75',
                    solution: 'Divide numerator by denominator: 3 ÷ 4 = 0.75.'
                },
                {
                    type: 'fill',
                    question: 'The value of π (pi) correct to two decimal places is _____.',
                    answer: '3.14',
                    solution: 'π is approximately 3.141592653..., so rounded to two decimal places it becomes 3.14.'
                },
                {
                    type: 'fill',
                    question: 'A number that has exactly two different factors is called a _____ number.',
                    answer: 'prime',
                    solution: 'A prime number is a natural number greater than 1 that has no positive divisors other than 1 and itself.'
                },
                {
                    type: 'mcq',
                    question: 'What is 25% of 80?',
                    options: ['15', '20', '25', '30'],
                    answer: '20',
                    solution: '25% means 25/100 = 1/4. So 25% of 80 = (1/4) × 80 = 20.'
                },
                {
                    type: 'mcq',
                    question: 'Which of these is not a perfect square?',
                    options: ['16', '25', '30', '36'],
                    answer: '30',
                    solution: 'Perfect squares are numbers that are squares of integers: 16=4², 25=5², 36=6². 30 is not a perfect square.'
                },
                {
                    type: 'mcq',
                    question: 'What is the median of the numbers 4, 8, 6, 5, 3?',
                    options: ['4', '5', '6', '8'],
                    answer: '5',
                    solution: 'First arrange in order: 3,4,5,6,8. The median is the middle number, which is 5.'
                },
                {
                    type: 'mcq',
                    question: 'Which of these is the smallest number?',
                    options: ['0.5', '0.05', '0.005', '0.0005'],
                    answer: '0.0005',
                    solution: 'Compare digit by digit after decimal: 0.0005 has the most zeros after decimal, making it the smallest.'
                },
                {
                    type: 'mcq',
                    question: 'What is the value of 3² + 4²?',
                    options: ['7', '12', '25', '49'],
                    answer: '25',
                    solution: '3² = 9 and 4² = 16. So 9 + 16 = 25.'
                },
                {
                    type: 'fill',
                    question: 'The lowest common multiple (LCM) of 4 and 6 is _____.',
                    answer: '12',
                    solution: 'Multiples of 4: 4,8,12,16,... Multiples of 6: 6,12,18,... The smallest common multiple is 12.'
                },
                {
                    type: 'fill',
                    question: 'The highest common factor (HCF) of 12 and 18 is _____.',
                    answer: '6',
                    solution: 'Factors of 12: 1,2,3,4,6,12. Factors of 18: 1,2,3,6,9,18. The highest common factor is 6.'
                },
                {
                    type: 'fill',
                    question: 'The place value of 7 in the number 5732 is _____.',
                    answer: '700',
                    solution: 'In 5732, 7 is in the hundreds place, so its place value is 7 × 100 = 700.'
                },
                {
                    type: 'fill',
                    question: 'The Roman numeral for 50 is _____.',
                    answer: 'L',
                    solution: 'In Roman numerals: L = 50, V = 5, X = 10, C = 100, D = 500, M = 1000.'
                },
                {
                    type: 'fill',
                    question: 'The sum of the first 10 natural numbers is _____.',
                    answer: '55',
                    solution: '1+2+3+4+5+6+7+8+9+10 = 55. You can also use the formula n(n+1)/2 = 10×11/2 = 55.'
                }
            ];

            // Shuffle questions and select 25
            const shuffledQuestions = questions.sort(() => 0.5 - Math.random()).slice(0, 25);
            
            // Display questions
            const questionsContainer = $('#questionsContainer');
            shuffledQuestions.forEach((q, index) => {
                let questionHtml = '';
                
                if (q.type === 'mcq') {
                    questionHtml = `
                        <div class="question" data-question-id="${index}" data-type="mcq" data-answer="${q.answer}">
                            <div class="question-text">${index + 1}. ${q.question}</div>
                            <div class="options">
                                ${q.options.map((opt, optIndex) => `
                                    <div class="option">
                                        <input type="radio" id="q${index}_opt${optIndex}" name="q${index}" value="${opt}" required>
                                        <label for="q${index}_opt${optIndex}">${opt}</label>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    `;
                } else if (q.type === 'fill') {
                    questionHtml = `
                        <div class="question" data-question-id="${index}" data-type="fill" data-answer="${q.answer.toLowerCase()}">
                            <div class="question-text">${index + 1}. ${q.question}</div>
                            <div class="fill-blank">
                                <label>Answer:</label>
                                <input type="text" name="q${index}" required>
                            </div>
                        </div>
                    `;
                }
                
                questionsContainer.append(questionHtml);
            });

            // Timer functionality
            let timeLeft = 30 * 60; // 30 minutes in seconds
            const timer = $('#timer');
            let timerInterval;
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timer.text(`${minutes}:${seconds < 10 ? '0' : ''}${seconds}`);
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    submitTest();
                } else {
                    timeLeft--;
                    
                    // Update progress bar
                    const progress = ((30 * 60 - timeLeft) / (30 * 60)) * 100;
                    $('#progress').css('width', `${progress}%`);
                }
            }
            
            // Start test button
            $('#startBtn').on('click', function() {
                $(this).prop('disabled', true);
                $('#startScreen').fadeOut(function() {
                    $('#progressBar').fadeIn();
                    $('#timerContainer').fadeIn();
                    $('#questionsContainer').fadeIn();
                    $('#testForm .submit-btn').fadeIn();
                    
                    // Start the timer
                    timerInterval = setInterval(updateTimer, 1000);
                    updateTimer(); // Initial call
                });
            });
            
            // Form submission
            $('#testForm').on('submit', function(e) {
                e.preventDefault();
                submitTest();
            });
            
            // View detail button
            $('#viewDetailBtn').on('click', function() {
                $('#resultContainer').hide();
                $('#detailContainer').fadeIn();
                $('html, body').animate({
                    scrollTop: $('#detailContainer').offset().top - 20
                }, 500);
            });
            
            // Back to results button
            $('#backToResults').on('click', function() {
                $('#detailContainer').hide();
                $('#resultContainer').fadeIn();
                $('html, body').animate({
                    scrollTop: $('#resultContainer').offset().top - 20
                }, 500);
            });
            
            function submitTest() {
                clearInterval(timerInterval);
                
                let correctCount = 0;
                const totalQuestions = shuffledQuestions.length;
                const userAnswers = [];
                
                $('.question').each(function() {
                    const questionId = $(this).data('question-id');
                    const questionType = $(this).data('type');
                    const correctAnswer = $(this).data('answer');
                    let userAnswer;
                    
                    if (questionType === 'mcq') {
                        userAnswer = $(`input[name="q${questionId}"]:checked`).val();
                    } else if (questionType === 'fill') {
                        userAnswer = $(`input[name="q${questionId}"]`).val().trim().toLowerCase();
                    }
                    
                    const isCorrect = userAnswer === correctAnswer;
                    if (isCorrect) {
                        correctCount++;
                    }
                    
                    userAnswers.push({
                        questionId,
                        question: shuffledQuestions[questionId].question,
                        type: questionType,
                        userAnswer: userAnswer || 'Not answered',
                        correctAnswer,
                        isCorrect,
                        solution: shuffledQuestions[questionId].solution
                    });
                });
                
                const wrongCount = totalQuestions - correctCount;
                const percentage = Math.round((correctCount / totalQuestions) * 100);
                
                $('#finalScore').text(correctCount);
                $('#correctCount').text(correctCount);
                $('#wrongCount').text(wrongCount);
                $('#percentageScore').text(`You scored ${percentage}%`);
                
                // Display detailed solutions
                const detailedQuestions = $('#detailedQuestions');
                detailedQuestions.empty();
                
                userAnswers.forEach((answer, index) => {
                    const detailHtml = `
                        <div class="detail-question ${answer.isCorrect ? 'correct' : 'incorrect'}">
                            <div class="question-text">${index + 1}. ${answer.question}</div>
                            ${answer.type === 'mcq' ? 
                                `<div class="options">
                                    ${shuffledQuestions[answer.questionId].options.map(opt => 
                                        `<div class="option">${opt}</div>`
                                    ).join('')}
                                </div>` : ''
                            }
                            <div class="user-answer">Your answer: ${answer.userAnswer}</div>
                            <div class="correct-answer">Correct answer: ${answer.correctAnswer}</div>
                            <div class="solution">Solution: ${answer.solution}</div>
                        </div>
                    `;
                    detailedQuestions.append(detailHtml);
                });
                
                $('#testForm').hide();
                $('#resultContainer').fadeIn();
                
                // Scroll to results
                $('html, body').animate({
                    scrollTop: $('#resultContainer').offset().top - 20
                }, 500);
                
                // Clear saved data
                localStorage.removeItem('mathTestAnswers');
                localStorage.removeItem('mathTestTimeLeft');
            }
            
            // Auto-save answers (every 10 seconds)
            setInterval(function() {
                // Only save if test has started
                if ($('#questionsContainer').is(':visible')) {
                    const answers = {};
                    $('.question').each(function() {
                        const questionId = $(this).data('question-id');
                        const questionType = $(this).data('type');
                        
                        if (questionType === 'mcq') {
                            const selected = $(`input[name="q${questionId}"]:checked`);
                            if (selected.length > 0) {
                                answers[`q${questionId}`] = selected.val();
                            }
                        } else if (questionType === 'fill') {
                            answers[`q${questionId}`] = $(`input[name="q${questionId}"]`).val();
                        }
                    });
                    
                    localStorage.setItem('mathTestAnswers', JSON.stringify(answers));
                    localStorage.setItem('mathTestTimeLeft', timeLeft);
                }
            }, 10000);
            
            // Load saved answers if available
            const savedAnswers = localStorage.getItem('mathTestAnswers');
            const savedTime = localStorage.getItem('mathTestTimeLeft');
            
            if (savedAnswers && savedTime) {
                const answers = JSON.parse(savedAnswers);
                timeLeft = parseInt(savedTime) || timeLeft;
                
                // Show resume option
                $('#startScreen p:last').after('<p class="resume-notice">You have a test in progress. Click "Start Test" to resume.</p>');
                
                // When starting, load the saved answers
                $('#startBtn').on('click', function() {
                    for (const question in answers) {
                        const questionId = question.substring(1);
                        const questionType = $(`.question[data-question-id="${questionId}"]`).data('type');
                        
                        if (questionType === 'mcq') {
                            $(`input[name="${question}"][value="${answers[question]}"]`).prop('checked', true);
                        } else if (questionType === 'fill') {
                            $(`input[name="${question}"]`).val(answers[question]);
                        }
                    }
                });
            }
            
            // Clear saved data when leaving the page (except when submitting)
            window.onbeforeunload = function() {
                if ($('#resultContainer').is(':hidden')) {
                    return 'You have a test in progress. Are you sure you want to leave?';
                }
            };
        });
    </script>
                 
              
        </main>
        <!-- /.main-wrappper -->
        <!-- RIGHT SIDEBAR -->
        
        <!-- CHAT PANEL -->
        
        <!-- /.chat-panel -->
    </div>
    <!-- /.content-wrapper -->
    <!-- FOOTER -->
  <?php  include 'footer.php'; ?>