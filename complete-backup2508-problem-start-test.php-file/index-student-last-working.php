<?php
// student/index-student.php
// This is the student dashboard.

// 1. Start the session and include the database connection
session_start();
include 'includes/db.php';
// This include should contain the log_student_activity function if you created it
include 'includes/functions.php'; 
include 'includes/auth-student.php'; 

// Get the logged-in user's name from the session for the welcome message
$logged_in_username = $_SESSION['name'] ?? 'Student';
$student_id = $_SESSION['user_id'] ?? null;
$class_id_session = $_SESSION['class'] ?? null;

// MONU: START - Fetch Classmate Data
$pending_requests = [];
$current_classmates = [];

if ($student_id) {
    // Fetch pending requests for the logged-in student
    $sql_requests = "SELECT r.request_id, u.user_id, u.name, u.photo 
                     FROM classmate_requests r 
                     JOIN users u ON r.requester_user_id = u.user_id 
                     WHERE r.recipient_user_id = ? AND r.status = 'pending'";
    $stmt_requests = $conn->prepare($sql_requests);
    $stmt_requests->bind_param("i", $student_id);
    $stmt_requests->execute();
    $result_requests = $stmt_requests->get_result();
    while ($row = $result_requests->fetch_assoc()) {
        $pending_requests[] = $row;
    }
    $stmt_requests->close();

    // Fetch confirmed classmates
    $sql_classmates = "SELECT u.user_id, u.name, u.photo 
                       FROM classmates c
                       JOIN users u ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = u.user_id
                       WHERE ? IN (c.user1_id, c.user2_id)";
    $stmt_classmates = $conn->prepare($sql_classmates);
    $stmt_classmates->bind_param("ii", $student_id, $student_id);
    $stmt_classmates->execute();
    $result_classmates = $stmt_classmates->get_result();
    while ($row = $result_classmates->fetch_assoc()) {
        $current_classmates[] = $row;
    }
    $stmt_classmates->close();
}
// MONU: END - Fetch Classmate Data

// --- NEW: FETCH LATEST ACTIVITY ---
$last_activity = null;
if ($student_id) {
    $stmt_activity = mysqli_prepare($conn, "SELECT activity_type, context_name, activity_url FROM student_activity_log WHERE student_id = ? ORDER BY activity_timestamp DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_activity, "i", $student_id);
    mysqli_stmt_execute($stmt_activity);
    $result_activity = mysqli_stmt_get_result($stmt_activity);
    $last_activity = mysqli_fetch_assoc($result_activity);
    mysqli_stmt_close($stmt_activity);
}
// --- END NEW LOGIC ---

// Fetch the student's academic board and class names
$student_board_name = 'N/A';
$student_class_name = 'N/A';
if (isset($_SESSION['academic_board'])) {
    $stmt_board = mysqli_prepare($conn, "SELECT board_name FROM academic_boards WHERE board_id = ?");
    mysqli_stmt_bind_param($stmt_board, "i", $_SESSION['academic_board']);
    mysqli_stmt_execute($stmt_board);
    $result_board = mysqli_stmt_get_result($stmt_board);
    $board_row = mysqli_fetch_assoc($result_board);
    $student_board_name = $board_row['board_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_board);
}
if ($class_id_session) {
    $stmt_class = mysqli_prepare($conn, "SELECT class_name FROM classes WHERE class_id = ?");
    mysqli_stmt_bind_param($stmt_class, "i", $class_id_session);
    mysqli_stmt_execute($stmt_class);
    $result_class = mysqli_stmt_get_result($stmt_class);
    $class_row = mysqli_fetch_assoc($result_class);
    $student_class_name = $class_row['class_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_class);
}

// --- Fetch analytics data for the dashboard ---
$total_notes = 0;
if ($class_id_session) {
    $stmt_notes = mysqli_prepare($conn, "SELECT COUNT(cn.note_id) AS total_notes FROM chapter_notes cn LEFT JOIN chapters ch ON cn.chapter_id = ch.chapter_id LEFT JOIN subjects s ON ch.subject_id = s.subject_id WHERE s.class_id = ? AND cn.is_active = 1");
    if ($stmt_notes) {
        mysqli_stmt_bind_param($stmt_notes, "i", $class_id_session);
        mysqli_stmt_execute($stmt_notes);
        $notes_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_notes));
        $total_notes = $notes_data['total_notes'];
        mysqli_stmt_close($stmt_notes);
    }
}

$tests_given = 0;
if ($student_id) {
    $stmt_tests = mysqli_prepare($conn, "SELECT COUNT(*) AS total_tests FROM attempted_tests WHERE student_id = ?");
    if ($stmt_tests) {
        mysqli_stmt_bind_param($stmt_tests, "i", $student_id);
        mysqli_stmt_execute($stmt_tests);
        $tests_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tests));
        $tests_given = $tests_data['total_tests'];
        mysqli_stmt_close($stmt_tests);
    }
}

