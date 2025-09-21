<?php

require_once 'TemplateEngine.php';

/**
 * Email Service
 * Handles email composition, template processing, and SMTP delivery
 */
class EmailService
{
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $smtpEncryption;
    private $fromEmail;
    private $fromName;
    private $subjectTemplate;
    private $logger;
    private $templateEngine;
    private $config;

    public function __construct($config, $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
        $this->templateEngine = new TemplateEngine();
        
        // SMTP Configuration
        $this->smtpHost = $config['email']['smtp_host'];
        $this->smtpPort = $config['email']['smtp_port'];
        $this->smtpUsername = $config['email']['smtp_username'];
        $this->smtpPassword = $config['email']['smtp_password'];
        $this->smtpEncryption = $config['email']['smtp_encryption'];
        $this->fromEmail = $config['email']['from_email'];
        $this->fromName = $config['email']['from_name'];
        $this->subjectTemplate = $config['email']['subject_template'];
    }

    /**
     * Send contrast coverage notification email to a resident
     */
    public function sendContrastNotification($resident, $assignment)
    {
        $this->logger->info("Preparing to send email to {$resident['FirstName']} {$resident['LastName']}");

        try {
            // Prepare template variables
            $templateVars = $this->prepareTemplateVariables($resident, $assignment);
            
            // Get email address
            $recipientEmail = $this->getResidentEmail($resident);
            if (!$recipientEmail) {
                $this->logger->warning("No email address found for resident: {$resident['FirstName']} {$resident['LastName']}");
                return false;
            }

            // Generate subject
            $subject = $this->templateEngine->render($this->subjectTemplate, $templateVars);
            
            // Load and render email templates
            $htmlTemplate = file_get_contents(__DIR__ . '/../templates/contrast_notification.html');
            $textTemplate = file_get_contents(__DIR__ . '/../templates/contrast_notification.txt');
            
            if (!$htmlTemplate || !$textTemplate) {
                throw new Exception('Could not load email templates');
            }
            
            $htmlBody = $this->templateEngine->render($htmlTemplate, $templateVars);
            $textBody = $this->templateEngine->render($textTemplate, $templateVars);

            // Send email
            $result = $this->sendEmail(
                $recipientEmail,
                "{$resident['FirstName']} {$resident['LastName']}",
                $subject,
                $htmlBody,
                $textBody
            );

            if ($result) {
                $this->logger->info("Successfully sent email to {$resident['FirstName']} {$resident['LastName']} ({$recipientEmail})");
            } else {
                $this->logger->error("Failed to send email to {$resident['FirstName']} {$resident['LastName']} ({$recipientEmail})");
            }

            return $result;
        } catch (Exception $e) {
            $this->logger->error("Error sending email to {$resident['FirstName']} {$resident['LastName']}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Prepare template variables for email
     */
    private function prepareTemplateVariables($resident, $assignment)
    {
        $date = new DateTime($assignment['Date']);
        $shiftStart = $assignment['StartTime'] ?? 'Not specified';
        $shiftEnd = $assignment['EndTime'] ?? 'Not specified';
        
        return [
            'resident_name' => trim("{$resident['FirstName']} {$resident['LastName']}"),
            'date' => $date->format('l, F j, Y'),
            'location' => $assignment['LocationName'] ?? $assignment['Location'] ?? 'Not specified',
            'shift_start' => $shiftStart,
            'shift_end' => $shiftEnd,
            'rotation' => $assignment['Rotation'] ?? null,
            'service' => $assignment['ServiceName'] ?? $assignment['Service'] ?? null,
            'notes' => $assignment['Notes'] ?? null,
            'timestamp' => date('Y-m-d H:i:s T'),
            'task_name' => $assignment['TaskName'] ?? 'Contrast Coverage',
        ];
    }

    /**
     * Extract email address from resident data
     */
    private function getResidentEmail($resident)
    {
        // Try multiple possible email fields
        $emailFields = ['Email', 'EmailAddress', 'PrimaryEmail', 'WorkEmail'];
        
        foreach ($emailFields as $field) {
            if (!empty($resident[$field])) {
                $email = trim($resident[$field]);
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return $email;
                }
            }
        }
        
        return null;
    }

    /**
     * Send email using PHP's built-in mail function with SMTP
     */
    private function sendEmail($toEmail, $toName, $subject, $htmlBody, $textBody)
    {
        // Create unique boundary for multipart message
        $boundary = uniqid('boundary_');
        
        // Email headers
        $headers = [
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            "From: {$this->fromName} <{$this->fromEmail}>",
            "Reply-To: {$this->fromEmail}",
            "X-Mailer: PHP/" . phpversion(),
            "Date: " . date('r'),
        ];

        // Email body (multipart)
        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $textBody . "\r\n\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $htmlBody . "\r\n\r\n";
        
        $body .= "--{$boundary}--";

        // Configure PHP mail to use SMTP
        $this->configureSMTP();

        // Send the email
        $result = mail($toEmail, $subject, $body, implode("\r\n", $headers));
        
        return $result;
    }

    /**
     * Configure SMTP settings for PHP mail()
     */
    private function configureSMTP()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows SMTP configuration
            ini_set('SMTP', $this->smtpHost);
            ini_set('smtp_port', $this->smtpPort);
            ini_set('sendmail_from', $this->fromEmail);
        } else {
            // Unix/Linux sendmail configuration
            $sendmailPath = "/usr/sbin/sendmail -t -i";
            ini_set('sendmail_path', $sendmailPath);
        }
    }

