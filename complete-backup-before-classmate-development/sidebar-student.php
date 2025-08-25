<?php
// student/sidebar-student.php
// This is the dynamic sidebar for a logged-in student.

/* session_start(); */
// Path corrected to reach admin/includes from the student/ directory.
include 'includes/db.php';
// Include student-specific authentication check
	include 'includes/auth-student.php';

// Define the dummy image path if a user's photo is not available
$dummy_image_path = 'assets/img/dummy-profile.png';
$user_photo_full_path = $dummy_image_path;
if (isset($_SESSION['photo']) && !empty($_SESSION['photo'])) {
    $potential_user_photo_path = 'uploads/photos/' . htmlspecialchars($_SESSION['photo']);
    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/student/' . $potential_user_photo_path)) {
        $user_photo_full_path = $potential_user_photo_path;
    }
}
$logged_in_username = $_SESSION['name'] ?? 'Student';

$student_class_id = $_SESSION['class'] ?? null; // Get class ID from session
$all_subjects = [];
$all_competitive_exams = [];

// Fetch subjects for the student's class
if ($student_class_id) {
    $stmt_subjects = mysqli_prepare($conn, "SELECT subject_id, subject_name FROM subjects WHERE class_id = ? AND is_active = 1 ORDER BY subject_name");
    mysqli_stmt_bind_param($stmt_subjects, "i", $student_class_id);
    mysqli_stmt_execute($stmt_subjects);
    $result_subjects = mysqli_stmt_get_result($stmt_subjects);
    while ($row = mysqli_fetch_assoc($result_subjects)) {
        $all_subjects[] = $row;
    }
    mysqli_stmt_close($stmt_subjects);
}

// Fetch all active competitive exams
$result_exams = mysqli_query($conn, "SELECT exam_id, exam_name FROM competitive_exams WHERE is_active = 1 ORDER BY exam_name");
if ($result_exams) {
    while ($row = mysqli_fetch_assoc($result_exams)) {
        $all_competitive_exams[] = $row;
    }
}
?>
        <aside class="site-sidebar scrollbar-enabled" data-suppress-scroll-x="true">
            <div class="side-user d-none">
                <div class="col-sm-12 text-center p-0 clearfix">
                    <div class="d-inline-block pos-relative mr-b-10">
                        <figure class="thumb-sm mr-b-0 user--online">
                            <img src="<?php echo htmlspecialchars($user_photo_full_path); ?>" class="rounded-circle" alt="User Profile Image">
                        </figure><a href="edit_student_profile.php?id=<?php echo htmlspecialchars($_SESSION['user_id'] ?? ''); ?>" class="text-muted side-user-link"><i class="feather feather-settings list-icon"></i></a>
                    </div>
                    <div class="lh-14 mr-t-5"><a href="edit_student_profile.php?id=<?php echo htmlspecialchars($_SESSION['user_id'] ?? ''); ?>" class="hide-menu mt-3 mb-0 side-user-heading fw-500"><?php echo htmlspecialchars($logged_in_username); ?></a>
                        <br><small class="hide-menu">Student</small>
                    </div>
                </div>
                </div>
            <nav class="sidebar-nav">
                <ul class="nav in side-menu">
                    <li><a href="index-student.php"><i class="list-icon feather feather-home"></i><span class="hide-menu">Dashboard</span></a></li>
                    
                    <li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-book"></i> <span class="hide-menu">My Subjects</span></a>
                        <ul class="list-unstyled sub-menu">
                            <?php if (!empty($all_subjects)): ?>
                                <?php foreach ($all_subjects as $subject): ?>
                                    <li class="menu-item-has-children">
                                        <a href="javascript:void(0);"><i class="list-icon feather feather-bookmark"></i> <span class="hide-menu"><?php echo htmlspecialchars($subject['subject_name']); ?></span></a>
                                        <ul class="list-unstyled sub-menu">
                                            <li><a href="view-chapters.php?subject_id=<?php echo $subject['subject_id']; ?>">All Chapters</a></li>
                                            <li><a href="view-test-attempts.php?subject_id=<?php echo $subject['subject_id']; ?>">View Attempted Tests</a></li>
                                            <li><a href="performance.php?subject_id=<?php echo $subject['subject_id']; ?>">Performance</a></li>
                                        </ul>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li><a href="javascript:void(0);">No subjects found for your class.</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-pie-chart"></i> <span class="hide-menu">Comp Exams</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="view-competitive-exams.php">View All Exams</a></li>
                            <li><a href="manage-my-exams.php">Manage My Exams</a></li>
                        </ul>
                    </li>
                    
                </ul>
                </nav>
            </aside>