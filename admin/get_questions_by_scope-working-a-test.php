<?php
// admin/get_questions_by_scope.php - CORRECTED

include 'includes/db.php';
include 'includes/auth.php';

header('Content-Type: application/json');

// --- FIX #1: PERMISSION CHECK ---
// Allow all authorized roles to access this script.
$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$type = $_GET['type'] ?? '';
$questions = [];
$status = 'error';
$message = 'Invalid request type.';

// --- FIX #2: DATA SCOPING LOGIC ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];
$owner_id_to_filter_by = null;

if ($logged_in_user_role === 'super_admin' || $logged_in_user_role === 'sub_admin') {
    // Admins can see all questions, so no owner filter is needed.
} elseif ($logged_in_user_role === 'institute') {
    $owner_id_to_filter_by = $logged_in_user_id;
} elseif ($logged_in_user_role === 'teacher') {
    // For teachers, find their institute's ID to fetch questions from that owner.
    $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_teacher, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_teacher);
    $result_teacher = mysqli_stmt_get_result($stmt_teacher);
    $teacher_data = mysqli_fetch_assoc($result_teacher);
    if ($teacher_data && !empty($teacher_data['institute_id'])) {
        $owner_id_to_filter_by = $teacher_data['institute_id'];
    } else {
        $owner_id_to_filter_by = -1; // Teacher has no institute, can see no questions.
    }
}

// Prepare the base query part for the owner filter
$owner_sql_clause = "";
$owner_params = [];
$owner_types = "";
if ($owner_id_to_filter_by !== null) {
    $owner_sql_clause = " AND owner_id = ?";
    $owner_params[] = $owner_id_to_filter_by;
    $owner_types = "i";
}

switch ($type) {
    case 'academic_chapter':
        if (isset($_GET['chapter_id'])) {
            $chapter_id = (int)$_GET['chapter_id'];
            $sql = "SELECT question_id, question_text FROM questions WHERE chapter_id = ? AND is_active = 1" . $owner_sql_clause . " ORDER BY question_id";
            $stmt = mysqli_prepare($conn, $sql);
            
            $params = array_merge([$chapter_id], $owner_params);
            $types = "i" . $owner_types;
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $questions_data = mysqli_fetch_all($result, MYSQLI_ASSOC);
            $status = 'success';
            $message = 'Questions loaded.';
            $questions = [['chapter_name' => 'Chapter Questions', 'questions' => $questions_data]];
            mysqli_stmt_close($stmt);
        }
        break;

    case 'academic_subject':
        if (isset($_GET['subject_id'])) {
            $subject_id = (int)$_GET['subject_id'];
            // Fetch chapters belonging to the subject
            $sql_chapters = "SELECT chapter_id, chapter_name FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY chapter_name";
            // ... (The rest of this logic is complex and should also incorporate the owner_id filter on questions)
            // For simplicity, let's filter questions by subject directly
            $sql_questions = "SELECT q.question_id, q.question_text, c.chapter_name FROM questions q JOIN chapters c ON q.chapter_id = c.chapter_id WHERE c.subject_id = ? AND q.is_active = 1" . $owner_sql_clause . " ORDER BY c.chapter_name, q.question_id";
            $stmt = mysqli_prepare($conn, $sql_questions);
            
            $params = array_merge([$subject_id], $owner_params);
            $types = "i" . $owner_types;
            mysqli_stmt_bind_param($stmt, $types, ...$params);

            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $all_q = mysqli_fetch_all($result, MYSQLI_ASSOC);

            // Group questions by chapter
            $grouped_questions = [];
            foreach ($all_q as $q) {
                $grouped_questions[$q['chapter_name']][] = ['question_id' => $q['question_id'], 'question_text' => $q['question_text']];
            }

            foreach($grouped_questions as $chapter_name => $qs) {
                 $questions[] = [
                    'chapter_name' => $chapter_name,
                    'questions' => $qs
                ];
            }

            $status = 'success';
            $message = 'Questions loaded.';
        }
        break;
}

mysqli_close($conn);
echo json_encode(['status' => $status, 'message' => $message, 'data' => $questions]);
?>