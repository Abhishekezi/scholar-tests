<?php
// student/includes/auth-student.php
// This file is used to authenticate student users and protect student-facing pages.

//session_start();

// Redirect to login if not logged in or not a student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: student-login.php");
    exit();
}
?>
