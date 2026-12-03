<?php
/**
 * php/bootstrap.php — every page starts here.
 *
 * Responsibilities, in order:
 *   1. load config (outside the web root) and the database
 *   2. send the security headers (protection 12)
 *   3. start a hardened session and enforce the idle timeout (protection 6)
 *   4. provide the small helpers the pages share (escaping, CSRF, session state)
 */

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/helpers.php';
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
    /* Nothing in the system asks for a location, a camera or a microphone,
       so the browser is told those APIs are closed to every page. */
    header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()');
    /* PHP adds X-Powered-By: PHP/8.0.30 on its own, which tells an attacker
       exactly which version to look up. It is removed here; the matching
       expose_php = Off in php.ini is documented in DOCUMENTATION.md. */
    header_remove('X-Powered-By');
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

/* ----------------------------------------------------------------
 * 2b. A signed-in page must never come back from the browser cache.
 *
 * §8.4 — "After Log-out, the browser back button must not show a
 * protected page." Destroying the session is what stops the server
 * from answering, but the browser may still hold a cached copy of the
 * HTML. While a session exists we therefore forbid caching, so after
 * logout.php there is no copy left to show.
 * ---------------------------------------------------------------- */
if (!headers_sent() && !empty($_SESSION['user'])) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/**
 * Idle timeout: 15 minutes of silence log the user out.
 * A timestamp is kept in the session, and the page is told when to warn
 * the user (one minute before the cut-off).
 */
function enforce_idle_timeout(array $seed): void
{
    if (empty($_SESSION['user'])) {
        return;
    }

    /* §8.4 — seconds, so a demo can use a short timeout without changing
       the official 15-minute value in php/seed.php. */
    $limit = (int) ($seed['idle_timeout_seconds'] ?? ($seed['idle_timeout_minutes'] * 60));
    /* §8.4 — the clock starts on the FIRST page the user sees after the
       log-in redirect (admin panel, dashboard or the customer home page),
       never on the log-in form or on the OTP step. */
    $last = (int) ($_SESSION['last_activity'] ?? 0);

    if ($last === 0) {
        $_SESSION['last_activity'] = $last = time();
    }

    if ((time() - $last) > $limit) {
        /* §8.4 / protection 6 — the session is over. Wherever the user is
           standing (dashboard, admin panel or the public home page) they are
           sent back to the log-in form with the reason, so the end of the
           session is always visible — that is what the demo shows. A visitor
           who never signed in never reaches this branch. */
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        header('Location: login.php?timeout=1');
        exit;
    }

    /* Only an explicit "Stay logged in" (reload with ?stay=1) restarts the
       clock. Normal navigation — and the dashboard's polling refresh — does
       not, which is what makes the fixed-length session demonstrable. */
    if (isset($_GET['stay']) && !defined('SKIP_IDLE_REFRESH')) {
        $_SESSION['last_activity'] = time();

        /* One-shot: take ?stay=1 back out of the address bar. Otherwise a
           later refresh — or any link that keeps the query string — would
           restart the clock again and the session would never end, which is
           exactly what §8.4 forbids. */
        if (!headers_sent() && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $query = $_GET;
            unset($query['stay']);

            $clean = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
            if ($query) {
                $clean .= '?' . http_build_query($query);
            }

            header('Location: ' . $clean);
            exit;
        }
    }
}

enforce_idle_timeout($SEED);

/* ----------------------------------------------------------------
 * 3. Helpers
 * ---------------------------------------------------------------- */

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

/**
 * Section 8.4 — a protected page shows nothing before the session check.
 *
 * @param string $redirect where a visitor is sent; pages inside a sub-folder
 *                         pass their own relative path (e.g. '../login.php')
 */
function require_login(string $redirect = 'login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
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

/**
 * Section 8.4 — the page tells js/idle.js how long the idle timeout
 * lasts, so the warning can appear one minute before the session dies.
 * Nothing is printed for a visitor who is not signed in.
 */
function idle_meta(): string
{
    /* No countdown before the clock has started: a visitor who is not signed
       in, and a signed-in user still on the public home page, must not be
       timed yet (§8.4 — the countdown belongs to the dashboard). */
    if (empty($_SESSION['user']) || empty($_SESSION['last_activity'])) {
        return '';
    }

    $seed = seed_params();

    $seconds = (int) ($seed['idle_timeout_seconds'] ?? ($seed['idle_timeout_minutes'] * 60));

    /* Hand over what is actually left, not the full limit: the session clock
       now runs from log-in, so a fresh page load must not restart the visible
       countdown at $seconds again. */
    $last = (int) ($_SESSION['last_activity'] ?? time());
    $left = max(1, $seconds - (time() - $last));

    return '<meta name="idle-limit" content="' . $left . '">';
}
