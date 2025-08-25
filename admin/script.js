// assets/js/script.js

document.addEventListener('DOMContentLoaded', function() {
    console.log('script.js: DOMContentLoaded fired. Initializing scripts.');

    // --- Dependent Dropdown Logic ---
    // This function handles filtering options in one dropdown based on another.
    // It's used for Academic Board -> Class -> Subject -> Chapter selections in admin forms.
    function setupDependentDropdown(primarySelectId, secondarySelectId, dataAttributeName) {
        const primarySelect = document.getElementById(primarySelectId);
        const secondarySelect = document.getElementById(secondarySelectId);

        // Check if both dropdowns exist on the current page before setting up
        if (!primarySelect || !secondarySelect) {
            // console.warn(`Dependent dropdowns not found for primary: ${primarySelectId}, secondary: ${secondarySelectId}. Skipping setup.`);
            return; // Exit if elements don't exist
        }

        // Store all original options of the secondary select
        const allSecondaryOptions = Array.from(secondarySelect.options);
        // Filter out the default "Select..." option from the stored array to prevent duplication issues
        const filterableOptions = allSecondaryOptions.filter(option => option.value !== "");

        function filterSecondaryOptions() {
            const selectedPrimaryId = primarySelect.value;
            console.log(`script.js: Filtering ${secondarySelectId} based on ${primarySelectId} selection: ${selectedPrimaryId}`);

            // Preserve the default/placeholder option
            const defaultOption = secondarySelect.querySelector('option[value=""]');
            secondarySelect.innerHTML = ''; // Clear current options

            if (defaultOption) {
                secondarySelect.appendChild(defaultOption.cloneNode(true));
            } else {
                // Fallback if no default option defined in HTML, create one
                secondarySelect.innerHTML = `<option value="">Select ${secondarySelect.previousElementSibling ? secondarySelect.previousElementSibling.textContent.replace(':', '').trim() : 'Option'}</option>`;
            }

            // Append only relevant options
            filterableOptions.forEach(option => {
                const associatedId = option.dataset[dataAttributeName];
                if (selectedPrimaryId === "" || associatedId === selectedPrimaryId) {
                    secondarySelect.appendChild(option.cloneNode(true));
                }
            });

            // Re-select the previously chosen option if it's still available (e.g., after POST or for edit forms)
            const previousValue = secondarySelect.dataset.previousValue;
            if (previousValue && secondarySelect.querySelector(`option[value="${previousValue}"]`)) {
                secondarySelect.value = previousValue;
                console.log(`script.js: Reselected previous value for ${secondarySelectId}: ${previousValue}`);
            } else {
                secondarySelect.value = ""; // Reset if previous value is not valid for new selection
            }

            // Crucial: Dispatch change event on the secondary dropdown.
            // This makes sure the next level of dependent dropdowns also updates its options.
            secondarySelect.dispatchEvent(new Event('change'));
            console.log(`script.js: Dispatched change event on ${secondarySelectId}.`);
        }

        // Attach event listener to the primary dropdown
        primarySelect.addEventListener('change', filterSecondaryOptions);

        // Initial filter on page load (important if primary select has a default value or value from POST)
        // This ensures the correct options are visible when the page first loads.
        filterSecondaryOptions();
        console.log(`script.js: Initial filter completed for ${secondarySelectId}.`);
    }

    // --- Calls for Dependent Dropdowns ---
    // These calls ensure cascading filters work on relevant admin pages (e.g., add/edit question, chapter, subject, class)
    setupDependentDropdown('board_id', 'class_id', 'boardId');     // Board -> Class
    setupDependentDropdown('class_id', 'subject_id', 'classId');   // Class -> Subject
    setupDependentDropdown('subject_id', 'chapter_id', 'subjectId'); // Subject -> Chapter
    setupDependentDropdown('chapter_id', 'question_id', 'chapterId'); // Chapter -> Question (e.g., for detailed answers/notes if implemented this way)


    // --- Conditional Question Type Options Display ---
    // This function will now be centralized here and called from relevant pages.
    function toggleQuestionTypeOptions() {
        const questionTypeSelect = document.getElementById('question_type');
        const mcOptionsDiv = document.getElementById('multiple_choice_options');
        const fibOptionsDiv = document.getElementById('fill_in_the_blanks_options');
        const tfOptionsDiv = document.getElementById('true_false_options');

        // Check if all necessary elements exist on the current page before proceeding
        if (!questionTypeSelect || !mcOptionsDiv || !fibOptionsDiv || !tfOptionsDiv) {
            // console.warn('Not all question type option elements found. Skipping conditional display setup.');
            return;
        }

        const selectedType = questionTypeSelect.value;
        console.log(`script.js: Question type selected: ${selectedType}`);

        // Hide all option sections initially
        mcOptionsDiv.style.display = 'none';
        fibOptionsDiv.style.display = 'none';
        tfOptionsDiv.style.display = 'none';

        // Show the relevant section based on selection
        if (selectedType === 'multiple_choice') {
            mcOptionsDiv.style.display = 'flex'; // Use flex for row-based layout
        } else if (selectedType === 'fill_in_the_blanks') {
            fibOptionsDiv.style.display = 'flex'; // Use flex for row-based layout
        } else if (selectedType === 'true_false') {
            tfOptionsDiv.style.display = 'flex'; // Use flex for row-based layout
        }
    }

    // Attach event listener for when the question type dropdown changes
    const questionTypeSelectElement = document.getElementById('question_type');
    if (questionTypeSelectElement) {
        questionTypeSelectElement.addEventListener('change', toggleQuestionTypeOptions);
        // Initial call to set correct section visibility on page load (e.g., after POST)
        toggleQuestionTypeOptions();
        console.log('script.js: Question type conditional display setup completed.');
    }


    // --- Test Countdown Timer Logic (for frontend student test page - placeholder) ---
    const timerDisplay = document.getElementById('testTimer');
    if (timerDisplay) {
        let timeLeft = parseInt(timerDisplay.dataset.durationMinutes) * 60;

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
        }

        const timerInterval = setInterval(updateTimer, 1000); // Update every second
        function updateTimer() {
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                timerDisplay.textContent = "Time's Up!";
                const testForm = document.getElementById('testForm');
                if (testForm) {
                    alert("Time's up! Your test will be submitted automatically.");
                    testForm.submit();
                }
                return;
            }
            timerDisplay.textContent = formatTime(timeLeft);
            timeLeft--;
        }
        updateTimer(); // Initial call to display time immediately
        console.log('script.js: Test timer setup completed.');
    }

    // --- General Form Submission Enhancements ---
    // Prevent double submission of forms by disabling submit buttons
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(event) {
            console.log('script.js: Form submission event fired!');
            // Optional: Basic client-side validation check before disabling
            // if (!form.checkValidity()) {
            //     console.log('Form is not valid. Not preventing double submission yet.');
            //     return; // Do not disable if form is not valid for HTML5 validation
            // }

            const submitButtons = form.querySelectorAll('button[type="submit"]');
            submitButtons.forEach(button => {
                button.disabled = true;
                button.textContent = 'Submitting...'; // Change text to indicate submission
            });
        });
    });
    console.log('script.js: Form submission enhancement setup completed.');
});