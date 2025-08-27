<?php
// includes/mail_helper.php

// You need to install PHPMailer, e.g., via composer: composer require phpmailer/phpmailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Adjust this path if you don't use Composer's autoloading

function sendInvitationEmail($recipient_email, $requester_name) {
    $mail = new PHPMailer(true);

    try {
        // --- Server settings ---
        // IMPORTANT: Replace with your actual SMTP credentials
        $mail->isSMTP();
        $mail->Host       = 'smtp.example.com'; // Your SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your_email@example.com'; // Your SMTP username
        $mail->Password   = 'your_smtp_password';     // Your SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // --- Recipients ---
        $mail->setFrom('no-reply@scholartests.com', 'ScholarTests');
        $mail->addAddress($recipient_email);

        // --- Content ---
        $mail->isHTML(true);
        $mail->Subject = 'Your friend has invited you to join ScholarTests!';
        
        $body = "
            <html>
            <body>
                <h2>Hi there!</h2>
                <p>Your friend, <strong>" . htmlspecialchars($requester_name) . "</strong>, has invited you to join them on ScholarTests to practice and compete together.</p>
                <p>ScholarTests is a platform for students to take practice tests, challenge classmates, and track their progress.</p>
                <p>Click the link below to sign up and automatically connect with your friend:</p>
                <p><a href='http://yourwebsite.com/register.php?invite_email=" . urlencode($recipient_email) . "'>Join ScholarTests Now!</a></p>
                <p>We look forward to seeing you!</p>
                <p><em>- The ScholarTests Team</em></p>
            </body>
            </html>
        ";
        
        $mail->Body    = $body;
        $mail->AltBody = "Hi there! Your friend, " . htmlspecialchars($requester_name) . ", has invited you to join them on ScholarTests. Please visit http://yourwebsite.com/register.php to sign up.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // You can log the error for debugging
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>