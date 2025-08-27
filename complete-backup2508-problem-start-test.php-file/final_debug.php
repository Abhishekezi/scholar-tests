<?php
// final_debug.php

// This forces all possible errors to be displayed on the screen.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Final Connection Test</h1>";
echo "<p>This script will test your `db.php` file in complete isolation.</p>";
echo "<hr>";

echo "<p><strong>Step 1: Attempting to include `admin/includes/db.php`...</strong></p>";

// This will try to load the file and catch any fatal error.
try {
    include 'admin/includes/db.php';
    echo "<p style='color:green; font-weight:bold;'>SUCCESS: `admin/includes/db.php` was included without a fatal error.</p>";
} catch (Throwable $t) {
    echo "<p style='color:red; font-weight:bold;'>FATAL ERROR CAUGHT: The `db.php` file caused a crash.</p>";
    echo "<pre>";
    print_r($t);
    echo "</pre>";
    die();
}

echo "<hr>";
echo "<p><strong>Step 2: Checking if the connection was created...</strong></p>";

if (isset($conn) && $conn instanceof mysqli) {
    echo "<p style='color:green; font-weight:bold;'>SUCCESS: The database connection variable `$conn` is valid.</p>";
    echo "<p><strong>Host Info:</strong> " . mysqli_get_host_info($conn) . "</p>";
} else {
     echo "<p style='color:red; font-weight:bold;'>ERROR: The `db.php` file was included, but it did not create a valid database connection variable named `$conn`.</p>";
}

echo "<hr>";
echo "<h2>Test Complete.</h2>";

?>