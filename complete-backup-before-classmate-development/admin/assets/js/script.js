// assets/js/script.js

document.addEventListener('DOMContentLoaded', function() {
    // --- Dependent Dropdown Logic ---
    // This function handles filtering options in one dropdown based on another.
    // It's used for Class -> Subject -> Chapter selections in admin forms.
    // Also used for student profile board/class selection.

    function setupDependentDropdown(primarySelectId, secondarySelectId, dataAttributeName) {
        const primarySelect = document.getElementById(primarySelectId);
        const secondarySelect = document.getElementById(secondarySelectId);

        if (!primarySelect || !secondarySelect) {
            // console.warn(`Dependent dropdowns not found for ${primarySelectId} and ${secondarySelectId}.`);
            return; // Exit if elements don't exist on the current page
        }

        // Store all original options of the secondary select
        const allSecondaryOptions = Array.from(secondarySelect.options);
        // Remove the default "Select..." option from the stored array to prevent duplication
        const filterableOptions = allSecondaryOptions.filter(option => option.value !== "");

        function filterSecondaryOptions() {
            const selectedPrimaryId = primarySelect.value;
            // Clear current options, but keep the initial "Select..." option
            secondarySelect.innerHTML = '<option value="">Select ' + secondarySelect.previousElementSibling.textContent.replace(':', '') + '</option>';

            filterableOptions.forEach(option => {
                const associatedId = option.dataset[dataAttributeName];
                if (selectedPrimaryId === "" || associatedId === selectedPrimaryId) {
                    secondarySelect.appendChild(option.cloneNode(true)); // Add a clone back
                }
            });

            // Re-select the previously chosen option if it's still available
            // This relies on PHP setting a 'data-previous-value' on the select element
            const previousValue = secondarySelect.dataset.previousValue;
            if (previousValue && secondarySelect.querySelector(`option[value="${previousValue}"]`)) {
                secondarySelect.value = previousValue;
            } else {
                secondarySelect.value = ""; // Reset if previous value is not valid for new selection
            }
        }

        primarySelect.addEventListener('change', filterSecondaryOptions);

        // Initial filter on page load (important if primary select has a default value or value from POST)
        filterSecondaryOptions();
    }

    // Call this function for all dependent dropdowns you set up
    // For student/admin add/edit:
    setupDependentDropdown('academic_board', 'class', 'boardId');
    // You would add more here as you build out other sections:
    // setupDependentDropdown('class', 'subject', 'classId');
    // setupDependentDropdown('subject', 'chapter', 'subjectId');


    // --- Test Countdown Timer Logic (for frontend student test page) ---
    const timerDisplay = document.getElementById('testTimer');
    if (timerDisplay) {
        let timeLeft = parseInt(timerDisplay.dataset.durationMinutes) * 60; // Get duration from data attribute

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
        }

        function updateTimer() {
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                timerDisplay.textContent = "Time's Up!";
                // Optionally auto-submit the form
                const testForm = document.getElementById('testForm'); // Assuming your test form has this ID
                if (testForm) {
                    alert("Time's up! Your test will be submitted automatically.");
                    testForm.submit();
                }
                return;
            }
            timerDisplay.textContent = formatTime(timeLeft);
            timeLeft--;
        }

        const timerInterval = setInterval(updateTimer, 1000); // Update every second
        updateTimer(); // Initial call to display time immediately
    }

    // --- General Form Submission Enhancements ---
    // Prevent double submission of forms
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const submitButtons = form.querySelectorAll('button[type="submit"]');
            submitButtons.forEach(button => {
                button.disabled = true;
                button.textContent = 'Submitting...'; // Or add a spinner
            });
        });
    });
});