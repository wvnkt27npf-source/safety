<?php

class Mailer {
    private $db;
    private $settings;
    private $siteName;

    public function __construct(CsvDatabase $db) {
        $this->db = $db;
        $emailSettings = $db->getAll('email_settings');
        $this->settings = !empty($emailSettings) ? $emailSettings[0] : [];
        $_siteSettings = $db->getAll('site_settings');
        $siteSettings = !empty($_siteSettings) ? $_siteSettings[0] : [];
        $this->siteName = $siteSettings['site_name'] ?? 'SafeCore Safety Academy';
    }

    public function isActive(): bool {
        return ($this->settings['is_active'] ?? 'false') === 'true';
    }

    public function isTypeEnabled(string $type): bool {
        if (!$this->isActive()) return false;
        $field = 'enable_' . $type;
        return ($this->settings[$field] ?? 'true') === 'true';
    }

    public function send(string $to, string $subject, string $htmlBody): array {
        if (!$this->isActive()) {
            return ['success' => false, 'error' => 'Email is not active'];
        }

        $host = $this->settings['smtp_host'] ?? '';
        $port = intval($this->settings['smtp_port'] ?? 587);
        $user = $this->settings['smtp_user'] ?? '';
        $pass = $this->settings['smtp_password'] ?? '';
        $fromEmail = $this->settings['from_email'] ?? $user;
        $fromName = $this->settings['from_name'] ?? $this->siteName;

        if (empty($host) || empty($user) || empty($pass)) {
            return ['success' => false, 'error' => 'SMTP not configured'];
        }

        try {
            $result = $this->sendViaSMTP($host, $port, $user, $pass, $fromEmail, $fromName, $to, $subject, $htmlBody);
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendViaSMTP(string $host, int $port, string $user, string $pass, string $fromEmail, string $fromName, string $to, string $subject, string $body): array {
        $secure = ($port === 465) ? 'ssl' : 'tls';
        $protocol = ($port === 465) ? 'ssl://' : '';
        $socket = @fsockopen($protocol . $host, $port, $errno, $errstr, 15);

        if (!$socket) {
            return ['success' => false, 'error' => "Connection failed: $errstr ($errno)"];
        }

        stream_set_timeout($socket, 15);

        $response = $this->readResponse($socket);
        if (strpos($response, '220') !== 0) {
            fclose($socket);
            return ['success' => false, 'error' => 'Server did not respond with 220'];
        }

        $this->sendCommand($socket, "EHLO " . gethostname());
        $this->readResponse($socket);

        if ($secure === 'tls' && $port !== 465) {
            $this->sendCommand($socket, "STARTTLS");
            $tlsResp = $this->readResponse($socket);
            if (strpos($tlsResp, '220') !== 0) {
                fclose($socket);
                return ['success' => false, 'error' => 'STARTTLS failed'];
            }
            $cryptoResult = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$cryptoResult) {
                fclose($socket);
                return ['success' => false, 'error' => 'TLS encryption failed'];
            }
            $this->sendCommand($socket, "EHLO " . gethostname());
            $this->readResponse($socket);
        }

        $this->sendCommand($socket, "AUTH LOGIN");
        $authResp = $this->readResponse($socket);
        if (strpos($authResp, '334') !== 0) {
            fclose($socket);
            return ['success' => false, 'error' => 'AUTH LOGIN not supported'];
        }

        $this->sendCommand($socket, base64_encode($user));
        $this->readResponse($socket);

        $this->sendCommand($socket, base64_encode($pass));
        $passResp = $this->readResponse($socket);
        if (strpos($passResp, '235') !== 0) {
            fclose($socket);
            return ['success' => false, 'error' => 'Authentication failed'];
        }

        $this->sendCommand($socket, "MAIL FROM:<$fromEmail>");
        $this->readResponse($socket);

        $this->sendCommand($socket, "RCPT TO:<$to>");
        $rcptResp = $this->readResponse($socket);
        if (strpos($rcptResp, '250') !== 0) {
            fclose($socket);
            return ['success' => false, 'error' => 'Recipient rejected'];
        }

        $this->sendCommand($socket, "DATA");
        $dataResp = $this->readResponse($socket);
        if (strpos($dataResp, '354') !== 0) {
            fclose($socket);
            return ['success' => false, 'error' => 'DATA command failed'];
        }

        $boundary = md5(uniqid(time()));
        $headers = "From: $fromName <$fromEmail>\r\n";
        $headers .= "To: $to\r\n";
        $headers .= "Subject: $subject\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "Message-ID: <" . uniqid() . "@" . gethostname() . ">\r\n";

        $message = $headers . "\r\n" . $body . "\r\n.\r\n";
        fwrite($socket, $message);
        $sendResp = $this->readResponse($socket);

        $this->sendCommand($socket, "QUIT");
        fclose($socket);

        if (strpos($sendResp, '250') !== 0) {
            return ['success' => false, 'error' => 'Message not accepted: ' . $sendResp];
        }

        return ['success' => true];
    }

    private function sendCommand($socket, string $command): void {
        fwrite($socket, $command . "\r\n");
    }

    private function readResponse($socket): string {
        $response = '';
        $timeout = time() + 10;
        while (time() < $timeout) {
            $line = fgets($socket, 512);
            if ($line === false) break;
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return trim($response);
    }

    public function sendWelcome(string $email, string $name): array {
        if (!$this->isTypeEnabled('welcome')) {
            return ['success' => false, 'error' => 'Welcome emails disabled'];
        }
        $subject = "Welcome to {$this->siteName}!";
        $body = $this->buildTemplate("Welcome, {$name}!", "
            <p>Thank you for registering at <strong>{$this->siteName}</strong>.</p>
            <p>Your account has been created successfully. You can now log in and start exploring our courses.</p>
            <p><a href='" . getBaseUrl() . "/auth/login' style='display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;'>Log In Now</a></p>
        ");
        return $this->send($email, $subject, $body);
    }

    public function sendEnrollmentConfirmation(string $email, string $name, string $courseName): array {
        if (!$this->isTypeEnabled('enrollment')) {
            return ['success' => false, 'error' => 'Enrollment emails disabled'];
        }
        $subject = "Enrollment Confirmed - {$courseName}";
        $body = $this->buildTemplate("Enrollment Confirmed", "
            <p>Hello <strong>{$name}</strong>,</p>
            <p>You have been successfully enrolled in the course: <strong>{$courseName}</strong>.</p>
            <p>Start learning today from your student dashboard.</p>
            <p><a href='" . getBaseUrl() . "/student/courses' style='display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;'>Go to My Courses</a></p>
        ");
        return $this->send($email, $subject, $body);
    }

    public function sendExamResult(string $email, string $name, string $examTitle, int $score, int $totalMarks, string $status): array {
        if (!$this->isTypeEnabled('exam_result')) {
            return ['success' => false, 'error' => 'Exam result emails disabled'];
        }
        $statusColor = $status === 'passed' ? '#16a34a' : '#dc2626';
        $statusLabel = ucfirst($status);
        $subject = "Exam Result: {$statusLabel} - {$examTitle}";
        $body = $this->buildTemplate("Exam Result", "
            <p>Hello <strong>{$name}</strong>,</p>
            <p>Your result for <strong>{$examTitle}</strong>:</p>
            <div style='text-align:center;margin:20px 0;'>
                <div style='display:inline-block;padding:15px 30px;background:{$statusColor};color:#fff;border-radius:8px;font-size:18px;font-weight:700;'>{$statusLabel}</div>
            </div>
            <p style='text-align:center;font-size:16px;'>Score: <strong>{$score}/{$totalMarks}</strong></p>
            <p><a href='" . getBaseUrl() . "/student/exams' style='display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;'>View Results</a></p>
        ");
        return $this->send($email, $subject, $body);
    }

    public function sendCertificateReady(string $email, string $name, string $courseName, string $certNumber): array {
        if (!$this->isTypeEnabled('certificate')) {
            return ['success' => false, 'error' => 'Certificate emails disabled'];
        }
        $subject = "Certificate Issued - {$courseName}";
        $body = $this->buildTemplate("Certificate Ready!", "
            <p>Hello <strong>{$name}</strong>,</p>
            <p>Congratulations! Your certificate for <strong>{$courseName}</strong> has been issued.</p>
            <p>Certificate Number: <strong>{$certNumber}</strong></p>
            <p><a href='" . getBaseUrl() . "/student/certificates' style='display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;'>View Certificate</a></p>
        ");
        return $this->send($email, $subject, $body);
    }

    public function sendTestEmail(string $to): array {
        $subject = "Test Email from {$this->siteName}";
        $body = $this->buildTemplate("Test Email", "
            <p>This is a test email from <strong>{$this->siteName}</strong>.</p>
            <p>If you received this, your SMTP configuration is working correctly.</p>
            <p style='color:#6b7280;font-size:13px;'>Sent at: " . date('Y-m-d H:i:s') . "</p>
        ");
        return $this->send($to, $subject, $body);
    }

    private function buildTemplate(string $heading, string $content): string {
        return "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1.0'></head>
<body style='margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#f3f4f6;padding:30px 0;'>
<tr><td align='center'>
<table width='600' cellpadding='0' cellspacing='0' style='background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.07);'>
<tr><td style='background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:30px;text-align:center;'>
<h1 style='color:#fff;margin:0;font-size:22px;'>{$this->siteName}</h1>
</td></tr>
<tr><td style='padding:30px;'>
<h2 style='color:#1f2937;margin:0 0 20px;font-size:20px;'>{$heading}</h2>
{$content}
</td></tr>
<tr><td style='background:#f9fafb;padding:20px;text-align:center;border-top:1px solid #e5e7eb;'>
<p style='color:#9ca3af;font-size:12px;margin:0;'>&copy; " . date('Y') . " {$this->siteName}. All rights reserved.</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>";
    }
}
