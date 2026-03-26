<?php
// email_config.php - Email configuration for sending reset links
require_once 'phpmailer/src/Exception.php';
require_once 'phpmailer/src/PHPMailer.php';
require_once 'phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendResetEmail($toEmail, $userName, $resetLink) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - Configure for your email provider
        $mail->SMTPDebug = 0;                      // 0 = no debug, 2 = debug output
        $mail->isSMTP();                           
        $mail->Host       = 'smtp.gmail.com';      // SMTP server (for Gmail)
        $mail->SMTPAuth   = true;                  
        $mail->Username   = 'lodumemmanuel2@gmail.com'; // Your email
        $mail->Password   = '3135 6692 0667 0639';    // Use App Password for Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('lodumemmanuel2@gmail.com', 'Attendance System');
        $mail->addAddress($toEmail, $userName);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - Attendance System';
        $mail->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; text-align: center; border-radius: 10px 10px 0 0; color: white; }
                    .content { padding: 20px; }
                    .button { display: inline-block; padding: 12px 24px; background: #1f6fd0; color: white; text-decoration: none; border-radius: 50px; margin: 20px 0; }
                    .footer { font-size: 12px; text-align: center; color: #999; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
                    .warning { color: #ff9800; font-size: 12px; margin-top: 10px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>📋 Attendance System</h2>
                    </div>
                    <div class='content'>
                        <p>Hello <strong>" . htmlspecialchars($userName) . "</strong>,</p>
                        <p>We received a request to reset your password for your Attendance System account.</p>
                        <p>Click the button below to set a new password:</p>
                        <div style='text-align: center;'>
                            <a href='" . $resetLink . "' class='button' style='background: #1f6fd0; color: white; padding: 12px 24px; text-decoration: none; border-radius: 50px; display: inline-block;'>Reset Password</a>
                        </div>
                        <p>Or copy and paste this link into your browser:</p>
                        <p><a href='" . $resetLink . "'>" . $resetLink . "</a></p>
                        <div class='warning'>
                            <strong>⚠️ This link will expire in 24 hours.</strong>
                        </div>
                        <p>If you did not request a password reset, please ignore this email or contact support.</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; " . date('Y') . " Attendance Management System. All rights reserved.</p>
                        <p>This is an automated message, please do not reply.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        $mail->AltBody = "Hello $userName,\n\nWe received a request to reset your password.\n\nClick this link to reset your password: $resetLink\n\nThis link expires in 24 hours.\n\nIf you did not request this, please ignore this email.";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}
?>