// --- REFINED LOGIC: OVERALL PROGRESS CALCULATION (RESTORED) ---
$overall_progress_percentage = 0;
$chapters_completed = 0;
if ($student_id && $class_id_session) {
    // 1. Get the TOTAL number of active chapters for the student's class
    $stmt_total_chapters = mysqli_prepare($conn, "SELECT COUNT(c.chapter_id) as total_chapters FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
    mysqli_stmt_bind_param($stmt_total_chapters, "i", $class_id_session);
    mysqli_stmt_execute($stmt_total_chapters);
    $total_chapters_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total_chapters))['total_chapters'] ?? 0;
    mysqli_stmt_close($stmt_total_chapters);

    if ($total_chapters_count > 0) {
        $chapter_weight = 100 / $total_chapters_count;
        $total_progress_contribution = 0;

        $stmt_all_chapters = mysqli_prepare($conn, "SELECT c.chapter_id FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
        mysqli_stmt_bind_param($stmt_all_chapters, "i", $class_id_session);
        mysqli_stmt_execute($stmt_all_chapters);
        $result_all_chapters = mysqli_stmt_get_result($stmt_all_chapters);
        
        while ($chapter = mysqli_fetch_assoc($result_all_chapters)) {
            $chapter_id = $chapter['chapter_id'];
            $stmt_total_q = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM questions WHERE chapter_id = ? AND is_active = 1");
            mysqli_stmt_bind_param($stmt_total_q, "i", $chapter_id);
            mysqli_stmt_execute($stmt_total_q);
            $total_questions = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total_q))['total'] ?? 0;
            mysqli_stmt_close($stmt_total_q);

            if ($total_questions > 0) {
                $stmt_correct_q = mysqli_prepare($conn, "SELECT COUNT(*) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                mysqli_stmt_bind_param($stmt_correct_q, "ii", $student_id, $chapter_id);
                mysqli_stmt_execute($stmt_correct_q);
                $correct_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_correct_q))['correct_count'] ?? 0;
                mysqli_stmt_close($stmt_correct_q);
                
                $chapter_progress_percentage = ($correct_count / $total_questions) * 100;
                $total_progress_contribution += $chapter_weight * ($chapter_progress_percentage / 100);

                if ($chapter_progress_percentage >= 100) {
                    $chapters_completed++;
                }
            }
        }
        mysqli_stmt_close($stmt_all_chapters);
        $overall_progress_percentage = $total_progress_contribution;
    }
}
// --- END PROGRESS CALCULATION ---

// --- NEW: Competitive Exams Box Data ---
$saved_exams_count = 0;
if ($student_id) {
    $stmt_comp_exams = mysqli_prepare($conn, "SELECT COUNT(*) AS total_saved FROM student_competitive_exams WHERE student_id = ?");
    if($stmt_comp_exams) {
        mysqli_stmt_bind_param($stmt_comp_exams, "i", $student_id);
        mysqli_stmt_execute($stmt_comp_exams);
        $saved_exams_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_comp_exams));
        $saved_exams_count = $saved_exams_data['total_saved'] ?? 0;
        mysqli_stmt_close($stmt_comp_exams);
    }
}
// --- END Competitive Exams Box Data ---

