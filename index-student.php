<?php
session_start();
include 'includes/db.php';
include 'includes/functions.php';
include 'includes/student_dashboard_functions.php'; // Include our new functions file
include 'includes/auth-student.php'; 

$student_id = $_SESSION['user_id'] ?? null;
$class_id = $_SESSION['class'] ?? null;

// Fetch all dashboard data with one function call
$d = get_student_dashboard_data($conn, $student_id, $class_id);

include 'header1.php';
include 'sidebar-student.php';
?>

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
                <?php if (!empty($d['subjects'])): foreach ($d['subjects'] as $subject): ?>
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
                            
                            <div class="mt-3">
                                <a href="view-chapters.php?subject_id=<?php echo $subject['subject_id']; ?>" class="btn btn-info btn-sm">
                                    <i class="feather feather-book-open"></i> <?php echo ($subject['has_studied']) ? 'Continue Study' : 'Start Studying'; ?>
                                </a>
                                <a href="view-chapters.php?subject_id=<?php echo $subject['subject_id']; ?>" class="btn btn-success btn-sm">
                                   <i class="feather feather-edit-2"></i> <?php echo ($subject['has_practiced']) ? 'Continue Practice' : 'Start Practice'; ?>
                                </a>
                                <a href="view-subject-tests.php?subject_id=<?php echo $subject['subject_id']; ?>" class="btn btn-primary btn-sm">
                                   <i class="feather feather-check-circle"></i> <?php echo ($subject['has_tested']) ? 'View Tests' : 'Start Test'; ?>
                                </a>
								
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; else: ?>
                    <div class="col-12"><p>No subjects have been assigned to your class yet.</p></div>
                <?php endif; ?>
            </div>
            
            <div class="widget-holder mt-4">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Classmate Activity</h5>
                        <ul id="activity-feed-list" class="list-unstyled"><li>Loading activity...</li></ul>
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
                            <?php if (!empty($d['pending_requests'])): foreach ($d['pending_requests'] as $request): ?>
                                <div class="request-item mb-2" id="request-<?php echo $request['request_id']; ?>">
                                    <span><?php echo htmlspecialchars($request['name']); ?></span>
                                    <div class="float-right">
                                        <button class="btn btn-success btn-xs handle-request-btn" data-request-id="<?php echo $request['request_id']; ?>" data-action="accept">Accept</button>
                                        <button class="btn btn-danger btn-xs handle-request-btn" data-request-id="<?php echo $request['request_id']; ?>" data-action="decline">Decline</button>
                                    </div>
                                </div>
                            <?php endforeach; else: ?>
                                <p class="text-muted small mt-2">No new requests pending.</p>
                            <?php endif; ?>
                        </div>
                        <hr>
                        <div class="classmate-list">
                            <h6>Your Classmates</h6>
                            <?php if (!empty($d['current_classmates'])): foreach ($d['current_classmates'] as $classmate): ?>
                                <p class="mb-1"><a href="view_classmate.php?id=<?php echo $classmate['user_id']; ?>"><?php echo htmlspecialchars($classmate['name']); ?></a></p>
                            <?php endforeach; else: ?>
                                <p>You haven't added any classmates yet.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-info btn-sm mt-3" data-toggle="modal" data-target="#addClassmateModal">+ Add New Classmate</button>
                        <div id="classmate-leaderboard" class="mt-4">
                            <h6>Weekly Leaderboard</h6>
                            <table class="table table-sm"><thead><tr><th>Rank</th><th>Classmate</th><th>Tests</th><th>Avg Score</th></tr></thead><tbody></tbody></table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="widget-holder widget-sm">
                 <div class="widget-bg">
                    <div class="widget-body">
                        <h5 class="box-title">Overall Stats</h5>
                         <div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Overall Progress</p><span class="counter-title color-primary"><span class="counter"><?php echo $d['overall_progress']; ?></span>%</span></div><div class="pull-right align-self-center"><i class="list-icon feather feather-trending-up bg-primary"></i></div></div>
                        <hr class="my-2">
                        <div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">Chapters Completed</p><span class="counter-title color-pink"><span class="counter"><?php echo $d['chapters_completed']; ?></span></span></div><div class="pull-right align-self-center"><i class="list-icon feather feather-check-square bg-pink"></i></div></div>
                        <hr class="my-2">
                        <div class="counter-w-info media"><div class="media-body"><p class="text-muted mr-b-5">No. of Tests Given</p><span class="counter-title"><span class="counter"><?php echo $d['tests_given']; ?></span></span></div><div class="pull-right align-self-center"><i class="list-icon feather feather-edit-2 bg-warning"></i></div></div>
                    </div>
                </div>
            </div>
        </div> 
        </div> 
</main>
<div id="vocab-burst-background"></div>
<div class="modal fade" id="addClassmateModal" tabindex="-1" role="dialog" aria-labelledby="addClassmateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addClassmateModalLabel">Add a Classmate</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="addClassmateForm" onsubmit="return false;">
                    <div class="form-group">
                        <label for="recipient_mobile">Enter your classmate's mobile number:</label>
                        <input type="text" class="form-control" id="recipient_mobile" name="recipient_mobile" placeholder="10-digit mobile number" required maxlength="10">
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
<div class="modal fade" id="testsModal" tabindex="-1" role="dialog" aria-labelledby="testsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="testsModalLabel">Available Tests</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="testsModalBody">
                <p>Loading tests...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<link rel="stylesheet" href="css/student-dashboard.css">
<script src="js/student-dashboard.js"></script>