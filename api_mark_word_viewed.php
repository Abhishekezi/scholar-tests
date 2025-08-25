<?php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['word_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$student_id = $_SESSION['user_id'];
$word_id = (int)$_POST['word_id'];

// Use INSERT IGNORE to safely insert without causing an error if the record already exists.
// This prevents issues if a user clicks the same word twice quickly.
$sql = "INSERT IGNORE INTO student_viewed_words (student_id, word_id) VALUES (?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $student_id, $word_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Could not record view.']);
}

$stmt->close();
$conn->close();
?>