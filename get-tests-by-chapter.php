<?php
// student/get-tests-by-chapter.php
// AJAX endpoint to fetch tests based on chapter ID

error_reporting(E_ALL);
ini_set('display_errors', 0); // Crucial: Hide PHP errors from direct output for JSON responses
session_start();
header('Content-Type: application/json');

try {
    // Check if a student is logged in
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        throw new Exception('Unauthorized access.');
    }

    // Corrected include path. Assumes this file is in 'student/' and 'admin/' is a sibling.
    include 'includes/db.php';

    if (!isset($conn) || !is_object($conn) || mysqli_connect_errno()) {
        throw new Exception('Database connection failed.');
    }

    $chapter_id = $_GET['chapter_id'] ?? null;
    $tests = [];

    if (!$chapter_id) {
        throw new Exception('Chapter ID not provided.');
    }

    $sql = "SELECT test_id, test_name, duration_minutes, num_questions_to_display FROM tests WHERE chapter_id = ? AND is_active = 1 ORDER BY test_name";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $chapter_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $tests[] = $row;
        }
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        echo json_encode(['status' => 'success', 'tests' => $tests]);
    } else {
        throw new Exception('Failed to execute statement: ' . mysqli_error($conn));
    }

} catch (Exception $e) {
    // Catch any exception and return a clean JSON error
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>