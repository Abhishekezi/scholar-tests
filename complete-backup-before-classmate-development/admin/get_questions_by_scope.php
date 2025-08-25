<?php
// admin/get_questions_by_scope.php - UPDATED to handle unmapped teachers

include 'includes/db.php';
include 'includes/auth.php';

header('Content-Type: application/json');

$allowed_roles = ['super_admin', 'sub_admin', 'institute', 'teacher'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$type = $_GET['type'] ?? '';
$questions = [];
$status = 'error';
$message = 'Invalid request type.';

// --- MODIFIED DATA SCOPING LOGIC ---
$logged_in_user_id = $_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];
$owner_id_to_filter_by = null;
$permission_to_view_admin_questions = false;

if ($logged_in_user_role === 'institute') {
    $owner_id_to_filter_by = $logged_in_user_id;
    // Check for the institute's permission
    $stmt_perm = mysqli_prepare($conn, "SELECT can_use_admin_questions FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_perm, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_perm);
    $result_perm = mysqli_stmt_get_result($stmt_perm);
    $perm_data = mysqli_fetch_assoc($result_perm);
    if ($perm_data && $perm_data['can_use_admin_questions'] == 1) {
        $permission_to_view_admin_questions = true;
    }

} elseif ($logged_in_user_role === 'teacher') {
    // --- MODIFIED LOGIC FOR UNMAPPED TEACHERS ---

    // First, get the teacher's own record to check for an institute_id
    $stmt_teacher = mysqli_prepare($conn, "SELECT institute_id FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_teacher, "i", $logged_in_user_id);
    mysqli_stmt_execute($stmt_teacher);
    $teacher_own_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_teacher));
    mysqli_stmt_close($stmt_teacher);

    if ($teacher_own_data && !empty($teacher_own_data['institute_id'])) {
        // CASE 1: Teacher IS mapped to an institute. Inherit permissions.
        $institute_id = $teacher_own_data['institute_id'];
        $owner_id_to_filter_by = $institute_id;

        // Check the permission flag on the parent institute's record
        $stmt_inst = mysqli_prepare($conn, "SELECT can_use_admin_questions FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt_inst, "i", $institute_id);
        mysqli_stmt_execute($stmt_inst);
        $institute_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_inst));
        mysqli_stmt_close($stmt_inst);

        if ($institute_data && $institute_data['can_use_admin_questions'] == 1) {
            $permission_to_view_admin_questions = true;
        }

    } else {
        // CASE 2: Teacher is NOT mapped. They can only see their own questions.
        $owner_id_to_filter_by = $logged_in_user_id;
        $permission_to_view_admin_questions = false; // Unmapped teachers cannot see admin questions
    }
    // --- END OF MODIFIED LOGIC ---
}

// Prepare the base query part for the owner filter
$owner_sql_clause = "";
$owner_params = [];
$owner_types = "";

if ($logged_in_user_role === 'super_admin' || $logged_in_user_role === 'sub_admin') {
    // Admins see all questions, so no owner filter is applied
} 
elseif ($permission_to_view_admin_questions) {
    // This user's institute has permission to view their own questions AND admin questions
    $owner_sql_clause = " AND (q.owner_id = ? OR q.owner_id IN (SELECT user_id FROM users WHERE role IN ('super_admin', 'sub_admin')))";
    $owner_params[] = $owner_id_to_filter_by;
    $owner_types = "i";
} 
elseif ($owner_id_to_filter_by !== null) {
    // This user can only see their own institute's questions (or their own if unmapped)
    $owner_sql_clause = " AND q.owner_id = ?";
    $owner_params[] = $owner_id_to_filter_by;
    $owner_types = "i";
} else {
    // Failsafe to ensure no data is leaked
     $owner_sql_clause = " AND 1=0";
}


// The rest of the file remains the same, but we need to ensure the alias 'q' is used for questions table
switch ($type) {
    case 'academic_chapter':
    case 'competitive_chapter':
        if (isset($_GET['chapter_id'])) {
            $chapter_id = (int)$_GET['chapter_id'];
            $sql = "SELECT q.question_id, q.question_text FROM questions q WHERE q.chapter_id = ? AND q.is_active = 1" . $owner_sql_clause . " ORDER BY q.question_id";
            $stmt = mysqli_prepare($conn, $sql);
            
            $params = array_merge([$chapter_id], $owner_params);
            $types = "i" . $owner_types;
            
            if (!empty($params)) {
                mysqli_stmt_bind_param($stmt, $types, ...$params);
            }
            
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
    case 'competitive_exam':
        if (isset($_GET['subject_id'])) {
            $subject_id = (int)$_GET['subject_id'];
            $sql_questions = "SELECT q.question_id, q.question_text, c.chapter_name FROM questions q JOIN chapters c ON q.chapter_id = c.chapter_id WHERE c.subject_id = ? AND q.is_active = 1" . $owner_sql_clause . " ORDER BY c.chapter_name, q.question_id";
            $stmt = mysqli_prepare($conn, $sql_questions);
            
            $params = array_merge([$subject_id], $owner_params);
            $types = "i" . $owner_types;

            if (!empty($params)) {
                 mysqli_stmt_bind_param($stmt, $types, ...$params);
            }
           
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