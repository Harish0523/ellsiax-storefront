<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;

final class MailService
{
    public function sendTemplate(string $toEmail, string $subject, string $templateName, array $vars = []): bool
    {
        $cfg = app_config('mail');
        $body = $this->renderTemplate($templateName, $vars);

        if (empty($cfg['enabled'])) {
            Logger::info('app', 'Email skipped (MAIL_ENABLED=false)', [
                'to' => $toEmail,
                'subject' => $subject,
                'template' => $templateName,
            ]);
            return false;
        }

        $fromAddress = (string) ($cfg['from_address'] ?? 'noreply@example.ch');
        $fromName = (string) ($cfg['from_name'] ?? 'Ellsiax Technologies (Pvt) Ltd');
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . sprintf('%s <%s>', $fromName, $fromAddress),
        ];

        $sent = @mail($toEmail, $subject, $body, implode("\r\n", $headers));
        if (!$sent) {
            Logger::error('app', 'Failed to send email', ['to' => $toEmail, 'subject' => $subject]);
        }
        return $sent;
    }

    public function notifyAdmin(string $subject, string $templateName, array $vars = []): void
    {
        $cfg = app_config('mail');
        $adminEmail = (string) ($cfg['admin_alert_address'] ?? '');
        if ($adminEmail !== '') {
            $this->sendTemplate($adminEmail, $subject, $templateName, $vars);
        }
    }

    private function renderTemplate(string $templateName, array $vars): string
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $templateName);
        $path = dirname(__DIR__) . "/Mail/templates/{$safeName}.php";
        if (!is_file($path)) {
            return '<p>' . e($vars['message'] ?? 'Notification from Ellsiax Technologies (Pvt) Ltd.') . '</p>';
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
