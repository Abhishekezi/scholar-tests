<?php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$student_id = $_SESSION['user_id'];
$class_id = $_SESSION['class'];

// 1. Get the display limit from settings
$stmt_settings = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'vocab_display_count'");
$stmt_settings->execute();
$display_limit = (int) $stmt_settings->get_result()->fetch_assoc()['setting_value'] ?? 5;
$stmt_settings->close();

// 2. The main query to fetch relevant, un-viewed words
$sql = "
    SELECT dw.word_id, dw.word, dw.meaning, dw.details_or_sentence
    FROM daily_words dw
    -- Join to find words for the student's class
    LEFT JOIN daily_word_classes dwc ON dw.word_id = dwc.word_id
    -- Join to check the role of the word's owner
    LEFT JOIN users u ON dw.owner_id = u.user_id
    -- Left join to find words the student has already viewed
    LEFT JOIN student_viewed_words svw ON dw.word_id = svw.word_id AND svw.student_id = ?
    WHERE
        dw.is_active = 1
        AND svw.student_id IS NULL -- This is the key: only get words not in the viewed table for this student
        AND (
            dwc.class_id = ? -- Word is for the student's class
            OR u.role = 'super_admin' -- Or the word was created by a super admin (for everyone)
        )
    GROUP BY dw.word_id -- Use GROUP BY to avoid duplicates if a word is global and also assigned to the class
    ORDER BY dw.created_at DESC -- Get the latest words first
    LIMIT ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $student_id, $class_id, $display_limit);
$stmt->execute();
$words = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

echo json_encode($words);
?>