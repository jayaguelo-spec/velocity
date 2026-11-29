<?php
/**
 * php/mailer.php — one place that sends email (handout section 6.4).
 *
 * PHPMailer does the SMTP work. There is no Composer on the lab machines,
 * so the library lives inside the project and its three files are required
 * by hand:
 *   php/PHPMailer/PHPMailer.php
 *   php/PHPMailer/SMTP.php
 *   php/PHPMailer/Exception.php
 *
 * Two modes:
 *   smtp.enabled = true   -> real SMTP through PHPMailer
 *                            (Gmail needs 2-Step Verification + an App Password)
 *   smtp.enabled = false  -> the message is written to velocity_logs/mail.log
 *                            so the flow can still be demonstrated offline
 */

require_once __DIR__ . '/config_loader.php';

/** Where the PHPMailer library sits. */
const PHPMAILER_DIR = __DIR__ . '/PHPMailer';

/** The library is optional so the project still boots without it. */
function phpmailer_available(): bool
{
    return is_file(PHPMAILER_DIR . '/PHPMailer.php')
        && is_file(PHPMAILER_DIR . '/SMTP.php')
        && is_file(PHPMAILER_DIR . '/Exception.php');
}

function phpmailer_load(): void
{
    if (!phpmailer_available()) {
        throw new RuntimeException('PHPMailer is missing from php/PHPMailer/.');
    }

    require_once PHPMAILER_DIR . '/Exception.php';
    require_once PHPMAILER_DIR . '/PHPMailer.php';
    require_once PHPMAILER_DIR . '/SMTP.php';
}

/** Where the development copies of every message are kept (outside htdocs). */
function mail_log_path(): string
{
    return APP_LOG_DIR . DIRECTORY_SEPARATOR . 'mail.log';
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
 * @return bool true when PHPMailer handed the message to the SMTP server
 *              (or safely wrote it to the log while SMTP is disabled).
 */
function send_mail(string $to, string $subject, string $htmlBody): bool
{
    $smtp = app_config()['smtp'];

    if (empty($smtp['enabled'])) {
        mail_debug("DEV MODE (smtp disabled)\nTo: $to\nSubject: $subject\n$htmlBody\n" . str_repeat('-', 60));
        return true;
    }

    try {
        phpmailer_load();

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $smtp['host'];
        $mail->Port       = (int) $smtp['port'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp['user'];
        $mail->Password   = $smtp['pass'];
        $mail->SMTPSecure = ($smtp['secure'] ?? 'tls') === 'ssl'
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $mail->setFrom($smtp['from'], $smtp['from_name']);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = trim(strip_tags(str_replace(['</p>', '<br>', '<br />'], "\n", $htmlBody)));

        $mail->send();

        return true;
    } catch (Throwable $ex) {
        // Real reason goes to the private log, never to the visitor.
        mail_debug("SMTP FAILED\nTo: $to\nSubject: $subject\nReason: " . $ex->getMessage());
        return false;
    }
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
