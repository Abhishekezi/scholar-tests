<?php
// Add this function to a file like includes/functions.php

/**
 * Logs the student's current activity to the database.
 * To make it efficient, it deletes the previous log for the same activity type
 * and inserts the new one, keeping only the latest of each type.
 * For a full history, you would remove the DELETE query.
 *
 * @param mysqli $conn The database connection object.
 * @param int $student_id The ID of the logged-in student.
 * @param string $activity_type A short code for the activity (e.g., 'view_chapters').
 * @param string $context_name The name of the item being viewed (e.g., 'English').
 * @param string $activity_url The full URL to resume this activity.
 */
function log_student_activity($conn, $student_id, $activity_type, $context_name, $activity_url) {
    if (!$conn || !$student_id) {
        return;
    }
    
    // We only want to store the single LATEST activity. So, we first find if there is an old one and update it.
    // If not, we insert a new one. This is called an "UPSERT".
    $sql = "INSERT INTO student_activity_log (student_id, activity_type, context_name, activity_url, activity_timestamp)
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
            context_name = VALUES(context_name),
            activity_url = VALUES(activity_url),
            activity_timestamp = NOW()";

    // To use ON DUPLICATE KEY, we need a unique key on (student_id, activity_type). Let's add that.
    // If you run this ALTER query once, it will optimize the table.
    /*
    ALTER TABLE `student_activity_log` ADD UNIQUE `student_activity_unique`(`student_id`, `activity_type`);
    */

    // For simplicity without altering the table now, we'll just insert. The dashboard will pick the latest.
    $stmt = mysqli_prepare($conn, "INSERT INTO student_activity_log (student_id, activity_type, context_name, activity_url) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $student_id, $activity_type, $context_name, $activity_url);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
function get_subject_stats($conn, $subject_id, $student_id, $class_id) {
    $stats = [
        'subject_name' => '',
        'total_chapters' => 0,
        'total_notes' => 0,
        'total_videos' => 0,
        'progress' => 0,
        'performance' => 0, // You'll need to define how performance is calculated
        'continue_url' => '#'
    ];

    // Get Subject Name
    $stmt_subject = mysqli_prepare($conn, "SELECT subject_name FROM subjects WHERE subject_id = ?");
    mysqli_stmt_bind_param($stmt_subject, "i", $subject_id);
    mysqli_stmt_execute($stmt_subject);
    $result_subject = mysqli_stmt_get_result($stmt_subject);
    $subject_data = mysqli_fetch_assoc($result_subject);
    $stats['subject_name'] = $subject_data['subject_name'] ?? 'N/A';
    mysqli_stmt_close($stmt_subject);


    // Get Total Chapters
    $stmt_chapters = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM chapters WHERE subject_id = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt_chapters, "i", $subject_id);
    mysqli_stmt_execute($stmt_chapters);
    $stats['total_chapters'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_chapters))['total'] ?? 0;
    mysqli_stmt_close($stmt_chapters);

    // Get Total Notes
    $stmt_notes = mysqli_prepare($conn, "SELECT COUNT(cn.note_id) as total FROM chapter_notes cn JOIN chapters c ON cn.chapter_id = c.chapter_id WHERE c.subject_id = ? AND cn.is_active = 1");
    mysqli_stmt_bind_param($stmt_notes, "i", $subject_id);
    mysqli_stmt_execute($stmt_notes);
    $stats['total_notes'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_notes))['total'] ?? 0;
    mysqli_stmt_close($stmt_notes);
    
    // Get Total Videos (Assuming video URLs are in detailed_answers)
    $stmt_videos = mysqli_prepare($conn, "SELECT COUNT(da.detailed_answer_id) as total FROM detailed_answers da JOIN questions q ON da.question_id = q.question_id JOIN chapters c ON q.chapter_id = c.chapter_id WHERE c.subject_id = ? AND da.video_url IS NOT NULL AND da.video_url != ''");
    mysqli_stmt_bind_param($stmt_videos, "i", $subject_id);
    mysqli_stmt_execute($stmt_videos);
    $stats['total_videos'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_videos))['total'] ?? 0;
    mysqli_stmt_close($stmt_videos);


    // Simplified Progress Calculation (per subject) - you can reuse and adapt your existing detailed logic
    // This is a placeholder for the complex progress logic you already have.
    $stats['progress'] = 0; // Replace with your calculation logic filtered by subject_id
    
    // Performance - This needs a clear definition. Is it average test scores in that subject?
    // For now, it will be 0.
    $stats['performance'] = 0;
    
    // Continue URL Logic
    $stmt_activity = mysqli_prepare($conn, "SELECT sa.activity_url FROM student_activity_log sa JOIN chapters c ON sa.context_name = c.chapter_name JOIN subjects s ON c.subject_id = s.subject_id WHERE sa.student_id = ? AND s.subject_id = ? ORDER BY sa.activity_timestamp DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt_activity, "ii", $student_id, $subject_id);
    mysqli_stmt_execute($stmt_activity);
    $result_activity = mysqli_stmt_get_result($stmt_activity);
    $last_activity = mysqli_fetch_assoc($result_activity);
    
    if ($last_activity) {
        $stats['continue_url'] = $last_activity['activity_url'];
    } else {
        // If no activity, link to the first chapter of the subject
        $stmt_first_chapter = mysqli_prepare($conn, "SELECT chapter_id FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY chapter_id ASC LIMIT 1");
        mysqli_stmt_bind_param($stmt_first_chapter, "i", $subject_id);
        mysqli_stmt_execute($stmt_first_chapter);
        $first_chapter_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_first_chapter))['chapter_id'] ?? null;
        if ($first_chapter_id) {
            $stats['continue_url'] = "view-notes.php?chapter_id=" . $first_chapter_id;
        }
    }
    mysqli_stmt_close($stmt_activity);

    return $stats;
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
?>