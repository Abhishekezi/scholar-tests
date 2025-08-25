<?php
// admin/includes/db.php

$host = 'localhost'; // Your database host
$db   = 'scholar-new'; // Your database name
$user = 'root'; // Your database username
$pass = ''; // Your database password

// Create connection
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    // In a real application, log this error to a file, don't display to user.
    error_log("Failed to connect to MySQL: " . mysqli_connect_error(), 0);
    die("Database connection failed. Please try again later.");
}

// Set charset to UTF-8 for proper character handling
mysqli_set_charset($conn, "utf8");

// IMPORTANT: Do NOT close the connection here.
// It will be closed in footer.php after all content is rendered.
?>
