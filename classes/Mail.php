<?php
require_once __DIR__ . '/../vendor/autoload.php'; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mail
{
    protected $to;
    protected $subject;
    protected $body;
    protected $fromEmail;
    protected $fromName;

    public function to($email)
    {
        $this->to = $email;
        return $this;
    }

    public function subject($subject)
    {
        $this->subject = $subject;
        return $this;
    }

    public function body($body)
    {
        $this->body = $body;
        return $this;
    }

    public function from($email, $name = '')
    {
        $this->fromEmail = $email;
        $this->fromName = $name;
        return $this;
    }

    public function send()
    {
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.yourdomain.com';  // Replace with your SMTP server
            $mail->SMTPAuth   = true;
            $mail->Username   = 'your@email.com';       // SMTP username
            $mail->Password   = 'yourpassword';         // SMTP password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // or PHPMailer::ENCRYPTION_SMTPS
            $mail->Port       = 587;                     // or 465 for SMTPS

            // Recipients
            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($this->to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $this->subject;
            $mail->Body    = $this->body;

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mailer Error: {$mail->ErrorInfo}");
            return false;
        }
    }
}
