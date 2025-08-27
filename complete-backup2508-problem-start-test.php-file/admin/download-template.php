<?php
// admin/download-template.php
// This script forces the browser to download the student CSV template.

// The path to your template file, relative to this script's location.
//$file_path = 'templates/student_template.csv';
$file_path = 'student_template.csv';
$output_filename = 'student_template.csv';

// Check if the file exists and is readable.
if (file_exists($file_path) && is_readable($file_path)) {
    // Set the proper headers to force a download
    header('Content-Description: File Transfer');
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $output_filename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    
    // Clear output buffer
    ob_clean();
    flush();
    
    // Read the file and send it to the browser
    readfile($file_path);
    exit;
} else {
    // If the file doesn't exist, provide a clear error message.
    die("Error: The template file could not be found at the expected location.");
}
?>