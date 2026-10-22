<?php

namespace Glider;

class NotificationService
{
    public function __construct(private readonly array $mailConfig)
    {
    }

    public function send(string $to, string $subject, string $message): bool
    {
        $fromAddress = $this->mailConfig['from_address'] ?? 'tracker@example.com';
        $fromName = $this->mailConfig['from_name'] ?? 'Glider Equipment Tracker';

        $headers = [
            'From: ' . $fromName . ' <' . $fromAddress . '>',
            'Reply-To: ' . $fromAddress,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];

        if (($this->mailConfig['mailer'] ?? 'smtp') === 'smtp') {
            $smtpHost = $this->mailConfig['host'] ?? '';
            $smtpPort = (int) ($this->mailConfig['port'] ?? 587);
            $smtpUser = $this->mailConfig['username'] ?? '';
            $smtpPassword = $this->mailConfig['password'] ?? '';

            if ($smtpHost === '') {
                return false;
            }

            $transport = fsockopen($smtpHost, $smtpPort, $errno, $errstr, 10);
            if ($transport === false) {
                return false;
            }

            fclose($transport);

            return mail($to, $subject, $message, implode("\r\n", $headers));
        }

        return mail($to, $subject, $message, implode("\r\n", $headers));
    }

    public function testConnection(): array
    {
        [$socket, $error] = $this->openAuthenticatedSocket();
        if ($socket === false) {
            return ['success' => false, 'message' => $error];
        }

        try {
            $this->writeCommand($socket, 'QUIT');
            return ['success' => true, 'message' => I18n::t('mail.smtp_ok')];
        } finally {
            fclose($socket);
        }
    }

