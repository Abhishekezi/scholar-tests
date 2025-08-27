<?php
// includes/functions.php

/**
 * Logs the student's current activity to the database.
 */
function log_student_activity($conn, $student_id, $activity_type, $context_name, $activity_url) {
    if (!$conn || !$student_id) {
        return;
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO student_activity_log (student_id, activity_type, context_name, activity_url) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $student_id, $activity_type, $context_name, $activity_url);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Updates a student's progress for a specific question.
 */
function update_student_question_progress($conn, $student_id, $question_id, $is_correct) {
    if ($is_correct) {
        $stmt = $conn->prepare("INSERT INTO student_question_progress (student_id, question_id, is_correct) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE is_correct = 1");
        $stmt->bind_param("ii", $student_id, $question_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO student_question_progress (student_id, question_id, is_correct) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE is_correct = IF(is_correct = 1, 1, 0)");
        $stmt->bind_param("ii", $student_id, $question_id);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Gathers all statistics for a specific subject for the dashboard view.
 */
function get_subject_stats($conn, $subject_id, $student_id, $class_id) {
    $subject_stats = [
        'subject_id' => $subject_id,
        'subject_name' => '',
        'total_chapters' => 0,
        'total_notes' => 0,
        'total_videos' => 0,
        'progress' => 0,
        'performance' => 0,
        'has_studied' => false,
        'has_practiced' => false,
        'has_tested' => false
    ];

    // Get subject name and resource counts
    $stmt_name = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_id = ?");
    $stmt_name->bind_param("i", $subject_id);
    $stmt_name->execute();
    $subject_stats['subject_name'] = $stmt_name->get_result()->fetch_assoc()['subject_name'] ?? 'N/A';
    $stmt_name->close();

    $stmt_counts = $conn->prepare("SELECT 
        (SELECT COUNT(*) FROM chapters WHERE subject_id = ? AND is_active = 1) as chapter_count,
        (SELECT COUNT(*) FROM chapter_notes cn JOIN chapters c ON cn.chapter_id = c.chapter_id WHERE c.subject_id = ? AND cn.is_active = 1) as note_count,
        (SELECT COUNT(*) FROM video_tutorials vt JOIN chapters c ON vt.chapter_id = c.chapter_id WHERE c.subject_id = ? AND vt.is_active = 1) as video_count
    ");
    $stmt_counts->bind_param("iii", $subject_id, $subject_id, $subject_id);
    $stmt_counts->execute();
    $counts = $stmt_counts->get_result()->fetch_assoc();
    $subject_stats['total_chapters'] = $counts['chapter_count'];
    $subject_stats['total_notes'] = $counts['note_count'];
    $subject_stats['total_videos'] = $counts['video_count'];
    $stmt_counts->close();

    // Calculate subject progress by averaging chapter progress
    if ($subject_stats['total_chapters'] > 0) {
        $total_chapter_progress_sum = 0;
        $stmt_chapters = $conn->prepare("SELECT chapter_id FROM chapters WHERE subject_id = ? AND is_active = 1");
        $stmt_chapters->bind_param("i", $subject_id);
        $stmt_chapters->execute();
        $result_chapters = $stmt_chapters->get_result();
        
        while ($chapter = $result_chapters->fetch_assoc()) {
            $chapter_id = $chapter['chapter_id'];
            $stmt_total_q = $conn->prepare("SELECT COUNT(*) as total FROM questions WHERE chapter_id = ? AND is_active = 1");
            $stmt_total_q->bind_param("i", $chapter_id);
            $stmt_total_q->execute();
            $total_questions = $stmt_total_q->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt_total_q->close();
            if ($total_questions > 0) {
                $stmt_correct_q = $conn->prepare("SELECT COUNT(DISTINCT sqp.question_id) as correct_count FROM student_question_progress sqp JOIN questions q ON sqp.question_id = q.question_id WHERE sqp.student_id = ? AND q.chapter_id = ? AND sqp.is_correct = 1");
                $stmt_correct_q->bind_param("ii", $student_id, $chapter_id);
                $stmt_correct_q->execute();
                $correct_count = $stmt_correct_q->get_result()->fetch_assoc()['correct_count'] ?? 0;
                $stmt_correct_q->close();
                $total_chapter_progress_sum += ($correct_count / $total_questions) * 100;
            }
        }
        $stmt_chapters->close();
        $subject_stats['progress'] = $total_chapter_progress_sum / $subject_stats['total_chapters'];
    }

    // Check for "Study" activity
    $stmt_study = $conn->prepare("SELECT 1 FROM student_activity_log WHERE student_id = ? AND activity_type IN ('view_notes', 'view_videos') AND context_name IN (SELECT chapter_name FROM chapters WHERE subject_id = ?) LIMIT 1");
    $stmt_study->bind_param("ii", $student_id, $subject_id);
    $stmt_study->execute();
    if ($stmt_study->get_result()->num_rows > 0) $subject_stats['has_studied'] = true;
    $stmt_study->close();

    // Check for "Practice" activity
    $stmt_practice = $conn->prepare("SELECT 1 FROM student_practice_attempts spa JOIN chapters c ON spa.chapter_id = c.chapter_id WHERE spa.student_id = ? AND c.subject_id = ? LIMIT 1");
    $stmt_practice->bind_param("ii", $student_id, $subject_id);
    $stmt_practice->execute();
    if ($stmt_practice->get_result()->num_rows > 0) $subject_stats['has_practiced'] = true;
    $stmt_practice->close();

    // Check for "Test" activity
    $stmt_test = $conn->prepare("SELECT 1 FROM attempted_tests at JOIN tests t ON at.test_id = t.test_id WHERE at.student_id = ? AND t.subject_id = ? LIMIT 1");
    $stmt_test->bind_param("ii", $student_id, $subject_id);
    $stmt_test->execute();
    if ($stmt_test->get_result()->num_rows > 0) $subject_stats['has_tested'] = true;
    $stmt_test->close();

    return $subject_stats;
}

/**
 * Awards a badge to a student by its alias.
 */
function award_badge($student_id, $badge_alias, $conn) {
    $stmt_badge = $conn->prepare("SELECT badge_id FROM badges WHERE badge_alias = ?");
    $stmt_badge->bind_param("s", $badge_alias);
    $stmt_badge->execute();
    $result_badge = $stmt_badge->get_result();
    
    if ($result_badge->num_rows > 0) {
        $badge_id = $result_badge->fetch_assoc()['badge_id'];
        
        // Use INSERT IGNORE to safely handle cases where the badge is already awarded.
        $stmt_insert = $conn->prepare("INSERT IGNORE INTO student_badges (student_id, badge_id) VALUES (?, ?)");
        $stmt_insert->bind_param("ii", $student_id, $badge_id);
        $stmt_insert->execute(); 
        $stmt_insert->close();
    }
    $stmt_badge->close();
}

// NOTE: It is best practice in files containing only PHP code to omit the final closing tag.