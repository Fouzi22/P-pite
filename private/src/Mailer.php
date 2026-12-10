<?php
declare(strict_types=1);

namespace Pepite;

final class Mailer
{
    public static function send(string $to, string $subject, string $text): bool
    {
        $from = (string) App::config('mail.from', 'no-reply@localhost');
        $fromName = (string) App::config('mail.from_name', 'Pépite');
        $driver = (string) App::config('mail.driver', 'mail');

        $headers = [
            'From' => mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
            'Reply-To' => Settings::get('contact_email') ?: $from,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => '8bit',
            'X-Mailer' => 'Pepite',
        ];
        $encodedSubject = mb_encode_mimeheader($subject, 'UTF-8');

        if ($driver === 'log') {
            $dir = PRIVATE_DIR . '/storage/mail';
            $name = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml';
            $raw = 'To: ' . $to . "\r\nSubject: " . $subject . "\r\n";
            foreach ($headers as $k => $v) {
                $raw .= $k . ': ' . $v . "\r\n";
            }
            return file_put_contents($dir . '/' . $name, $raw . "\r\n" . $text) !== false;
        }

        $ok = mail($to, $encodedSubject, $text, $headers, '-f' . $from);
        if (!$ok) {
            error_log('[Pépite] mail() failed for ' . $to);
        }
        return $ok;
    }
}
