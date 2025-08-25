<?php
// api_get_leaderboard.php
session_start();
include 'includes/db.php';
include 'includes/auth-student.php';

header('Content-Type: application/json');

$student_id = $_SESSION['user_id'];
$leaderboard_data = [];

// This query finds all classmates, joins with their test data, and calculates their stats.
$sql = "
    SELECT
        u.user_id,
        u.name,
        u.photo,
        COUNT(at.attempt_id) AS tests_taken,
        COALESCE(AVG(at.score), 0) AS average_score,
        COALESCE(SUM(at.correct_answers), 0) as total_correct_answers
    FROM
        classmates c
    JOIN
        users u ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = u.user_id
    LEFT JOIN
        attempted_tests at ON u.user_id = at.student_id AND at.is_completed = 1
    WHERE
        ? IN(c.user1_id, c.user2_id)
    GROUP BY
        u.user_id, u.name, u.photo
    ORDER BY
        average_score DESC, tests_taken DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $student_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Round the average score for cleaner display
    $row['average_score'] = round($row['average_score'], 2);
    $leaderboard_data[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($leaderboard_data);
?>