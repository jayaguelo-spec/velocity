<?php
/**
 * php/lockout.php — the server-side lockout (section 8.3, protection 5).
 *
 * Three ideas live here:
 *   1. Progressive tiers: the 3rd, 6th and 9th consecutive failure each lock the
 *      account for a seeded number of seconds.
 *   2. IP blocking: too many failures from one machine, across ANY username,
 *      blocks that machine for ten minutes.
 *   3. Security alerts (section 9): the owner is told once per tier, never once
 *      per attempt, and the attacker sees exactly the same screen either way.
 */

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/seed.php';
require_once __DIR__ . '/log.php';
require_once __DIR__ . '/mailer.php';

/** Consecutive failures that trigger each tier (section 8.3). */
const LOCKOUT_THRESHOLDS = [3 => 1, 6 => 2, 9 => 3];

/** How long an IP stays blocked, in seconds (protection 5). */
const IP_BLOCK_SECONDS = 600;

/** Which tier a failure count has reached: 0, 1, 2 or 3. */
function lockout_tier_for(int $failures): int
{
    $tier = 0;
    foreach (LOCKOUT_THRESHOLDS as $at => $reached) {
        if ($failures >= $at) {
            $tier = $reached;
        }
    }

    return $tier;
}

/** The seeded number of seconds for a tier. */
function lockout_seconds(int $tier, array $seed): int
{
    switch ($tier) {
        case 1:  return $seed['lock_tier1'];
        case 2:  return $seed['lock_tier2'];
        case 3:  return $seed['lock_tier3'];
        default: return 0;
    }
}

/**
 * How many seconds are left on this IP's block (0 when it is not blocked).
 * A reload or a cleared cookie cannot get around this: it is a row in the
 * database, keyed by the address Apache reports.
 */
function ip_block_seconds_left(PDO $pdo, string $ip): int
{
    $stmt = $pdo->prepare(
        'SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), blocked_until)) FROM ip_blocks WHERE ip_address = ?'
    );
    $stmt->execute([$ip]);

    return (int) $stmt->fetchColumn();
}

/** Put this IP on the list for the given number of seconds. */
function ip_block_apply(PDO $pdo, string $ip, int $seconds, int $failures): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO ip_blocks (ip_address, failures, blocked_until, created_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())
         ON DUPLICATE KEY UPDATE failures = VALUES(failures), blocked_until = VALUES(blocked_until)'
    );
    $stmt->execute([$ip, $failures, $seconds]);
}

/**
 * Count one failure against this IP and block it when the seeded threshold is
 * reached. Returns true only when the block was applied by this call.
 */
function ip_register_failure(PDO $pdo, string $ip, array $seed): bool
{
    if ($seed['ip_block_threshold'] <= 0) {
        return false;
    }

    $count = ip_failures_last_10min($pdo, $ip);

    if ($count < $seed['ip_block_threshold']) {
        return false;
    }

    if (ip_block_seconds_left($pdo, $ip) > 0) {
        return false;
    }

    ip_block_apply($pdo, $ip, IP_BLOCK_SECONDS, $count);
    log_event($pdo, 'IP_BLOCKED', null, null, $count . ' failures in ten minutes; blocked for ' . IP_BLOCK_SECONDS . ' seconds');

    return true;
}

/**
 * How many consecutive failures this typed username has today (section 8.2).
 *
 * The count comes from the activity log, not from the session, so clearing the
 * cookies hides nothing. It is keyed on what the visitor TYPED, so a username
 * that does not exist reaches the same state as a real one (protection 4).
 */
function login_failure_count(PDO $pdo, string $usernameTyped): int
{
    $stmt = $pdo->prepare(
        "SELECT MAX(created_at) FROM activity_log
          WHERE event_type = 'LOGIN_SUCCESS' AND username_typed = ?"
    );
    $stmt->execute([$usernameTyped]);
    $lastSuccess = $stmt->fetchColumn();

    $since = $lastSuccess ?: date('Y-m-d H:i:s', time() - 86400);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_log
          WHERE event_type = 'LOGIN_FAILED' AND username_typed = ? AND created_at > ?"
    );
    $stmt->execute([$usernameTyped, $since]);

    return (int) $stmt->fetchColumn();
}

/**
 * Section 9 — tell the real owner. Written once per tier, never per attempt.
 *
 * @param int $failures the consecutive failure count at the moment of locking
 */
function send_lockout_alert(PDO $pdo, array $user, int $failures, int $tier, string $usernameTyped): void
{
    $app     = app_config()['app'];
    $base    = rtrim($app['base_url'] ?? '', '/') . '/forgot_password.php';
    $seconds = lockout_seconds($tier, seed_params());

    $body = '<h2>' . e($app['name']) . '</h2>'
          . '<p><strong>Failed sign-in attempts on your account</strong></p>'
          . '<p>Your account has been locked for <strong>' . (int) $seconds . ' seconds</strong> '
          . 'after <strong>' . (int) $failures . '</strong> failed sign-in attempts.</p>'
          . '<p>Time: ' . e(date('F j, Y g:i A')) . ' (Philippine time)<br>'
          . 'IP address: ' . e(client_ip()) . '<br>'
          . 'Browser: ' . e(client_user_agent()) . '</p>'
          . '<p>If this was not you, reset your password now: '
          . '<a href="' . e($base) . '">Forgot Password</a></p>'
          . '<p>This message never contains the attempted password.</p>';

    $sent = send_mail($user['email'], 'Failed sign-in attempts on your account — ' . $app['name'], $body);

    log_event(
        $pdo,
        'ALERT_EMAIL_SENT',
        $usernameTyped,
        $user['id_number'],
        'Tier ' . $tier . ' alert to the account owner' . ($sent ? '' : ' (delivery not confirmed)')
    );
}