    public function sendTestEmail(string $to): array
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => I18n::t('mail.test_recipient_invalid')];
        }

        $from = trim((string) ($this->mailConfig['from_address'] ?? ''));
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => I18n::t('mail.sender_required')];
        }

        [$socket, $error] = $this->openAuthenticatedSocket();
        if ($socket === false) {
            return ['success' => false, 'message' => $error];
        }

        try {
            $this->writeCommand($socket, 'MAIL FROM:<' . $from . '>');
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.sender_rejected')];
            }
            $this->writeCommand($socket, 'RCPT TO:<' . $to . '>');
            if (!$this->isResponse($this->readResponse($socket), 250, 251)) {
                return ['success' => false, 'message' => I18n::t('mail.recipient_rejected')];
            }
            $this->writeCommand($socket, 'DATA');
            if (!$this->isResponse($this->readResponse($socket), 354)) {
                return ['success' => false, 'message' => I18n::t('mail.data_rejected')];
            }

            $fromName = (string) ($this->mailConfig['from_name'] ?? 'Glider Equipment Tracker');
            $body = $this->text('mail.test_body');
            $headers = 'From: ' . $fromName . ' <' . $from . ">\r\n" .
                'To: ' . $to . "\r\n" .
                'Subject: ' . I18n::t('mail.test_subject') . "\r\n" .
                'MIME-Version: 1.0' . "\r\n" .
                'Content-Type: text/plain; charset=UTF-8' . "\r\n\r\n";
            $body = preg_replace('/^\./m', '..', $headers . $body) . "\r\n.\r\n";
            fwrite($socket, $body);
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.test_rejected')];
            }

            $this->writeCommand($socket, 'QUIT');
            return ['success' => true, 'message' => I18n::t('mail.test_sent')];
        } finally {
            fclose($socket);
        }
    }

    public function sendVerificationCode(string $to, string $code): array
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => I18n::t('mail.invalid_recipient')];
        }
        [$socket, $error] = $this->openAuthenticatedSocket();
        if ($socket === false) {
            return ['success' => false, 'message' => $error];
        }
        try {
            $from = (string) ($this->mailConfig['from_address'] ?? '');
            $fromName = (string) ($this->mailConfig['from_name'] ?? 'Glider Equipment Tracker');
            $subject = I18n::t('mail.email_change_subject');
            $message = $this->text('mail.email_change_body', ['code' => $code]);
            $this->writeCommand($socket, 'MAIL FROM:<' . $from . '>');
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.sender_rejected')];
            }
            $this->writeCommand($socket, 'RCPT TO:<' . $to . '>');
            if (!$this->isResponse($this->readResponse($socket), 250, 251)) {
                return ['success' => false, 'message' => I18n::t('mail.recipient_rejected')];
            }
            $this->writeCommand($socket, 'DATA');
            if (!$this->isResponse($this->readResponse($socket), 354)) {
                return ['success' => false, 'message' => I18n::t('mail.data_rejected')];
            }
            $headers = 'From: ' . $fromName . ' <' . $from . ">\r\nTo: {$to}\r\nSubject: {$subject}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n";
            fwrite($socket, preg_replace('/^\./m', '..', $headers . $message) . "\r\n.\r\n");
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.code_rejected')];
            }
            $this->writeCommand($socket, 'QUIT');
            return ['success' => true, 'message' => I18n::t('mail.code_sent')];
        } finally {
            fclose($socket);
        }
    }

    public function sendRegistrationVerificationCode(string $to, string $code): array
    {
        return $this->sendMessage(
            $to,
            I18n::t('mail.registration_subject'),
            $this->text('mail.registration_body', ['code' => $code])
        );
    }

    public function sendNewRegistrationNotification(string $to, string $name, string $email, ?string $locale = null): array
    {
        return $this->sendMessage(
            $to,
            I18n::t('mail.new_registration_subject', [], $locale),
            $this->text('mail.new_registration_body', ['name' => $name, 'email' => $email], $locale)
        );
    }

    public function sendAccountApprovedNotification(string $to, string $name, string $role, ?string $locale = null): array
    {
        $roleLabel = I18n::t($role === 'admin' ? 'role.admin' : 'role.user', [], $locale);
        return $this->sendMessage(
            $to,
            I18n::t('mail.approved_subject', [], $locale),
            $this->text('mail.approved_body', ['name' => $name, 'role' => $roleLabel], $locale)
        );
    }

    public function sendInspectionReminder(string $to, string $equipmentName, string $dueDate, ?string $locale = null): array
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => I18n::t('mail.invalid_recipient')];
        }
        [$socket, $error] = $this->openAuthenticatedSocket();
        if ($socket === false) {
            return ['success' => false, 'message' => $error];
        }
        try {
            $from = (string) ($this->mailConfig['from_address'] ?? '');
            $fromName = (string) ($this->mailConfig['from_name'] ?? 'Glider Equipment Tracker');
            $subject = I18n::t('mail.reminder_subject', ['equipment' => $equipmentName], $locale);
            $formattedDate = ($date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate)) ? $date->format(I18n::t('format.date', [], $locale)) : $dueDate;
            $message = $this->text('mail.reminder_body', ['equipment' => $equipmentName, 'date' => $formattedDate], $locale);
            $this->writeCommand($socket, 'MAIL FROM:<' . $from . '>');
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.sender_rejected')];
            }
            $this->writeCommand($socket, 'RCPT TO:<' . $to . '>');
            if (!$this->isResponse($this->readResponse($socket), 250, 251)) {
                return ['success' => false, 'message' => I18n::t('mail.recipient_rejected')];
            }
            $this->writeCommand($socket, 'DATA');
            if (!$this->isResponse($this->readResponse($socket), 354)) {
                return ['success' => false, 'message' => I18n::t('mail.data_rejected')];
            }
            $headers = 'From: ' . $fromName . ' <' . $from . ">\r\nTo: {$to}\r\nSubject: {$subject}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n";
            fwrite($socket, preg_replace('/^\./m', '..', $headers . $message) . "\r\n.\r\n");
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.reminder_rejected')];
            }
            $this->writeCommand($socket, 'QUIT');
            return ['success' => true, 'message' => I18n::t('mail.reminder_sent')];
        } finally {
            fclose($socket);
        }
    }

    private function sendMessage(string $to, string $subject, string $message): array
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => I18n::t('mail.invalid_recipient')];
        }
        [$socket, $error] = $this->openAuthenticatedSocket();
        if ($socket === false) {
            return ['success' => false, 'message' => $error];
        }
        try {
            $from = (string) ($this->mailConfig['from_address'] ?? '');
            $this->writeCommand($socket, 'MAIL FROM:<' . $from . '>');
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.sender_rejected')];
            }
            $this->writeCommand($socket, 'RCPT TO:<' . $to . '>');
            if (!$this->isResponse($this->readResponse($socket), 250, 251)) {
                return ['success' => false, 'message' => I18n::t('mail.recipient_rejected')];
            }
            $this->writeCommand($socket, 'DATA');
            if (!$this->isResponse($this->readResponse($socket), 354)) {
                return ['success' => false, 'message' => I18n::t('mail.data_rejected')];
            }
            $headers = $this->messageHeaders($from, $to, $subject);
            fwrite($socket, preg_replace('/^\./m', '..', $headers . $message) . "\r\n.\r\n");
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                return ['success' => false, 'message' => I18n::t('mail.message_rejected')];
            }
            $this->writeCommand($socket, 'QUIT');
            return ['success' => true, 'message' => I18n::t('mail.message_sent')];
        } finally {
            fclose($socket);
        }
    }

    /** Translated mail text with the CRLF line endings SMTP expects. */
    private function text(string $key, array $params = [], ?string $locale = null): string
    {
        return str_replace("\n", "\r\n", I18n::t($key, $params, $locale));
    }

    private function messageHeaders(string $from, string $to, string $subject): string
    {
        $fromName = str_replace(["\r", "\n"], '', (string) ($this->mailConfig['from_name'] ?? 'Glider Equipment Tracker'));
        $domain = strrchr($from, '@');
        $domain = $domain === false ? 'localhost' : substr($domain, 1);
        $messageId = bin2hex(random_bytes(16)) . '@' . $domain;

        return 'From: ' . $fromName . ' <' . $from . ">\r\n" .
            'Reply-To: ' . $from . "\r\n" .
            'To: ' . $to . "\r\n" .
            'Subject: ' . str_replace(["\r", "\n"], '', $subject) . "\r\n" .
            'Date: ' . date(DATE_RFC2822) . "\r\n" .
            'Message-ID: <' . $messageId . ">\r\n" .
            "MIME-Version: 1.0\r\n" .
            "Content-Type: text/plain; charset=UTF-8\r\n" .
            "Content-Transfer-Encoding: 8bit\r\n\r\n";
    }

    private function openAuthenticatedSocket(): array
    {
        $host = trim((string) ($this->mailConfig['host'] ?? ''));
        $port = (int) ($this->mailConfig['port'] ?? 587);
        $encryption = strtolower((string) ($this->mailConfig['encryption'] ?? 'tls'));
        $username = (string) ($this->mailConfig['username'] ?? '');
        $password = (string) ($this->mailConfig['password'] ?? '');

        if ($host === '') {
            return [false, I18n::t('mail.smtp_host_missing')];
        }

        $socketHost = $encryption === 'ssl' ? 'ssl://' . $host : $host;
        $socket = @fsockopen($socketHost, $port, $errno, $error, 10);
        if ($socket === false) {
            return [false, I18n::t('mail.smtp_connect_failed', ['error' => $error, 'code' => $errno])];
        }
        stream_set_timeout($socket, 10);

        $greeting = $this->readResponse($socket);
        if (!$this->isResponse($greeting, 220)) {
            $message = $this->responseError(I18n::t('mail.smtp_greeting'), $greeting, $socket);
            fclose($socket);
            return [false, $message];
        }
        $this->writeCommand($socket, 'EHLO glider-tracker');
        if (!$this->isResponse($this->readResponse($socket), 250)) {
            fclose($socket);
            return [false, I18n::t('mail.smtp_ehlo_rejected')];
        }
        if ($encryption === 'tls') {
            $this->writeCommand($socket, 'STARTTLS');
            if (!$this->isResponse($this->readResponse($socket), 220) || !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return [false, I18n::t('mail.smtp_tls_failed')];
            }
            $this->writeCommand($socket, 'EHLO glider-tracker');
            if (!$this->isResponse($this->readResponse($socket), 250)) {
                fclose($socket);
                return [false, I18n::t('mail.smtp_ehlo_tls_rejected')];
            }
        }
        if ($username !== '') {
            $this->writeCommand($socket, 'AUTH LOGIN');
            if (!$this->isResponse($this->readResponse($socket), 334)) {
                fclose($socket);
                return [false, I18n::t('mail.smtp_auth_not_accepted')];
            }
            $this->writeCommand($socket, base64_encode($username));
            if (!$this->isResponse($this->readResponse($socket), 334)) {
                fclose($socket);
                return [false, I18n::t('mail.smtp_username_rejected')];
            }
            $this->writeCommand($socket, base64_encode($password));
            if (!$this->isResponse($this->readResponse($socket), 235)) {
                fclose($socket);
                return [false, I18n::t('mail.smtp_password_rejected')];
            }
        }
        return [$socket, ''];
    }

    private function writeCommand($socket, string $command): void
    {
        fwrite($socket, $command . "\r\n");
    }

    private function readResponse($socket): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }

    private function isResponse(string $response, int ...$codes): bool
    {
        foreach ($codes as $code) {
            if (str_starts_with($response, (string) $code)) {
                return true;
            }
        }
        return false;
    }

    private function responseError(string $step, string $response, $socket): string
    {
        $meta = stream_get_meta_data($socket);
        if (($meta['timed_out'] ?? false) || $response === '') {
            return I18n::t('mail.smtp_step_timeout', ['step' => $step]);
        }

        $line = trim(strtok($response, "\r\n"));
        $line = preg_replace('/[^ -~]/', '', $line) ?: I18n::t('mail.smtp_unknown_response');
        return I18n::t('mail.smtp_step_failed', ['step' => $step, 'response' => substr($line, 0, 160)]);
    }
}
