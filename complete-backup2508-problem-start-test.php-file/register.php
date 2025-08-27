// On your student registration page, AFTER a new user is successfully created...

$newUserEmail = $_POST['email']; // The email they just registered with
$newUserId = $conn->insert_id; // The ID of the newly created user
$newUserClassId = $_POST['class']; // The class they registered for

// Check for pending invitations for this email
$stmt_check = $conn->prepare(
    "SELECT request_id, requester_user_id 
     FROM classmate_requests 
     WHERE recipient_email = ? AND status = 'pending' AND recipient_user_id IS NULL"
);
$stmt_check->bind_param("s", $newUserEmail);
$stmt_check->execute();
$result = $stmt_check->get_result();

while ($request = $result->fetch_assoc()) {
    $requester_id = $request['requester_user_id'];
    
    // Get the requester's class to ensure they are in the same class
    $stmt_req_class = $conn->prepare("SELECT class FROM users WHERE user_id = ?");
    $stmt_req_class->bind_param("i", $requester_id);
    $stmt_req_class->execute();
    $requester_class_id = $stmt_req_class->get_result()->fetch_assoc()['class'];
    $stmt_req_class->close();

    if ($requester_class_id == $newUserClassId) {
        // The requester is in the same class, so update the request
        $stmt_update = $conn->prepare(
            "UPDATE classmate_requests 
             SET recipient_user_id = ? 
             WHERE request_id = ?"
        );
        $stmt_update->bind_param("ii", $newUserId, $request['request_id']);
        $stmt_update->execute();
        $stmt_update->close();
    } else {
        // Optional: Requester is in a different class, so we can decline the old request
        $stmt_decline = $conn->prepare(
            "UPDATE classmate_requests SET status = 'declined' WHERE request_id = ?"
        );
        $stmt_decline->bind_param("i", $request['request_id']);
        $stmt_decline->execute();
        $stmt_decline->close();
    }
}
$stmt_check->close();