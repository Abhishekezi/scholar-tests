<?php
// includes/student_dashboard_functions.php

// This function will fetch ALL data needed for the student dashboard.
function get_student_dashboard_data($conn, $student_id, $class_id) {
    
    $data = [
        'subjects' => [],
        'pending_requests' => [],
        'current_classmates' => [],
        'overall_progress' => 0,
        'chapters_completed' => 0,
        'tests_given' => 0
    ];

    if (!$student_id || !$class_id) {
        return $data; // Return default data if session is not set
    }
    
    // === FETCH SUBJECTS AND THEIR STATS ===
    $stmt_subjects = $conn->prepare("SELECT subject_id FROM subjects WHERE class_id = ? AND is_active = 1");
    $stmt_subjects->bind_param("i", $class_id);
    $stmt_subjects->execute();
    $result_subjects = $stmt_subjects->get_result();
    while ($row = $result_subjects->fetch_assoc()) {
        if (function_exists('get_subject_stats')) {
            $data['subjects'][] = get_subject_stats($conn, $row['subject_id'], $student_id, $class_id);
        }
    }
    $stmt_subjects->close();

    // === FETCH CLASSMATE DATA ===
    // Fetch pending requests
    $stmt_requests = $conn->prepare("SELECT r.request_id, u.user_id, u.name FROM classmate_requests r JOIN users u ON r.requester_user_id = u.user_id WHERE r.recipient_user_id = ? AND r.status = 'pending'");
    $stmt_requests->bind_param("i", $student_id);
    $stmt_requests->execute();
    $result_requests = $stmt_requests->get_result();
    while ($row = $result_requests->fetch_assoc()) {
        $data['pending_requests'][] = $row;
    }
    $stmt_requests->close();

    // Fetch confirmed classmates
    $stmt_classmates = $conn->prepare("SELECT u.user_id, u.name FROM classmates c JOIN users u ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = u.user_id WHERE ? IN (c.user1_id, c.user2_id)");
    $stmt_classmates->bind_param("ii", $student_id, $student_id);
    $stmt_classmates->execute();
    $result_classmates = $stmt_classmates->get_result();
    while ($row = $result_classmates->fetch_assoc()) {
        $data['current_classmates'][] = $row;
    }
    $stmt_classmates->close();

    // === FETCH OVERALL STATS ===
    // Get total tests given
    $stmt_tests = $conn->prepare("SELECT COUNT(*) AS total_tests FROM attempted_tests WHERE student_id = ?");
    $stmt_tests->bind_param("i", $student_id);
    $stmt_tests->execute();
    $data['tests_given'] = $stmt_tests->get_result()->fetch_assoc()['total_tests'] ?? 0;
    $stmt_tests->close();

    // MONU: START - Full logic for progress calculation is now included
    $stmt_total_chapters = $conn->prepare("SELECT COUNT(c.chapter_id) as total_chapters FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
    $stmt_total_chapters->bind_param("i", $class_id);
    $stmt_total_chapters->execute();
    $total_chapters_count = $stmt_total_chapters->get_result()->fetch_assoc()['total_chapters'] ?? 0;
    $stmt_total_chapters->close();

    if ($total_chapters_count > 0) {
        $chapter_weight = 100 / $total_chapters_count;
        $total_progress_contribution = 0;
        $chapters_completed_count = 0;

        $stmt_all_chapters = $conn->prepare("SELECT c.chapter_id FROM chapters c JOIN subjects s ON c.subject_id = s.subject_id WHERE s.class_id = ? AND c.is_active = 1");
        $stmt_all_chapters->bind_param("i", $class_id);
        $stmt_all_chapters->execute();
        $result_all_chapters = $stmt_all_chapters->get_result();
        
        while ($chapter = $result_all_chapters->fetch_assoc()) {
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
                
                $chapter_progress_percentage = ($correct_count / $total_questions) * 100;
                $total_progress_contribution += $chapter_weight * ($chapter_progress_percentage / 100);

                if ($chapter_progress_percentage >= 100) {
                    $chapters_completed_count++;
                }
            }
        }
        $stmt_all_chapters->close();
        $data['overall_progress'] = round($total_progress_contribution);
        $data['chapters_completed'] = $chapters_completed_count;
    }
    // MONU: END - Full logic included
    
    return $data;
}
?>