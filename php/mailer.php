<?php
/**
 * php/mailer.php — one place that sends email (handout section 6.4).
 *
 * Two modes:
 *   smtp.enabled = true   -> real SMTP with STARTTLS and AUTH LOGIN
 *                            (Gmail needs 2-Step Verification + an App Password)
 *   smtp.enabled = false  -> the message is written to velocity_logs/mail.log
 *                            so the flow can still be demonstrated offline
 *
 * PHPMailer is a drop-in replacement for smtp_send() if the lab later allows
 * composer; the rest of the project only ever calls send_mail().
 */

require_once __DIR__ . '/config_loader.php';

/** Where the development copies of every message are kept (outside htdocs). */
function mail_log_path(): string
{
    return dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'velocity_logs' . DIRECTORY_SEPARATOR . 'mail.log';
}

function mail_debug(string $line): void
{
    $path = mail_log_path();
    if (!is_dir(dirname($path))) {
        return;
    }
    @file_put_contents($path, '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND);
}

/**
 * Send one HTML email.
 *
 * @return bool true when the message was handed to the SMTP server
 *              (or safely written to the log while SMTP is disabled).
 */
function send_mail(string $to, string $subject, string $htmlBody): bool
{
    $smtp = app_config()['smtp'];

    if (empty($smtp['enabled'])) {
        mail_debug("DEV MODE (smtp disabled)\nTo: $to\nSubject: $subject\n$htmlBody\n" . str_repeat('-', 60));
        return true;
    }

    $ok = smtp_send($to, $subject, $htmlBody, $smtp);

    if (!$ok) {
        mail_debug("SMTP FAILED\nTo: $to\nSubject: $subject");
    }

    return $ok;
}

/** Minimal SMTP client: EHLO, STARTTLS, AUTH LOGIN, DATA. */
function smtp_send(string $to, string $subject, string $html, array $smtp): bool
{
    $host    = $smtp['host'];
    $port    = (int) $smtp['port'];
    $secure  = $smtp['secure'] ?? 'tls';
    $timeout = 15;

    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @fsockopen($remote, $port, $errno, $errstr, $timeout);

    if (!$fp) {
        mail_debug("connect failed: $errstr ($errno)");
        return false;
    }

    stream_set_timeout($fp, $timeout);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $cmd = function (string $command, array $expect = [250, 220, 235, 334, 354]) use ($fp, $read): bool {
        if ($command !== '') {
            fwrite($fp, $command . "\r\n");
        }
        $code = (int) substr($read(), 0, 3);
        return in_array($code, $expect, true);
    };

    if (!$cmd('', [220])) { fclose($fp); return false; }

    $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $cmd('EHLO ' . $hostname, [250]);

    if ($secure === 'tls') {
        if (!$cmd('STARTTLS', [220])) { fclose($fp); return false; }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return false;
        }
        $cmd('EHLO ' . $hostname, [250]);
    }

    $cmd('AUTH LOGIN', [334]);
    $cmd(base64_encode($smtp['user']), [334]);
    if (!$cmd(base64_encode($smtp['pass']), [235])) { fclose($fp); return false; }

    $from = $smtp['from'];
    $cmd('MAIL FROM:<' . $from . '>', [250]);
    if (!$cmd('RCPT TO:<' . $to . '>', [250, 251])) { fclose($fp); return false; }
    $cmd('DATA', [354]);

    $headers = 'From: ' . mb_encode_mimeheader($smtp['from_name']) . ' <' . $from . '>' . "\r\n"
             . 'To: <' . $to . '>' . "\r\n"
             . 'Subject: ' . mb_encode_mimeheader($subject) . "\r\n"
             . 'MIME-Version: 1.0' . "\r\n"
             . 'Content-Type: text/html; charset=UTF-8' . "\r\n"
             . 'Date: ' . date('r') . "\r\n";

    $body = str_replace("\n.", "\n..", $html);
    $cmd($headers . "\r\n" . $body . "\r\n.", [250]);

    $cmd('QUIT', [221]);
    fclose($fp);

    return true;
}

/**
 * Section 6.3 — the OTP email.
 * Purpose, the code, the expiry, and the "ignore this email" line.
 * Never a password, never a link that logs somebody in.
 */
function otp_mail_body(string $purposeWord, string $code, string $expiresAt, string $appName): string
{
    return '<h2>' . htmlspecialchars($appName) . '</h2>'
         . '<p><strong>' . htmlspecialchars($purposeWord) . '</strong></p>'
         . '<p style="font-size:28px;letter-spacing:6px;font-weight:700">' . htmlspecialchars($code) . '</p>'
         . '<p>This code expires at <strong>' . htmlspecialchars($expiresAt) . '</strong> (Philippine time).</p>'
         . '<p>If you did not request this code, ignore this email and consider changing your password.</p>';
}
