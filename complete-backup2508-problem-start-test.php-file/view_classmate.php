<?php
// student/view_classmate.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

$student_id = $_SESSION['user_id'];
$classmate_id = $_GET['id'] ?? null;

if (!$classmate_id || $classmate_id == $student_id) {
    header("Location: index-student.php");
    exit();
}

// --- SECURITY CHECK: Verify they are actually classmates ---
$stmt_verify = $conn->prepare("SELECT id FROM classmates WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
$stmt_verify->bind_param("iiii", $student_id, $classmate_id, $classmate_id, $student_id);
$stmt_verify->execute();
if ($stmt_verify->get_result()->num_rows === 0) {
    $_SESSION['error_message'] = "You can only view the profiles of your classmates.";
    header("Location: index-student.php");
    exit();
}
$stmt_verify->close();

// --- Fetch Classmate's Data ---
// 1. Basic Info
$stmt_user = $conn->prepare("SELECT name, photo, class FROM users WHERE user_id = ?");
$stmt_user->bind_param("i", $classmate_id);
$stmt_user->execute();
$classmate_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

// MONU: IMPROVEMENT - Logic to display the classmate's actual profile photo
$base_photo_url = '/scholar-test-new/uploads/photos/';
$dummy_photo_url = 'assets/img/dummy-profile.png';
$display_photo_url = $dummy_photo_url; // Default to dummy
if (!empty($classmate_data['photo'])) {
    $photo_filename = htmlspecialchars($classmate_data['photo']);
    $photo_server_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/scholar-test-new/uploads/photos/' . $photo_filename;
    if (file_exists($photo_server_path)) {
        $display_photo_url = $base_photo_url . $photo_filename;
    }
}

// 2. Performance Stats
$stmt_stats = $conn->prepare("SELECT COUNT(*) AS tests_taken, COALESCE(AVG(score), 0) AS average_score FROM attempted_tests WHERE student_id = ? AND is_completed = 1");
$stmt_stats->bind_param("i", $classmate_id);
$stmt_stats->execute();
$classmate_stats = $stmt_stats->get_result()->fetch_assoc();
$stmt_stats->close();

// 3. Recent Activity
$stmt_activity = $conn->prepare("SELECT activity_type, context_name, activity_timestamp FROM student_activity_log WHERE student_id = ? ORDER BY activity_timestamp DESC LIMIT 5");
$stmt_activity->bind_param("i", $classmate_id);
$stmt_activity->execute();
$classmate_activities = $stmt_activity->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_activity->close();

// MONU: START - Add this block to fetch earned badges
$classmate_badges = [];
$stmt_badges = $conn->prepare("
    SELECT b.badge_name, b.badge_description, b.badge_icon
    FROM student_badges sb
    JOIN badges b ON sb.badge_id = b.badge_id
    WHERE sb.student_id = ?
    ORDER BY sb.earned_at DESC
");
$stmt_badges->bind_param("i", $classmate_id);
$stmt_badges->execute();
$classmate_badges = $stmt_badges->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_badges->close();
// MONU: END - Badge fetching logic

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5">Classmate Profile</h6>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Profile</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="widget-list">
            <div class="row">
                <div class="col-md-4 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body text-center">
                            <div class="avatar avatar-lg mb-3">
                                <img src="<?php echo $display_photo_url; ?>" class="rounded-circle" alt="">
                            </div>
                            <h5 class="box-title"><?php echo htmlspecialchars($classmate_data['name']); ?></h5>
                            <p class="text-muted">Classmate</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-8 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body">
                            <h5 class="box-title">Performance Stats</h5>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="counter-w-info">
                                        <p class="text-muted">Tests Taken</p>
                                        <span class="counter-title color-primary"><span class="counter"><?php echo $classmate_stats['tests_taken']; ?></span></span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="counter-w-info">
                                        <p class="text-muted">Average Score</p>
                                        <span class="counter-title color-success"><span class="counter"><?php echo round($classmate_stats['average_score'], 1); ?></span>%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body">
                            <h5 class="box-title">Badges Earned</h5>
                            <div id="badges-container">
                                <?php if (!empty($classmate_badges)): ?>
                                    <?php foreach ($classmate_badges as $badge): ?>
                                        <div class="badge-item" data-toggle="tooltip" data-placement="top" title="<?php echo htmlspecialchars($badge['badge_description']); ?>">
                                            <img src="assets/img/badges/<?php echo htmlspecialchars($badge['badge_icon']); ?>" alt="<?php echo htmlspecialchars($badge['badge_name']); ?>">
                                            <span><?php echo htmlspecialchars($badge['badge_name']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No badges earned yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-12 widget-holder">
                    <div class="widget-bg">
                        <div class="widget-body">
                            <h5 class="box-title">Recent Activity</h5>
                            <ul class="list-unstyled">
                                <?php if (!empty($classmate_activities)): ?>
                                    <?php foreach ($classmate_activities as $activity): ?>
                                        <li class="mb-2">
                                            <?php
                                                $activity_text = "Was active recently.";
                                                if ($activity['activity_type'] === 'practice_test') {
                                                    $activity_text = "Started a practice test on <strong>" . htmlspecialchars($activity['context_name']) . "</strong>.";
                                                } elseif ($activity['activity_type'] === 'view_notes') {
                                                    $activity_text = "Viewed notes for <strong>" . htmlspecialchars($activity['context_name']) . "</strong>.";
                                                }
                                                echo $activity_text . " <small class='text-muted float-right'>" . date('d M, h:i A', strtotime($activity['activity_timestamp'])) . "</small>";
                                            ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="text-muted">No recent activity to show.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

<style>
#badges-container {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}
.badge-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    cursor: pointer;
    text-align: center;
    width: 80px;
}
.badge-item img {
    width: 64px;
    height: 64px;
    margin-bottom: 5px;
    transition: transform 0.2s ease-in-out;
}
.badge-item:hover img {
    transform: scale(1.1);
}
.badge-item span {
    font-size: 0.8rem;
    font-weight: 500;
}
</style>