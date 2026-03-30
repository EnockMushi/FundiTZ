<?php
// includes/mailer.php - Email sending functionality
// Enock Made this site!

// Use PHPMailer classes for sending emails
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include Composer autoloader to load dependencies
// Ensure you run `composer require phpmailer/phpmailer`
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Send an email using PHPMailer
 * 
 * @param string $to_email Recipient's email address
 * @param string $to_name Recipient's name
 * @param string $subject Email subject line
 * @param string $body_html Email body content (HTML supported)
 * @return bool True on success, false on failure
 */
function send_mail($to_email, $to_name, $subject, $body_html) {
    // Create a new PHPMailer instance
    // Passing true enables exceptions
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - customize for your SMTP provider
        // Set mailer to use SMTP
        $mail->isSMTP();
        
        // Specify main and backup SMTP servers
        $mail->Host = 'smtp.example.com';
        
        // Enable SMTP authentication
        $mail->SMTPAuth = true;
        
        // SMTP username
        $mail->Username = 'user@example.com';
        
        // SMTP password
        $mail->Password = 'change_this_password';
        
        // Enable TLS encryption
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        
        // TCP port to connect to
        $mail->Port = 587;

        // Recipients
        // Set sender email and name
        $mail->setFrom('no-reply@fundi.local', 'FUNDI TZ');
        
        // Add a recipient
        $mail->addAddress($to_email, $to_name);

        // Content
        // Set email format to HTML
        $mail->isHTML(true);
        
        // Set email subject
        $mail->Subject = $subject;
        
        // Set email body
        $mail->Body = $body_html;

        // Send the email
        $mail->send();
        
        // Return true on success
        return true;
        
    } catch (Exception $e) {
        // Log error message if sending fails
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        
        // Return false on failure
        return false;
    }
}
// Enock Made this site!
?>