<?php
/**
 * php/log.php — the activity log (section 13.4, protection 9).
 *
 * Two rules that shape this file:
 *   1. Rows are only ever INSERTed. There is no update_log() or delete_log()
 *      anywhere in the project, on purpose (protection 11 / S11).
 *   2. Every value is a bound parameter, and nothing here is shown to a user
 *      without htmlspecialchars() (protection 2).
 */

require_once __DIR__ . '/seed.php';

/** The visitor's IP address, as clean as PHP can give it. */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** User agent, trimmed to the column width. */
function client_user_agent(): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    return mb_substr($ua, 0, 255);
}

/**
 * Write one event to the activity log.
 *
 * @param PDO         $pdo       Open connection.
 * @param string      $event     One of the section 13.4 event types.
 * @param string|null $userTyped The username exactly as the visitor typed it
 *                               (attacker data — escape it before display!).
 * @param string|null $userRef   The real account's id number, when known.
 * @param string|null $details   Short human note, max 255 characters.
 */
function log_event(PDO $pdo, string $event, ?string $userTyped = null, ?string $userRef = null, ?string $details = null): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_log
                (event_type, username_typed, user_ref, ip_address, user_agent, details, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $event,
            $userTyped === null ? null : mb_substr($userTyped, 0, 100),
            $userRef,
            client_ip(),
            client_user_agent(),
            $details === null ? null : mb_substr($details, 0, 255),
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // A logging failure must never break the user's request,
        // but it does go to the error log outside the web root.
        error_log('[LOG] ' . $e->getMessage());
    }
}

/**
 * How many LOGIN_FAILED rows this IP has in the last ten minutes,
 * across every username (protection 5 — IP blocking is per IP, not per account).
 */
function ip_failures_last_10min(PDO $pdo, string $ip): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_log
         WHERE ip_address = ?
           AND event_type IN ('LOGIN_FAILED', 'OTP_FAILED', 'CAPTCHA_FAILED')
           AND created_at >= (NOW() - INTERVAL 10 MINUTE)"
    );
    $stmt->execute([$ip]);

    return (int) $stmt->fetchColumn();
}
