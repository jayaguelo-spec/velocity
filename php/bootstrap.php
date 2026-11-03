<?php
/**
 * php/bootstrap.php — every page starts here.
 *
 * Responsibilities, in order:
 *   1. load config (outside the web root) and the database
 *   2. send the security headers (protection 12)
 *   3. start a hardened session and enforce the seeded idle timeout (protection 6)
 *   4. provide the small helpers the pages share (escaping, CSRF, session state)
 */

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/seed.php';
require_once __DIR__ . '/log.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/validate.php';
require_once __DIR__ . '/db.php';

$SEED   = seed_params();
$CONFIG = app_config();

/* ----------------------------------------------------------------
 * 0. Errors are logged, never printed (protection 10).
 * ---------------------------------------------------------------- */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_LOG_DIR . DIRECTORY_SEPARATOR . 'php_error.log');

/* ----------------------------------------------------------------
 * 1. Security headers — protection 12
 * ---------------------------------------------------------------- */
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

/* ----------------------------------------------------------------
 * 2. Session — protection 6
 * ---------------------------------------------------------------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                          // JavaScript cannot read it
        'samesite' => 'Lax',                         // not sent on cross-site POSTs
    ]);
    session_name('VRIDSSESSID');
    session_start();
}

/**
 * Idle timeout: seeded minutes of silence log the user out.
 * A timestamp is kept in the session, and the page is told when to warn
 * the user (one minute before the cut-off).
 */
function enforce_idle_timeout(array $seed): void
{
    if (empty($_SESSION['user'])) {
        return;
    }

    $limit = $seed['idle_timeout_minutes'] * 60;
    $last  = (int) ($_SESSION['last_activity'] ?? time());

    if ((time() - $last) > $limit) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        header('Location: login.php?timeout=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

enforce_idle_timeout($SEED);

/* ----------------------------------------------------------------
 * 3. Helpers
 * ---------------------------------------------------------------- */

/** Escape for HTML. Used on EVERY value that reaches the page (protection 2). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** The current CSRF token, created once per session (protection 3). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for a form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Check the token on the server. A missing or wrong token is refused,
 * logged as CSRF_REJECTED, and never reaches the rest of the handler.
 */
function csrf_verify(PDO $pdo): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $real = $_SESSION['csrf_token'] ?? '';

    if ($real === '' || !is_string($sent) || !hash_equals($real, $sent)) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['user']['username'] ?? null, $_SESSION['user']['id_number'] ?? null, 'Missing or wrong token');
        http_response_code(419);
        exit('Your session expired. Please go back, reload the page and try again.');
    }
}

/** The logged-in account, or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function is_admin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

/** Section 8.4 — a protected page shows nothing before the session check. */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** Section 13.1 — a normal user who types the dashboard URL is refused and logged. */
function require_admin(PDO $pdo): void
{
    if (!is_admin()) {
        log_event(
            $pdo,
            'ADMIN_ACCESS_DENIED',
            $_SESSION['user']['username'] ?? null,
            $_SESSION['user']['id_number'] ?? null,
            'Non-admin opened the monitoring dashboard'
        );

        http_response_code(403);
        exit('Access denied.');
    }
}

/** One-time message shown once on the next page load. */
function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function take_flash(string $key): ?string
{
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}
