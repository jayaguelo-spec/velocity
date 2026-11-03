<?php
/**
 * logout.php — section 8.4 / protection 6.
 *
 * Destroying the session on the server is what stops the back button from
 * showing a protected page. The page itself is not cached either, so the
 * browser has nothing to show when the user presses Back.
 */

require_once __DIR__ . '/php/bootstrap.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: login.php?loggedout=1');
exit;
