<?php
/**
 * Email Service Class - Simplified SMTP
 * Sends emails directly via Gmail SMTP without external dependencies
 */

class EmailService {
    private $smtpHost = 'smtp.gmail.com';
    private $smtpPort = 465; // SSL port
    private $smtpUsername = 'vubostreaming@gmail.com';
    private $smtpPassword = 'hlrpfanifgrgvkbc'; // Remove spaces from app password
    private $fromEmail = 'vubostreaming@gmail.com';
    private $fromName = 'Vubo Streaming';
    
    /**
     * Send verification email with 6-digit code
     */
    public function sendVerificationEmail($toEmail, $code, $userName = '') {
        $subject = 'Verify Your Vubo Account';
        $message = $this->getVerificationEmailTemplate($code, $userName);
        
        return $this->sendEmail($toEmail, $subject, $message);
    }
    
    /**
     * Send welcome email after successful verification
     */
    public function sendWelcomeEmail($toEmail, $userName) {
        $subject = 'Welcome to Vubo!';
        $message = $this->getWelcomeEmailTemplate($userName);
        
        return $this->sendEmail($toEmail, $subject, $message);
    }
    
    /**
     * Send password reset email with 6-digit code
     */
    public function sendPasswordResetEmail($toEmail, $code, $userName = '') {
        $subject = 'Reset Your Vubo Password';
        $message = $this->getPasswordResetEmailTemplate($code, $userName);
        
        return $this->sendEmail($toEmail, $subject, $message);
    }
    
