<?php
// admin/add-video.php

// 1. Include DB connection first
include 'includes/db.php';

// 2. Then include authentication (which starts the session)
include 'includes/auth.php';

// --- CRITICAL CONNECTION CHECK ---
if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
    error_log("Database connection failed in add.php: " . mysqli_connect_error());
    die('<div class="message error">Database connection error. Please check your settings in includes/db.php. (Error Code: ' . mysqli_connect_errno() . ')</div>');
}
// --- END CRITICAL CONNECTION CHECK ---

// 3. Then include the header
include 'header.php';

// 4. Include the sidebar
if (isInstitute() || isTeacher()) {
    include 'sidebar-institute.php';
} else {
    include 'sidebar-admin.php'; // The original sidebar for super/sub admins
}

// Ensure user is logged in and is an admin
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    // If not, redirect to the login page
    header("Location: login.php");
    exit(); // Always exit after a redirect
}

$message = '';

// Fetch dropdown data
$all_boards = mysqli_fetch_all(mysqli_query($conn, "SELECT board_id, board_name FROM academic_boards WHERE is_active = 1 ORDER BY board_name"), MYSQLI_ASSOC);
$all_classes = mysqli_fetch_all(mysqli_query($conn, "SELECT class_id, class_name, board_id FROM classes WHERE is_active = 1 ORDER BY class_name"), MYSQLI_ASSOC);
$all_subjects = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_id, subject_name, class_id FROM subjects WHERE is_active = 1 ORDER BY subject_name"), MYSQLI_ASSOC);
$all_chapters = mysqli_fetch_all(mysqli_query($conn, "SELECT chapter_id, chapter_name, subject_id FROM chapters WHERE is_active = 1 ORDER BY chapter_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve form data
    $chapter_id = (int)$_POST['chapter_id'];
    $video_title = trim($_POST['video_title']);
    $video_type = $_POST['video_type'];
    $video_source = '';

    // --- MONU: START CORRECTED OWNERSHIP LOGIC ---
    $actorId = $_SESSION['user_id']; // The "actor" is always the logged-in user who uploads.
    $loggedInUserRole = $_SESSION['role'];
    $ownerIdForNewRecord = $actorId; // By default, the owner is the actor.

    // If the actor is an 'institute', they are the owner.
    if ($loggedInUserRole === 'institute') {
        $ownerIdForNewRecord = $actorId;
    } 
    // If the actor is a 'teacher', find their parent 'institute' to assign ownership.
    elseif ($loggedInUserRole === 'teacher') {
        $stmt_get_institute = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
        if ($stmt_get_institute) {
            mysqli_stmt_bind_param($stmt_get_institute, "i", $actorId);
            mysqli_stmt_execute($stmt_get_institute);
            $result = mysqli_stmt_get_result($stmt_get_institute);
            $teacher_data = mysqli_fetch_assoc($result);
            if ($teacher_data && !empty($teacher_data['institute_id'])) {
                $ownerIdForNewRecord = $teacher_data['institute_id'];
            }
            mysqli_stmt_close($stmt_get_institute);
        }
    }
    // For super_admin/sub_admin, the owner will be their own ID.
    // --- MONU: END CORRECTED OWNERSHIP LOGIC ---


    if (empty($chapter_id) || empty($video_title) || empty($video_type)) {
        $message = '<div class="alert alert-danger">Chapter, Title, and Video Type are required.</div>';
    } else {
        // Handle video source logic (remains the same)
        if ($video_type === 'youtube') {
            $video_source = trim($_POST['video_url']);
            if (empty($video_source) || !filter_var($video_source, FILTER_VALIDATE_URL)) {
                $message = '<div class="alert alert-danger">A valid YouTube URL is required.</div>';
            }
        } elseif ($video_type === 'upload') {
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['video_file'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['mp4', 'webm', 'ogg'])) {
                    $message = '<div class="alert alert-danger">Invalid file type. Only MP4, WebM, OGG are allowed.</div>';
                } else {
                    // Make sure the path is correct for your server setup
                    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/scholar-test-new/admin/uploads/videos/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                    $filename = uniqid('video_') . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                        $video_source = $filename;
                    } else {
                        $message = '<div class="alert alert-danger">Failed to upload video file.</div>';
                    }
                }
            } else {
                $message = '<div class="alert alert-danger">Please select a video file to upload.</div>';
            }
        }

        if (empty($message)) {
            $sql = "INSERT INTO video_tutorials (chapter_id, video_title, video_type, video_source, owner_id, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            
            // MONU: Bind the correct IDs: Institute ID for owner, Teacher/Admin ID for creator
            mysqli_stmt_bind_param($stmt, "isssii", $chapter_id, $video_title, $video_type, $video_source, $ownerIdForNewRecord, $actorId);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_message'] = "Video tutorial added successfully!";
                header("Location: video-list.php");
                exit();
            } else {
                $message = '<div class="alert alert-danger">Database error: Failed to save video tutorial.</div>';
            }
        }
    }
}
?>
        <main class="main-wrapper clearfix">
            <div class="row page-title clearfix">
                <div class="page-title-left">
                    <h6 class="page-title-heading mr-0 mr-r-5">Chapter Videos</h6>
                </div>
                <div class="page-title-right d-none d-sm-inline-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="video-list.php">Chapter Videos</a></li>
                        <li class="breadcrumb-item active">Add Video</li>
                    </ol>
                </div>
                </div>
            <div class="widget-list">
                <div class="row">
                    <div class="col-md-12 widget-holder">
                        <div class="widget-bg">
                            <div class="widget-body clearfix">
                                <h5 class="box-title mr-b-0">Add Chapter Video</h5>
                                <?php echo $message; ?>
                                <form action="" method="POST" enctype="multipart/form-data">
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="board_id">Select Academic Board</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="board_id" name="board_id" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['board_id'] ?? ''); ?>">
                                                <option value="">Select Board</option>
                                                <?php foreach ($all_boards as $board): ?>
                                                    <option value="<?php echo htmlspecialchars($board['board_id']); ?>"
                                                            <?php echo (isset($_POST['board_id']) && $_POST['board_id'] == $board['board_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($board['board_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="class_id">Select Class</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="class_id" name="class_id" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['class_id'] ?? ''); ?>">
                                                <option value="">Select Class</option>
                                                <?php foreach ($all_classes as $class_item): ?>
                                                    <option value="<?php echo htmlspecialchars($class_item['class_id']); ?>"
                                                            data-board-id="<?php echo htmlspecialchars($class_item['board_id']); ?>"
                                                            <?php echo (isset($_POST['class_id']) && $_POST['class_id'] == $class_item['class_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($class_item['class_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small>Classes will filter based on selected board.</small>
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="subject_id">Select Subject</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="subject_id" name="subject_id" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['subject_id'] ?? ''); ?>">
                                                <option value="">Select Subject</option>
                                                <?php foreach ($all_subjects as $subject_item): ?>
                                                    <option value="<?php echo htmlspecialchars($subject_item['subject_id']); ?>"
                                                            data-class-id="<?php echo htmlspecialchars($subject_item['class_id']); ?>"
                                                            <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $subject_item['subject_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($subject_item['subject_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small>Subjects will filter based on selected class.</small>
                                        </div>
                                    </div>
									<div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="chapter_id">Select Chapter</label>
                                        <div class="col-md-3">
                                            <select class="form-control" id="chapter_id" name="chapter_id" required
                                                    data-previous-value="<?php echo htmlspecialchars($_POST['chapter_id'] ?? ''); ?>">
                                                <option value="">Select Chapter</option>
                                                <?php foreach ($all_chapters as $chapter_item): ?>
                                                    <option value="<?php echo htmlspecialchars($chapter_item['chapter_id']); ?>"
                                                            data-subject-id="<?php echo htmlspecialchars($chapter_item['subject_id']); ?>"
                                                            <?php echo (isset($_POST['chapter_id']) && $_POST['chapter_id'] == $chapter_item['chapter_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($chapter_item['chapter_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small>Chapters will filter based on selected subject.</small>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label class="col-md-3 col-form-label" for="video_title">Video Title</label>
                                        <div class="col-md-9">
                                            <input class="form-control" id="video_title" name="video_title" placeholder="e.g., Chapter 1 Summary" type="text"
                                                   value="<?php echo htmlspecialchars($_POST['video_title'] ?? ''); ?>" required>
                                        </div>
                                    </div>
									<div class="form-group row">
                                <label class="col-md-3 col-form-label">Video Type</label>
                                <div class="col-md-9">
                                    <label class="form-check-label mr-3"><input type="radio" name="video_type" value="youtube" checked> YouTube Link</label>
                                    <label class="form-check-label"><input type="radio" name="video_type" value="upload"> Upload Video</label>
                                </div>
								</div>
								<div id="youtube_url_field" class="form-group row">
									<label class="col-md-3 col-form-label" for="video_url">YouTube URL</label>
									<div class="col-md-9">
										<input type="url" class="form-control" name="video_url" placeholder="https://www.youtube.com/watch?v=...">
									</div>
								</div>
								<div id="upload_file_field" class="form-group row" style="display:none;">
									<label class="col-md-3 col-form-label" for="video_file">Video File</label>
									<div class="col-md-9">
										<input type="file" class="form-control-file" name="video_file" accept="video/mp4,video/webm,video/ogg">
										<small class="text-muted">Allowed formats: MP4, WebM, OGG.</small>
									</div>
								</div>
                                    <div class="form-actions">
                                        <div class="form-group row">
                                            <div class="col-md-9 ml-md-auto btn-list">
                                                <button class="btn btn-primary btn-rounded" type="submit">Submit</button>
                                                <a href="video-list.php" class="btn btn-outline-default btn-rounded">Cancel</a>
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
    <?php include 'footer.php'; ?>

<script>
// JavaScript section remains the same
document.addEventListener('DOMContentLoaded', function() {
    setupDependentDropdown('board_id', 'class_id', 'boardId');
    setupDependentDropdown('class_id', 'subject_id', 'classId');
    setupDependentDropdown('subject_id', 'chapter_id', 'subjectId');

    const boardSelect = document.getElementById('board_id');
    if(boardSelect) {
        boardSelect.dispatchEvent(new Event('change'));
    }
});
document.querySelectorAll('input[name="video_type"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'youtube') {
                document.getElementById('youtube_url_field').style.display = 'flex';
                document.getElementById('upload_file_field').style.display = 'none';
            } else {
                document.getElementById('youtube_url_field').style.display = 'none';
                document.getElementById('upload_file_field').style.display = 'flex';
            }
        });
    });
</script>