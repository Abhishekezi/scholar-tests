<?php
// student/check-student.php
include 'admin/includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['mobile_number'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit();
}

$mobile = $_POST['mobile_number'];

$stmt = $conn->prepare("SELECT user_id, name FROM users WHERE mobile_number = ? AND role = 'student' LIMIT 1");
$stmt->bind_param("s", $mobile);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo json_encode(['status' => 'found', 'name' => htmlspecialchars($user['name']), 'user_id' => $user['user_id']]);
} else {
    echo json_encode(['status' => 'not_found']);
}
$stmt->close();
?>