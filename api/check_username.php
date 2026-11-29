<?php
/**
 * api/check_username.php — section 4.9: "check the username as they type".
 *
 * Read-only. It never writes a row, so it is a GET endpoint and needs no
 * CSRF token (protection 3 applies to state-changing requests). Every rule
 * below is repeated by php/validate.php at registration time — this endpoint
 * only saves the user a round trip.
 *
 * Answers JSON: {"ok":true|false,"state":"available|taken|invalid|empty","message":"..."}
 */

require_once __DIR__ . '/../php/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/** Print the answer and stop. */
function username_reply(string $state, string $message): void
{
    echo json_encode([
        'ok'      => $state === 'available',
        'state'   => $state,
        'message' => $message,
    ]);
    exit;
}

$username = trim((string) ($_GET['username'] ?? ''));

if ($username === '') {
    username_reply('empty', 'Username is required.');
}

if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $username)) {
    username_reply('invalid', 'Username must start with a letter and contain letters and numbers only.');
}

if (mb_strlen($username) < (int) $SEED['username_min']) {
    username_reply('invalid', 'Username must be at least ' . $SEED['username_min'] . ' characters.');
}

if (mb_strlen($username) > (int) $SEED['username_max']) {
    username_reply('invalid', 'Username must be at most ' . $SEED['username_max'] . ' characters.');
}

try {
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $taken = (bool) $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('[CHECK_USERNAME] ' . $e->getMessage());
    username_reply('invalid', 'We could not check that username right now. Try again.');
}

if ($taken) {
    username_reply('taken', 'That username is already taken. Choose another one.');
}

username_reply('available', 'That username is available.');