    /**
     * Send test email to verify configuration
     */
    public function sendTestEmail($testEmail)
    {
        $this->logger->info("Sending test email to: {$testEmail}");
        
        $templateVars = [
            'resident_name' => 'Test Resident',
            'date' => date('l, F j, Y'),
            'location' => 'Test Location',
            'shift_start' => '07:00',
            'shift_end' => '17:00',
            'rotation' => 'Test Rotation',
            'service' => 'Test Service',
            'notes' => 'This is a test email to verify the email system is working correctly.',
            'timestamp' => date('Y-m-d H:i:s T'),
            'task_name' => 'Test Contrast Coverage',
        ];

        try {
            // Load templates
            $htmlTemplate = file_get_contents(__DIR__ . '/../templates/contrast_notification.html');
            $textTemplate = file_get_contents(__DIR__ . '/../templates/contrast_notification.txt');
            
            if (!$htmlTemplate || !$textTemplate) {
                throw new Exception('Could not load email templates');
            }
            
            $htmlBody = $this->templateEngine->render($htmlTemplate, $templateVars);
            $textBody = $this->templateEngine->render($textTemplate, $templateVars);
            $subject = 'Test: ' . $this->templateEngine->render($this->subjectTemplate, $templateVars);

            $result = $this->sendEmail($testEmail, 'Test Recipient', $subject, $htmlBody, $textBody);
            
            if ($result) {
                $this->logger->info("Test email sent successfully");
            } else {
                $this->logger->error("Failed to send test email");
            }
            
            return $result;
        } catch (Exception $e) {
            $this->logger->error("Error sending test email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate email configuration
     */
    public function validateConfiguration()
    {
        $errors = [];
        
        if (empty($this->smtpHost)) {
            $errors[] = 'SMTP host is not configured';
        }
        
        if (empty($this->smtpPort)) {
            $errors[] = 'SMTP port is not configured';
        }
        
        if (empty($this->fromEmail)) {
            $errors[] = 'From email is not configured';
        } elseif (!filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'From email is not valid';
        }
        
        if (!empty($errors)) {
            $this->logger->error('Email configuration errors: ' . implode(', ', $errors));
            return false;
        }
        
        $this->logger->info('Email configuration is valid');
        return true;
    }
}