// --- Practice Box Data ---
$last_practice = null;
if ($student_id) {
    $stmt_last_practice = mysqli_prepare($conn, "SELECT spa.chapter_id, c.chapter_name FROM student_practice_attempts spa JOIN chapters c ON spa.chapter_id = c.chapter_id WHERE spa.student_id = ? ORDER BY spa.start_time DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_last_practice, "i", $student_id);
    mysqli_stmt_execute($stmt_last_practice);
    $result_last_practice = mysqli_stmt_get_result($stmt_last_practice);
    $last_practice = mysqli_fetch_assoc($result_last_practice);
    mysqli_stmt_close($stmt_last_practice);
}

// --- Test Box Data ---
$last_test = null;
if ($student_id) {
    $stmt_last_test = mysqli_prepare($conn, "SELECT at.test_id, t.test_name FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id WHERE at.student_id = ? ORDER BY at.start_time DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_last_test, "i", $student_id);
    mysqli_stmt_execute($stmt_last_test);
    $result_last_test = mysqli_stmt_get_result($stmt_last_test);
    $last_test = mysqli_fetch_assoc($result_last_test);
    mysqli_stmt_close($stmt_last_test);
}

$latest_test = null;
if ($class_id_session) {
    $stmt_latest_test = mysqli_prepare($conn, "SELECT test_id, test_name FROM tests WHERE class_id = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_latest_test, "i", $class_id_session);
    mysqli_stmt_execute($stmt_latest_test);
    $result_latest_test = mysqli_stmt_get_result($stmt_latest_test);
    $latest_test = mysqli_fetch_assoc($result_latest_test);
    mysqli_stmt_close($stmt_latest_test);
}


// Fetch subjects for the student's class
$subjects = [];
if ($class_id_session) {
    $stmt_subjects = mysqli_prepare($conn, "SELECT subject_id FROM subjects WHERE class_id = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt_subjects, "i", $class_id_session);
    mysqli_stmt_execute($stmt_subjects);
    $result_subjects = mysqli_stmt_get_result($stmt_subjects);
    while ($row = mysqli_fetch_assoc($result_subjects)) {
        $subjects[] = get_subject_stats($conn, $row['subject_id'], $student_id, $class_id_session);
    }
    mysqli_stmt_close($stmt_subjects);
}
// Include the header and sidebar
include_once __DIR__ . '/header1.php';
include_once __DIR__ . '/sidebar-student.php';
?>

<div id="vocab-burst-background"></div>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Dashboard</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block">Your statistics and progress</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <h5>Your Subjects</h5>
            <div class="row">
                <?php if (!empty($subjects)): ?>
                    <?php foreach ($subjects as $subject): ?>
                    <div class="col-md-6 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body">
                                <h5 class="box-title"><?php echo htmlspecialchars($subject['subject_name']); ?></h5>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <p class="mb-1">Chapters: <?php echo $subject['total_chapters']; ?></p>
                                        <p class="mb-1">Notes: <?php echo $subject['total_notes']; ?></p>
                                        <p class="mb-1">Videos: <?php echo $subject['total_videos']; ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="mb-1">Progress: <?php echo round($subject['progress']); ?>%</p>
                                        <p class="mb-1">Performance: <?php echo round($subject['performance']); ?>%</p>
                                    </div>
                                </div>
                                <a href="<?php echo htmlspecialchars($subject['continue_url']); ?>" class="btn btn-primary btn-sm mt-2">Continue</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <p>No subjects have been assigned to your class yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="widget-holder mt-4">
                <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Classmate Activity</h5>
                        <ul id="activity-feed-list" class="list-unstyled">
                            <li>Loading activity...</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="widget-holder widget-sm">
                <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">My Classmates</h5>
                        <div class="pending-requests">
                            <h6>Pending Requests</h6>
                            <?php if (!empty($pending_requests)): ?>
                                <?php foreach ($pending_requests as $request): ?>
                                    <div class="request-item mb-2" id="request-<?php echo $request['request_id']; ?>">
                                        <span><?php echo htmlspecialchars($request['name']); ?></span>
                                        <div class="float-right">
                                            <button class="btn btn-success btn-xs handle-request-btn" data-request-id="<?php echo $request['request_id']; ?>" data-action="accept">Accept</button>
                                            <button class="btn btn-danger btn-xs handle-request-btn" data-request-id="<?php echo $request['request_id']; ?>" data-action="decline">Decline</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted small mt-2">No new requests pending.</p>
                            <?php endif; ?>
                        </div>
                        <hr>
                        <div class="classmate-list">
                            <h6>Your Classmates</h6>
                            <?php if (!empty($current_classmates)): ?>
                                <?php foreach ($current_classmates as $classmate): ?>
                                    <p class="mb-1">
                                        <a href="view_classmate.php?id=<?php echo $classmate['user_id']; ?>"><?php echo htmlspecialchars($classmate['name']); ?></a>
                                    </p>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p id="no-classmates-msg">You haven't added any classmates yet.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-info btn-sm mt-3" data-toggle="modal" data-target="#addClassmateModal">
                            + Add New Classmate
                        </button>
                        <div id="classmate-leaderboard" class="mt-4">
                            <h6>Weekly Leaderboard</h6>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Classmate</th>
                                        <th>Tests</th>
                                        <th>Avg Score</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Overall Stats</h5>
                         <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">Overall Progress</p>
                                <span class="counter-title color-primary"><span class="counter"><?php echo round($overall_progress_percentage); ?></span>%</span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-trending-up bg-primary"></i></div>
                        </div>
                        <hr class="my-2">
                        <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">Chapters Completed</p>
                                <span class="counter-title color-pink"><span class="counter"><?php echo htmlspecialchars($chapters_completed); ?></span></span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-check-square bg-pink"></i></div>
                        </div>
                        <hr class="my-2">
                        <div class="counter-w-info media">
                            <div class="media-body">
                                <p class="text-muted mr-b-5">No. of Tests Given</p>
                                <span class="counter-title"><span class="counter"><?php echo htmlspecialchars($tests_given); ?></span></span>
                            </div>
                            <div class="pull-right align-self-center"><i class="list-icon feather feather-edit-2 bg-warning"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div> 
    </div> 
</main>

<div class="modal fade" id="addClassmateModal" tabindex="-1" role="dialog" aria-labelledby="addClassmateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addClassmateModalLabel">Add a Classmate</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="addClassmateForm">
                    <div class="form-group">
                        <label for="recipient_mobile">Enter your classmate's mobile number:</label>
                        <input type="text" class="form-control" id="recipient_mobile" name="recipient_mobile" placeholder="10-digit mobile number" required>
                    </div>
                    <div id="addClassmateMessage" class="mt-2"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="sendRequestBtn">Send Request</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="vocabModal" tabindex="-1" role="dialog" aria-labelledby="vocabModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="vocabModalLabel">Vocabulary Word</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6 class="text-muted">Meaning:</h6>
                <p class="modal-body-meaning"></p>
                <h6 class="text-muted mt-3">Example:</h6>
                <p class="modal-body-sentence"></p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    
    // (Existing JS for classmates, leaderboard, activity feed is unchanged and correct)
    
    // --- Function to Send a New Classmate Request ---
    $('#sendRequestBtn').on('click', function() {
        const mobileInput = $('#recipient_mobile');
        const messageDiv = $('#addClassmateMessage');
        const mobileNumber = mobileInput.val().trim();
        if (mobileNumber === '' || !/^\d{10}$/.test(mobileNumber)) {
            messageDiv.html('<div class="alert alert-danger">Please enter a valid 10-digit mobile number.</div>');
            return;
        }
        $.ajax({
            url: 'api_send_request.php', type: 'POST', data: { recipient_mobile: mobileNumber }, dataType: 'json',
            beforeSend: function() { $('#sendRequestBtn').prop('disabled', true).text('Sending...'); },
            success: function(response) {
                if (response.status === 'success') {
                    messageDiv.html('<div class="alert alert-success">' + response.message + '</div>');
                    setTimeout(function() { $('#addClassmateModal').modal('hide'); }, 2000);
                } else {
                    messageDiv.html('<div class="alert alert-danger">' + (response.message || 'An unknown error occurred.') + '</div>');
                }
            },
            error: function() { messageDiv.html('<div class="alert alert-danger">Error connecting to the server. Please try again.</div>'); },
            complete: function() { $('#sendRequestBtn').prop('disabled', false).text('Send Request');}
        });
    });
    $('#addClassmateModal').on('hidden.bs.modal', function () {
        $('#addClassmateMessage').html('');
        $('#recipient_mobile').val('');
    });
    $('.handle-request-btn').on('click', function() {
        const button = $(this);
        const requestId = button.data('request-id');
        const action = button.data('action');
        $.ajax({
            url: 'api_handle_request.php', type: 'POST', data: { request_id: requestId, action: action }, dataType: 'json',
            beforeSend: function() { $('#request-' + requestId).find('button').prop('disabled', true).text('...'); },
            success: function(response) {
                if (response.status === 'success') {
                    const requestItem = $('#request-' + requestId);
                    if (action === 'accept') {
                        const requesterName = requestItem.find('span').text();
                        $('#no-classmates-msg').remove();
                        $('.classmate-list').append('<p class="mb-1"><a href="view_classmate.php?id=' + requestId + '">' + requesterName + '</a></p>');
                        loadLeaderboard();
                    }
                    requestItem.fadeOut(500, function() { $(this).remove(); });
                } else {
                    alert('Error: ' + response.message);
                    $('#request-' + requestId).find('button[data-action="accept"]').text('Accept').prop('disabled', false);
                    $('#request-' + requestId).find('button[data-action="decline"]').text('Decline').prop('disabled', false);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $('#request-' + requestId).find('button').prop('disabled', false);
            }
        });
    });
    function loadLeaderboard() {
        $.ajax({
            url: 'api_get_leaderboard.php', type: 'GET', dataType: 'json',
            success: function(data) {
                const leaderboardBody = $('#classmate-leaderboard tbody');
                leaderboardBody.empty();
                if (data.length === 0) {
                    leaderboardBody.append('<tr><td colspan="4" class="text-center">No classmate data to show.</td></tr>');
                    return;
                }
                data.forEach((classmate, index) => {
                    const rank = index + 1;
                    const profileUrl = `view_classmate.php?id=${classmate.user_id}`;
                    const row = `<tr><td>${rank}</td><td><a href="${profileUrl}">${classmate.name}</a></td><td>${classmate.tests_taken}</td><td>${classmate.average_score}</td></tr>`;
                    leaderboardBody.append(row);
                });
            },
            error: function() { $('#classmate-leaderboard tbody').html('<tr><td colspan="4" class="text-center text-danger">Failed to load leaderboard.</td></tr>'); }
        });
    }
    function loadActivityFeed() {
        $.ajax({
            url: 'api_get_classmate_activity.php', type: 'GET', dataType: 'json',
            success: function(activities) {
                const feedList = $('#activity-feed-list');
                feedList.empty();
                if (activities.length === 0) {
                    feedList.append('<li class="text-muted">No recent activity from classmates.</li>');
                    return;
                }
                activities.forEach(activity => {
                    let activityText = '';
                    if (activity.activity_type === 'practice_test') {
                        activityText = `<strong>${activity.name}</strong> started a practice test on "${activity.context_name}".`;
                    } else if (activity.activity_type === 'view_notes') {
                        activityText = `<strong>${activity.name}</strong> is viewing notes for "${activity.context_name}".`;
                    } else {
                        activityText = `<strong>${activity.name}</strong> was active recently.`;
                    }
                    feedList.append(`<li class="mb-2">${activityText}</li>`);
                });
            }
        });
    }
    loadLeaderboard();
    loadActivityFeed();

    // MONU: START - Daily Vocab Burst Feature (Simplified and with robust error handling)
    console.log("Initializing Word of the Day feature...");
    $.ajax({
        url: 'api_get_daily_words.php',
        type: 'GET',
        dataType: 'json',
        success: function(words) {
            console.log("Successfully fetched words:", words);
            const container = $('#vocab-burst-background');
            
            if (!container.length) {
                console.error("CRITICAL: The container '#vocab-burst-background' was not found in the HTML.");
                return;
            }
            if (words.length === 0) {
                console.log("No new words to display for this student.");
                return;
            }

            words.forEach(function(wordData) {
                console.log("Creating element for:", wordData.word);
                const wordEl = $('<div></div>')
                    .addClass('vocab-word')
                    .text(wordData.word)
                    .css({
                        left: Math.random() * 90 + 'vw',
                        animationDuration: (Math.random() * 10 + 20) + 's', // Slower animation
                        animationDelay: (Math.random() * 15) + 's'
                    })
                    .data('word_id', wordData.word_id)
                    .data('meaning', wordData.meaning)
                    .data('details', wordData.details_or_sentence);
                container.append(wordEl);
            });
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error("AJAX Error fetching daily words:", textStatus, errorThrown);
            console.error("Response Text:", jqXHR.responseText);
        }
    });

    $('body').on('click', '.vocab-word', function() {
        const wordEl = $(this);
        const word_id = wordEl.data('word_id');

        $('#vocabModal .modal-title').text(wordEl.text());
        $('#vocabModal .modal-body-meaning').text(wordEl.data('meaning'));
        $('#vocabModal .modal-body-sentence').text(wordEl.data('details') || 'No example available.');
        $('#vocabModal').modal('show');

        $.ajax({
            url: 'api_mark_word_viewed.php',
            type: 'POST',
            data: { word_id: word_id }
        });
        
        wordEl.addClass('burst').fadeOut(500, function() { $(this).remove(); });
    });
    // MONU: END - Daily Vocab Burst Feature
});
</script>

<style>
/* MONU: This CSS block is simplified for maximum compatibility and reliability */
.main-wrapper {
    /* This ensures the main content stays behind the vocabulary layer */
    position: relative;
    z-index: 10;
}
#vocab-burst-background {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    z-index: 999; /* High z-index to be on top, but below modals (typically > 1000) */
    pointer-events: none;
}

/* MONU: Simplified 2D "tag" style for reliability */
.vocab-word {
    position: absolute;
    bottom: -100px; /* Start from just below the screen */
    
    /* Appearance */
    background-color: #17a2b8; /* Solid 'info' color */
    color: white;
    padding: 8px 15px;
    border-radius: 15px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    
    /* Text & Interaction */
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    user-select: none;
    pointer-events: auto; /* IMPORTANT: Makes the words clickable */
    
    /* Animation */
    animation: floatUpSimple 30s linear infinite;
    transition: transform 0.2s ease-in-out;
}

.vocab-word:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 15px rgba(0,0,0,0.3);
}

.vocab-word.burst {
    transform: scale(2);
    opacity: 0;
    transition: transform 0.5s ease, opacity 0.5s ease;
}

@keyframes floatUpSimple {
    from {
        transform: translateY(0);
    }
    to {
        transform: translateY(-110vh); /* Move it 110% of the viewport height */
    }
}
</style>