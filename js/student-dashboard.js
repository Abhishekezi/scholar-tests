$(document).ready(function() {
    
    // --- MY CLASSMATES WIDGET ---

    // Handler for "Add Classmate" modal using MOBILE
    $('#sendRequestBtn').on('click', function() {
        var mobileNumber = $('#recipient_mobile').val();
        var messageDiv = $('#addClassmateMessage');
        var sendBtn = $(this);
        
        if (mobileNumber.trim() === '' || !/^\d{10}$/.test(mobileNumber.trim())) {
            messageDiv.html('<div class="alert alert-danger p-2">Please enter a valid 10-digit mobile number.</div>');
            return;
        }

        sendBtn.prop('disabled', true).text('Sending...');
        $.ajax({
            url: 'api_send_request.php',
            type: 'POST',
            data: { recipient_mobile: mobileNumber },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    messageDiv.html('<div class="alert alert-success p-2">' + response.message + '</div>');
                    setTimeout(() => { $('#addClassmateModal').modal('hide'); location.reload(); }, 2500);
                } else {
                    messageDiv.html('<div class="alert alert-danger p-2">' + (response.message || 'An unknown error occurred.') + '</div>');
                }
            },
            error: function() { messageDiv.html('<div class="alert alert-danger p-2">A network error occurred.</div>'); },
            complete: function() { setTimeout(() => { sendBtn.prop('disabled', false).text('Send Request'); }, 2000); }
        });
    });

    // Handler for Accept/Decline request buttons
    $('.handle-request-btn').on('click', function() {
        var button = $(this);
        var requestId = button.data('request-id');
        var action = button.data('action');
        var requestItem = $('#request-' + requestId);
        requestItem.find('.handle-request-btn').prop('disabled', true);
        $.ajax({
            url: 'api_handle_request.php',
            type: 'POST',
            data: { request_id: requestId, action: action },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    requestItem.fadeOut(500, function() { location.reload(); });
                } else {
                    alert('Error: ' + response.message);
                    requestItem.find('.handle-request-btn').prop('disabled', false);
                }
            },
            error: function() {
                alert('A network error occurred.');
                requestItem.find('.handle-request-btn').prop('disabled', false);
            }
        });
    });

    // --- VIEW TESTS MODAL ---
    $('#testsModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); 
        var subjectId = button.data('subject-id');
        var subjectName = button.data('subject-name');
        
        var modal = $(this);
        modal.find('.modal-title').text('Available Tests for ' + subjectName);
        var modalBody = modal.find('#testsModalBody');
        modalBody.html('<p>Loading tests...</p>');

        $.ajax({
            url: 'api_get_subject_tests.php',
            type: 'GET',
            data: { subject_id: subjectId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success' && response.tests.length > 0) {
                    let testsHtml = '<div class="list-group">';
                    response.tests.forEach(function(test) {
                        testsHtml += `<a href="start-test.php?test_id=${test.test_id}" class="list-group-item list-group-item-action">${test.test_name}</a>`;
                    });
                    testsHtml += '</div>';
                    modalBody.html(testsHtml);
                } else {
                    modalBody.html('<p class="text-muted">There are no active tests available for this subject right now.</p>');
                }
            },
            error: function() {
                modalBody.html('<p class="text-danger">Could not load tests. Please try again later.</p>');
            }
        });
    });

    // --- ACTIVITY FEED WIDGET ---
    function fetchActivityFeed() {
        $.ajax({
            url: 'api_get_classmate_activity.php',
            type: 'GET',
            dataType: 'json',
            success: function(activities) {
                const feedList = $('#activity-feed-list');
                feedList.empty();
                if (activities && activities.length > 0) {
                    activities.forEach(function(activity) {
                        let activityText = `<strong>${activity.name}</strong> was active.`;
                        if(activity.activity_type === 'practice_test') {
                            activityText = `<strong>${activity.name}</strong> started a practice test on <em>${activity.context_name}</em>.`;
                        } else if(activity.activity_type === 'view_notes') {
                             activityText = `<strong>${activity.name}</strong> viewed notes for <em>${activity.context_name}</em>.`;
                        }
                        feedList.append(`<li class="activity-item">${activityText}</li>`);
                    });
                } else {
                    feedList.html('<li>No recent activity from your classmates.</li>');
                }
            }
        });
    }

    // --- LEADERBOARD WIDGET ---
    function fetchLeaderboard() {
        $.ajax({
            url: 'api_get_leaderboard.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                const leaderboardBody = $('#classmate-leaderboard tbody');
                leaderboardBody.empty();
                if (data && data.length > 0) {
                    data.forEach(function(student, index) {
                        const row = `<tr>
                            <td>${index + 1}</td>
                            <td><a href="view_classmate.php?id=${student.user_id}">${student.name}</a></td>
                            <td>${student.tests_taken}</td>
                            <td>${student.average_score}%</td>
                        </tr>`;
                        leaderboardBody.append(row);
                    });
                } else {
                    leaderboardBody.html('<tr><td colspan="4">Add classmates to see the leaderboard.</td></tr>');
                }
            }
        });
    }
    
    // --- VOCABULARY BALLOONS ---
    function initializeVocabBurst() {
        const balloonImages = [
            'assets/img/balloons/balloon_blue.png',
            'assets/img/balloons/balloon_green.png',
            'assets/img/balloons/balloon_red.png',
            'assets/img/balloons/balloon_yellow.png',
            'assets/img/balloons/balloon_purple.png'
        ];

        $.ajax({
            url: 'api_get_daily_words.php',
            type: 'GET',
            dataType: 'json',
            success: function(words) {
                if (words && words.length > 0) {
                    const container = $('#vocab-burst-background');
                    words.forEach((word, index) => {
                        const randomImage = balloonImages[Math.floor(Math.random() * balloonImages.length)];
                        const $wordEl = $(`
                            <div class="vocab-word" data-word-id="${word.word_id}" 
                                 data-meaning="${word.meaning}" 
                                 data-sentence="${word.details_or_sentence || ''}">
                                <div class="word-text">${word.word}</div>
                            </div>
                        `);
                        
                        $wordEl.css('background-image', `url('${randomImage}')`);

                        const animDuration = Math.random() * 15 + 20;
                        const horizontalPos = Math.random() * 90;
                        const delay = Math.random() * 10;

                        $wordEl.css({
                            'left': `${horizontalPos}vw`,
                            'animation-duration': `${animDuration}s, 4s`,
                            'animation-delay': `${delay}s`
                        });
                        
                        container.append($wordEl);
                    });
                }
            },
            error: function() { console.error("Could not fetch daily words."); }
        });

        $('#vocab-burst-background').on('click', '.vocab-word', function() {
            const $wordEl = $(this);
            const wordId = $wordEl.data('word-id');
            const word = $wordEl.find('.word-text').text();
            const meaning = $wordEl.data('meaning');
            const sentence = $wordEl.data('sentence');

            let message = `Word: ${word}\n\nMeaning: ${meaning}`;
            if (sentence) { message += `\n\nExample: ${sentence}`; }
            alert(message);

            $.ajax({
                url: 'api_mark_word_viewed.php',
                type: 'POST',
                data: { word_id: wordId }
            });

            $wordEl.addClass('burst');
            setTimeout(() => { $wordEl.remove(); }, 500);
        });
    }

    // Initial fetch for dynamic widgets
    fetchActivityFeed();
    fetchLeaderboard();
    initializeVocabBurst();
}); // MONU: FIX - Removed the extra '}' from the end of the file