    /**
     * Send email using Gmail SMTP with SSL
     */
    private function sendEmail($to, $subject, $htmlMessage) {
        try {
            // Connect to Gmail SMTP server using SSL
            $smtp = @fsockopen('ssl://' . $this->smtpHost, $this->smtpPort, $errno, $errstr, 30);
            
            if (!$smtp) {
                error_log("SMTP Connection failed: $errstr ($errno)");
                return false;
            }
            
            // Read server response
            $response = fgets($smtp, 515);
            if (substr($response, 0, 3) != '220') {
                error_log("SMTP Error: $response");
                fclose($smtp);
                return false;
            }
            
            // Send EHLO
            fputs($smtp, "EHLO " . $this->smtpHost . "\r\n");
            $response = fgets($smtp, 515);
            
            // Skip additional EHLO responses
            while (substr($response, 3, 1) == '-') {
                $response = fgets($smtp, 515);
            }
            
            // Authenticate
            fputs($smtp, "AUTH LOGIN\r\n");
            fgets($smtp, 515);
            
            fputs($smtp, base64_encode($this->smtpUsername) . "\r\n");
            fgets($smtp, 515);
            
            fputs($smtp, base64_encode($this->smtpPassword) . "\r\n");
            $response = fgets($smtp, 515);
            
            if (substr($response, 0, 3) != '235') {
                error_log("SMTP Auth failed: $response");
                fclose($smtp);
                return false;
            }
            
            // Send MAIL FROM
            fputs($smtp, "MAIL FROM: <{$this->fromEmail}>\r\n");
            fgets($smtp, 515);
            
            // Send RCPT TO
            fputs($smtp, "RCPT TO: <$to>\r\n");
            fgets($smtp, 515);
            
            // Send DATA
            fputs($smtp, "DATA\r\n");
            fgets($smtp, 515);
            
            // Build email headers and body
            $boundary = md5(time());
            $headers = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "To: $to\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";
            
            $body = "--$boundary\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $body .= $htmlMessage . "\r\n";
            $body .= "--$boundary--\r\n";
            
            // Send email content
            fputs($smtp, $headers . $body . "\r\n.\r\n");
            $response = fgets($smtp, 515);
            
            // Send QUIT
            fputs($smtp, "QUIT\r\n");
            fclose($smtp);
            
            // Check if email was accepted
            if (substr($response, 0, 3) == '250') {
                return true;
            } else {
                error_log("SMTP Send failed: $response");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verification email HTML template
     */
    private function getVerificationEmailTemplate($code, $userName) {
        $greeting = $userName ? "Hi $userName," : "Hello,";
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { font-family: 'Inter', Arial, sans-serif; background-color: #0a0a0a; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background-color: #141414; }
                .header { background: linear-gradient(135deg, #E50914 0%, #B20710 100%); padding: 40px 20px; text-align: center; border-top-left-radius: 10px; border-top-right-radius: 10px; }
                .logo { color: white; font-size: 32px; font-weight: bold; margin: 0; }
                .content { padding: 40px 30px; color: #ffffff; }
                .code-box { background-color: #1a1a1a; border: 2px solid #E50914; border-radius: 8px; padding: 30px; text-align: center; margin: 30px 0; }
                .code { font-size: 36px; font-weight: bold; color: #E50914; letter-spacing: 8px; font-family: 'Courier New', monospace; }
                .footer { background-color: #0a0a0a; padding: 20px; text-align: center; color: #808080; font-size: 12px; border-bottom-left-radius: 10px; border-bottom-right-radius: 10px; }
                p { line-height: 1.6; color: #b3b3b3; }
                strong { color: #ffffff; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 class='logo'>VUBO</h1>
                </div>
                <div class='content'>
                    <h2 style='color: #ffffff; margin-top: 0;'>$greeting</h2>
                    <p>Thank you for signing up for Vubo! To complete your registration, please verify your email address.</p>
                    
                    <div class='code-box'>
                        <p style='margin: 0 0 10px 0; color: #b3b3b3;'>Your verification code is:</p>
                        <div class='code'>$code</div>
                    </div>
                    
                    <p><strong>This code will expire in 15 minutes.</strong></p>
                    <p>If you didn't create a Vubo account, please ignore this email.</p>
                    
                    <p style='margin-top: 30px;'>Best regards,<br><strong>The Vubo Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Vubo Streaming. All rights reserved.</p>
                    <p>This is an automated email. Please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Welcome email HTML template
     */
    private function getWelcomeEmailTemplate($userName) {
        $greeting = $userName ? "Hi $userName," : "Hello,";
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { font-family: 'Inter', Arial, sans-serif; background-color: #0a0a0a; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background-color: #141414; }
                .header { background: linear-gradient(135deg, #E50914 0%, #B20710 100%); padding: 40px 20px; text-align: center; border-top-left-radius: 10px; border-top-right-radius: 10px; }
                .logo { color: white; font-size: 32px; font-weight: bold; margin: 0; }
                .content { padding: 40px 30px; color: #ffffff; }
                .footer { background-color: #0a0a0a; padding: 20px; text-align: center; color: #808080; font-size: 12px; border-bottom-left-radius: 10px; border-bottom-right-radius: 10px; }
                p { line-height: 1.6; color: #b3b3b3; }
                strong { color: #ffffff; }
                .feature { background-color: #1a1a1a; padding: 15px; border-radius: 6px; margin: 10px 0; border-left: 3px solid #E50914; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 class='logo'>VUBO</h1>
                </div>
                <div class='content'>
                    <h2 style='color: #ffffff; margin-top: 0;'>Welcome to Vubo! 🎉</h2>
                    <p>$greeting</p>
                    <p>Your email has been successfully verified! You now have full access to Vubo's streaming platform.</p>
                    
                    <h3 style='color: #ffffff; margin-top: 30px;'>What's Next?</h3>
                    <div class='feature'>
                        <strong>🎬 Browse Movies & Series</strong><br>
                        Explore our collection of translated and international content
                    </div>
                    <div class='feature'>
                        <strong>📺 Watch with Local Voice-Over</strong><br>
                        Enjoy content dubbed by your favorite VJs
                    </div>
                    <div class='feature'>
                        <strong>⭐ Create Your List</strong><br>
                        Save your favorite movies and series
                    </div>
                    
                    <p style='margin-top: 30px;'>Enjoy your streaming experience!<br><strong>The Vubo Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Vubo Streaming. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Password reset email HTML template
     */
    private function getPasswordResetEmailTemplate($code, $userName) {
        $greeting = $userName ? "Hi $userName," : "Hello,";
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { font-family: 'Inter', Arial, sans-serif; background-color: #0a0a0a; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background-color: #141414; }
                .header { background: linear-gradient(135deg, #E50914 0%, #B20710 100%); padding: 40px 20px; text-align: center; border-top-left-radius: 10px; border-top-right-radius: 10px; }
                .logo { color: white; font-size: 32px; font-weight: bold; margin: 0; }
                .content { padding: 40px 30px; color: #ffffff; }
                .code-box { background-color: #1a1a1a; border: 2px solid #E50914; border-radius: 8px; padding: 30px; text-align: center; margin: 30px 0; }
                .code { font-size: 36px; font-weight: bold; color: #E50914; letter-spacing: 8px; font-family: 'Courier New', monospace; }
                .footer { background-color: #0a0a0a; padding: 20px; text-align: center; color: #808080; font-size: 12px; border-bottom-left-radius: 10px; border-bottom-right-radius: 10px; }
                .warning { background-color: #2a1a1a; border-left: 4px solid #E50914; padding: 15px; margin: 20px 0; border-radius: 4px; }
                p { line-height: 1.6; color: #b3b3b3; }
                strong { color: #ffffff; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 class='logo'>VUBO</h1>
                </div>
                <div class='content'>
                    <h2 style='color: #ffffff; margin-top: 0;'>$greeting</h2>
                    <p>We received a request to reset your Vubo account password.</p>
                    
                    <div class='code-box'>
                        <p style='margin: 0 0 10px 0; color: #b3b3b3;'>Your password reset code is:</p>
                        <div class='code'>$code</div>
                    </div>
                    
                    <p><strong>This code will expire in 30 minutes.</strong></p>
                    
                    <div class='warning'>
                        <p style='margin: 0; color: #ffffff;'><strong>⚠️ Security Notice</strong></p>
                        <p style='margin: 5px 0 0 0;'>If you didn't request a password reset, please ignore this email. Your password will remain unchanged.</p>
                    </div>
                    
                    <p style='margin-top: 30px;'>Best regards,<br><strong>The Vubo Team</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Vubo Streaming. All rights reserved.</p>
                    <p>This is an automated email. Please do not reply.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
?>
