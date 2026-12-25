<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\App;

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string) App::config('app.mail_from', 'no-reply@lms.test');
        $fromName = (string) App::config('app.name', 'LMS');

        $headers = [
            'From' => sprintf('%s <%s>', $fromName, $from),
            'Reply-To' => $from,
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Mailer' => 'PHP/' . phpversion(),
        ];

        $headerLines = [];
        foreach ($headers as $key => $value) {
            $headerLines[] = $key . ': ' . $value;
        }

        $sent = @mail($to, $subject, $body, implode("\r\n", $headerLines));

        $logDir = App::basePath('storage/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $logFile = $logDir . '/mail.log';

        $entry = sprintf(
            "[%s] to=%s subject=%s sent=%s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $sent ? 'yes' : 'no',
            str_repeat('-', 60),
            $body
        );
        @file_put_contents($logFile, $entry, FILE_APPEND);

        return $sent;
    }

    public static function sendVerificationLink(string $email, string $name, string $token): bool
    {
        $appName = (string) App::config('app.name', 'LMS');
        $url = App::url('/verify-email?token=' . rawurlencode($token));

        $subject = 'Verify your ' . $appName . ' account';

        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

        $body = <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; background:#f8fafc; padding:24px;">
  <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:12px; padding:32px;">
    <h1 style="font-size:20px; margin:0 0 12px; color:#0f172a;">Verify your email</h1>
    <p style="color:#475569; line-height:1.6;">
      Hi {$safeName},<br><br>
      Thanks for signing up for {$appName}. Click the button below to verify your email address.
      This link expires in 24 hours.
    </p>
    <p style="text-align:center; margin:24px 0;">
      <a href="{$safeUrl}" style="display:inline-block; background:#4f46e5; color:#ffffff; text-decoration:none; padding:12px 24px; border-radius:8px; font-weight:600;">
        Verify email
      </a>
    </p>
    <p style="color:#64748b; font-size:12px; line-height:1.6;">
      If the button doesn't work, paste this link into your browser:<br>
      <span style="word-break:break-all;">{$safeUrl}</span>
    </p>
    <p style="color:#64748b; font-size:12px; margin-top:24px;">
      If you did not sign up, you can ignore this email.
    </p>
  </div>
</body>
</html>
HTML;

        return self::send($email, $subject, $body);
    }
}
