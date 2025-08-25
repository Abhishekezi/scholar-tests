<?php
// cron/daily_challenge_generator.php
// This script is meant to be run automatically by a cron job on your server.
// It creates a daily challenge test for each active class and notifies the students.

// Set the correct timezone. This is crucial for cron jobs.
date_default_timezone_set('Asia/Kolkata');

// We need to figure out the path to the db.php file from this cron script's location.
// The __DIR__ constant gives the directory of the current file (e.g., /var/www/html/scholar/cron)
// We need to go one level up '..' to get to the project root.
include __DIR__ . '/../includes/db.php';

echo "--- Daily Challenge Generator Started at " . date('Y-m-d H:i:s') . " ---\n";

// --- Configuration ---
define('NUM_QUESTIONS_PER_CHALLENGE', 5); // How many questions in each challenge

try {
    // --- Step 1: Find all classes that have active students ---
    $sql_classes = "SELECT DISTINCT class FROM users WHERE role = 'student' AND is_active = 1 AND class IS NOT NULL";
    $result_classes = $conn->query($sql_classes);

    if ($result_classes->num_rows === 0) {
        echo "No active classes with students found. Exiting.\n";
        exit;
    }

    $classes_to_process = $result_classes->fetch_all(MYSQLI_ASSOC);
    echo "Found " . count($classes_to_process) . " class(es) to process.\n";

    // --- Step 2: Loop through each class and create a challenge ---
    foreach ($classes_to_process as $class_row) {
        $class_id = $class_row['class'];
        echo "\nProcessing Class ID: {$class_id}...\n";

        // MONU: FIX - Assign the constant to a variable to be passed by reference
        $num_questions = NUM_QUESTIONS_PER_CHALLENGE;

        // --- Step 2a: Find a random, suitable chapter for this class ---
        $sql_chapter = "
            SELECT 
                c.chapter_id, 
                c.chapter_name, 
                s.subject_id, 
                cl.board_id
            FROM chapters c
            JOIN subjects s ON c.subject_id = s.subject_id
            JOIN classes cl ON s.class_id = cl.class_id
            JOIN (
                SELECT chapter_id, COUNT(*) as q_count 
                FROM questions 
                WHERE is_active = 1 
                GROUP BY chapter_id
            ) AS q_counts ON c.chapter_id = q_counts.chapter_id
            WHERE s.class_id = ? AND c.is_active = 1 AND q_counts.q_count >= ?
            ORDER BY RAND()
            LIMIT 1
        ";

        $stmt_chapter = $conn->prepare($sql_chapter);
        // MONU: FIX - Use the new $num_questions variable here
        $stmt_chapter->bind_param("ii", $class_id, $num_questions);
        $stmt_chapter->execute();
        $result_chapter = $stmt_chapter->get_result();

        if ($result_chapter->num_rows === 0) {
            echo "  - No suitable chapter with enough questions found for Class ID {$class_id}. Skipping.\n";
            continue;
        }

        $chapter_data = $result_chapter->fetch_assoc();
        $chapter_id = $chapter_data['chapter_id'];
        $chapter_name = $chapter_data['chapter_name'];
        echo "  - Selected Chapter: '{$chapter_name}' (ID: {$chapter_id})\n";
        $stmt_chapter->close();

        // --- Step 2b: Get random questions from the selected chapter ---
        $sql_questions = "SELECT question_id FROM questions WHERE chapter_id = ? AND is_active = 1 ORDER BY RAND() LIMIT ?";
        $stmt_questions = $conn->prepare($sql_questions);
        // MONU: FIX - Use the new $num_questions variable here as well
        $stmt_questions->bind_param("ii", $chapter_id, $num_questions);
        $stmt_questions->execute();
        $result_questions = $stmt_questions->get_result();
        $question_ids = array_column($result_questions->fetch_all(MYSQLI_ASSOC), 'question_id');
        $stmt_questions->close();
        
        echo "  - Selected " . count($question_ids) . " random questions.\n";

        // --- Step 2c: Create the new test record and notifications within a transaction ---
        $conn->begin_transaction();
        
        try {
            // Create the test
            $test_name = "Daily Challenge: " . $chapter_name . " - " . date('d M Y');
            $duration = $num_questions * 2; // 2 minutes per question
            
            $sql_insert_test = "
                INSERT INTO tests (test_name, test_type, duration_minutes, num_questions_to_display, board_id, class_id, subject_id, chapter_id, is_active, created_by_user_id) 
                VALUES (?, 'academic_chapter', ?, ?, ?, ?, ?, ?, 1, 1)
            ";
            $stmt_insert_test = $conn->prepare($sql_insert_test);
            // MONU: FIX - And use the $num_questions variable here for the third time
            $stmt_insert_test->bind_param("siiiiii", $test_name, $duration, $num_questions, $chapter_data['board_id'], $class_id, $chapter_data['subject_id'], $chapter_id);
            $stmt_insert_test->execute();
            
            $new_test_id = $conn->insert_id;
            echo "  - Created new test with ID: {$new_test_id}\n";
            $stmt_insert_test->close();

            // Link the questions to the test
            $sql_link_q = "INSERT INTO test_questions (test_id, question_id) VALUES (?, ?)";
            $stmt_link_q = $conn->prepare($sql_link_q);
            foreach ($question_ids as $q_id) {
                $stmt_link_q->bind_param("ii", $new_test_id, $q_id);
                $stmt_link_q->execute();
            }
            $stmt_link_q->close();

            // Find all students in this class
            $sql_students = "SELECT user_id FROM users WHERE class = ? AND is_active = 1 AND role = 'student'";
            $stmt_students = $conn->prepare($sql_students);
            $stmt_students->bind_param("i", $class_id);
            $stmt_students->execute();
            $result_students = $stmt_students->get_result();
            $students = $result_students->fetch_all(MYSQLI_ASSOC);
            $stmt_students->close();

            // Create a notification for each student
            $notification_message = "Your new daily challenge '{$chapter_name}' is ready!";
            $notification_link = "start-test.php?test_id={$new_test_id}";
            
            $sql_notify = "INSERT INTO notifications (user_id, message, link_url) VALUES (?, ?, ?)";
            $stmt_notify = $conn->prepare($sql_notify);
            foreach ($students as $student) {
                $stmt_notify->bind_param("iss", $student['user_id'], $notification_message, $notification_link);
                $stmt_notify->execute();
            }
            $stmt_notify->close();
            
            echo "  - Created notifications for " . count($students) . " students.\n";

            $conn->commit();
            echo "  - Successfully committed changes for Class ID {$class_id}.\n";

        } catch (Exception $e) {
            $conn->rollback();
            echo "  - ERROR creating challenge for Class ID {$class_id}: " . $e->getMessage() . ". Rolling back.\n";
        }
    }

} catch (Exception $e) {
    echo "A critical error occurred: " . $e->getMessage() . "\n";
}

echo "--- Daily Challenge Generator Finished at " . date('Y-m-d H:i:s') . " ---\n";
$conn->close();

?>