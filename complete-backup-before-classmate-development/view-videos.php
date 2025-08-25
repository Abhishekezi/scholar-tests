<?php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';
include_once 'includes/functions.php';

$student_id = $_SESSION['user_id'];
$chapter_id = $_GET['chapter_id'] ?? null;

if (!$chapter_id) {
    header("Location: index-student.php");
    exit();
}

// Fetch chapter, subject, class, and board details for the header and breadcrumbs
$stmt_info = $conn->prepare("SELECT ch.chapter_name, s.subject_id, s.subject_name, c.class_name, ab.board_name 
                            FROM chapters ch
                            JOIN subjects s ON ch.subject_id = s.subject_id
                            LEFT JOIN classes c ON s.class_id = c.class_id
                            LEFT JOIN academic_boards ab ON c.board_id = ab.board_id
                            WHERE ch.chapter_id = ?");
$stmt_info->bind_param("i", $chapter_id);
$stmt_info->execute();
$result_info = $stmt_info->get_result();
if ($info = $result_info->fetch_assoc()) {
    $chapter_name = $info['chapter_name'];
    $subject_id = $info['subject_id'];
    $subject_name = $info['subject_name'];
    $class_name = $info['class_name'];
    $board_name = $info['board_name'];
} else {
    // Redirect if chapter doesn't exist
    header("Location: subjects.php");
    exit();
}
$stmt_info->close();

// Log student activity
$current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
log_student_activity($conn, $student_id, 'view_videos', $chapter_name, $current_url);


// Fetch video tutorials for the selected chapter
$videos_data = [];
$stmt_videos = $conn->prepare("SELECT video_title, video_description, video_type, video_source 
                               FROM video_tutorials 
                               WHERE chapter_id = ? AND is_active = 1 
                               ORDER BY video_id");
$stmt_videos->bind_param("i", $chapter_id);
$stmt_videos->execute();
$result_videos = $stmt_videos->get_result();
while ($row = $result_videos->fetch_assoc()) {
    $videos_data[] = $row;
}
$stmt_videos->close();

// Function to get YouTube embed URL
function get_youtube_embed_url($url) {
    preg_match('/(youtube\.com|youtu\.be)\/(watch\?v=|embed\/|v\/|)(.{11})/', $url, $matches);
    return isset($matches[3]) ? 'https://www.youtube.com/embed/' . $matches[3] : '';
}

include 'header1.php';
include 'sidebar-student.php';
?>

<main class="main-wrapper clearfix">
    <div class="row page-title clearfix">
        <div class="page-title-left">
            <h6 class="page-title-heading mr-0 mr-r-5"><?php echo htmlspecialchars($chapter_name); ?> - Videos</h6>
            <p class="page-title-description mr-0 d-none d-md-inline-block"><?php echo htmlspecialchars($subject_name); ?></p>
        </div>
        <div class="page-title-right d-none d-sm-inline-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index-student.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="subjects.php">Subjects</a></li>
                <li class="breadcrumb-item"><a href="view-chapters.php?subject_id=<?php echo $subject_id; ?>">Chapters</a></li>
                <li class="breadcrumb-item active">Videos</li>
            </ol>
        </div>
    </div>

    <div class="widget-list">
        <div class="row">
            <div class="col-md-12 widget-holder">
                <div class="widget-bg">
                    <div class="widget-body clearfix">
                        <h5 class="box-title">Video Tutorials</h5>
                        
                        <?php if (!empty($videos_data)): ?>
                            <div class="row">
                                <?php foreach ($videos_data as $video): ?>
                                    <div class="col-md-6">
                                        <div class="card mb-4">
                                            <div class="card-header">
                                                <h6 class="card-title my-0"><?php echo htmlspecialchars($video['video_title']); ?></h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="embed-responsive embed-responsive-16by9">
                                                    <?php if ($video['video_type'] === 'youtube'): ?>
                                                        <?php 
                                                            // MODIFICATION: Check if the URL is valid before creating the iframe
                                                            $embed_url = get_youtube_embed_url($video['video_source']);
                                                            if (!empty($embed_url)):
                                                        ?>
                                                            <iframe class="embed-responsive-item" src="<?php echo $embed_url; ?>" allowfullscreen></iframe>
                                                        <?php else: ?>
                                                            <div class="embed-responsive-item d-flex justify-content-center align-items-center bg-light text-danger" style="border: 1px solid #ddd;">
                                                                <p style="font-weight: 500;">Invalid or broken video link.</p>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php elseif ($video['video_type'] === 'upload'): ?>
                                                        <video class="embed-responsive-item" controls>
                                                            <source src="uploads/videos/<?php echo htmlspecialchars($video['video_source']); ?>" type="video/mp4">
                                                            Your browser does not support the video tag.
                                                        </video>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($video['video_description'])): ?>
                                                    <p class="mt-3"><?php echo htmlspecialchars($video['video_description']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <p class="text-muted">No videos have been added for this chapter yet.</p>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>