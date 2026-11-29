<?php
/**
 * scripts/reset_demo.php — CLI-only clean-up before a rehearsal or a demo.
 *
 * Why: registration refuses a taken email, username or ID Number, so a demo
 * needs those FREED. This script removes the old test accounts and lets you
 * name the ones to keep.
 *
 *     php scripts/reset_demo.php                      dry run, deletes nothing
 *     php scripts/reset_demo.php --keep janice        dry run, keep "janice"
 *     php scripts/reset_demo.php --keep janice --yes  actually do it
 *
 * --keep may be repeated:  --keep janice --keep user017
 * --keep also accepts the ID Number:  --keep 2023-0147
 *
 * What it NEVER touches, on purpose:
 *   - admin accounts    (section 13.1 — the dashboard must stay reachable)
 *   - activity_log      (protection 9 / S11: rows are only ever added)
 *   - security_flags    (findings of scripts/monitor.php)
 *   - bikes and rentals (your own system data)
 *
 * Everything removed runs inside one transaction, so a failure changes nothing.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

require_once dirname(__DIR__) . '/php/config_loader.php';
require_once dirname(__DIR__) . '/php/db.php';

/* ------------------------------------------------------------- arguments -- */
$apply = in_array('--yes', $argv, true);

$keep = [];
foreach ($argv as $i => $arg) {
    if ($arg === '--keep' && isset($argv[$i + 1])) {
        $keep[] = trim((string) $argv[$i + 1]);
    } elseif (strpos($arg, '--keep=') === 0) {
        $keep[] = trim(substr($arg, 7));
    }
}
$keep = array_values(array_unique(array_filter($keep, static fn (string $v): bool => $v !== '')));

/** One scalar count. */
function count_rows(PDO $pdo, string $sql, array $args = []): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);

    return (int) $stmt->fetchColumn();
}

/* ------------------------------------------------------- who gets removed -- */
// Admins are always kept; --keep protects named accounts as well.
// A name may be given as the username or as the ID Number.
$keepCond   = '';
$keepParams = [];

if ($keep !== []) {
    $marks      = implode(',', array_fill(0, count($keep), '?'));
    $keepCond   = "username IN ($marks) OR id_number IN ($marks)";
    $keepParams = array_merge($keep, $keep);
}

$where = "role = 'user'" . ($keepCond === '' ? '' : " AND NOT ($keepCond)");

$stmt = $pdo->prepare("SELECT id_number, username, role, is_verified FROM users WHERE $where ORDER BY username");
$stmt->execute($keepParams);
$doomed = $stmt->fetchAll(PDO::FETCH_ASSOC);

$keptSql = "SELECT id_number, username, role FROM users
             WHERE role = 'admin'" . ($keepCond === '' ? '' : " OR ($keepCond)") . "
             ORDER BY role, username";

$stmt = $pdo->prepare($keptSql);
$stmt->execute($keepParams);
$kept = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------------------------------------------------------------- report -- */
echo PHP_EOL;
echo '=== Velocity Rides — demo reset ' . str_repeat('=', 30) . PHP_EOL;
echo 'Mode                 : ' . ($apply ? 'APPLY (deleting)' : 'DRY RUN (nothing is deleted)') . PHP_EOL;
echo str_repeat('-', 66) . PHP_EOL;

echo 'WILL BE DELETED (' . count($doomed) . '):' . PHP_EOL;
if ($doomed === []) {
    echo '   (none)' . PHP_EOL;
}
foreach ($doomed as $row) {
    echo '   - ' . $row['username'] . '  (' . $row['id_number'] . ')'
       . ($row['is_verified'] ? '' : '  [not verified]') . PHP_EOL;
}

echo PHP_EOL . 'WILL BE KEPT (' . count($kept) . '):' . PHP_EOL;
foreach ($kept as $row) {
    echo '   + ' . $row['username'] . '  (' . $row['id_number'] . ')  [' . $row['role'] . ']' . PHP_EOL;
}

echo PHP_EOL . str_repeat('-', 66) . PHP_EOL;
echo 'OTP codes            : ' . count_rows($pdo, 'SELECT COUNT(*) FROM otp_codes')
   . '   (will be DELETED — single-use, may block a fresh request)' . PHP_EOL;
echo 'IP blocks            : ' . count_rows($pdo, 'SELECT COUNT(*) FROM ip_blocks')
   . '   (will be DELETED — so nobody is locked out)' . PHP_EOL;
echo 'Activity log rows    : ' . count_rows($pdo, 'SELECT COUNT(*) FROM activity_log')
   . '   (KEPT — protection 9 / S11, append-only)' . PHP_EOL;
echo 'Security flags       : ' . count_rows($pdo, 'SELECT COUNT(*) FROM security_flags')
   . '   (KEPT — findings of the monitoring script)' . PHP_EOL;
echo 'Bikes / rentals      : ' . count_rows($pdo, 'SELECT COUNT(*) FROM bikes')
   . ' / ' . count_rows($pdo, 'SELECT COUNT(*) FROM rentals') . '   (KEPT)' . PHP_EOL;
echo str_repeat('-', 66) . PHP_EOL;

if (!$apply) {
    echo 'Dry run only. To apply, add --yes:' . PHP_EOL;
    echo '   C:\\xampp\\php\\php.exe scripts\\reset_demo.php'
       . ($keep === [] ? '' : ' --keep ' . implode(' --keep ', $keep)) . ' --yes' . PHP_EOL . PHP_EOL;
    exit(0);
}

/* --------------------------------------------------------------- deletion -- */
$ids = array_map(static fn (array $r): string => (string) $r['id_number'], $doomed);

try {
    $pdo->beginTransaction();

    if ($ids !== []) {
        $marks = implode(',', array_fill(0, count($ids), '?'));

        // 1. Answers and password history of the doomed accounts.
        $pdo->prepare("DELETE FROM security_answers WHERE user_ref IN ($marks)")->execute($ids);
        $pdo->prepare("DELETE FROM password_history WHERE user_ref IN ($marks)")->execute($ids);

        // 2. The accounts. The admin is excluded by the WHERE clause.
        $pdo->prepare("DELETE FROM users WHERE role = 'user' AND id_number IN ($marks)")->execute($ids);
    }

    // 3. Every one-time code: single-use, and the 3-per-15-minutes rule
    //    would otherwise block a fresh request during the demo.
    $pdo->exec('DELETE FROM otp_codes');

    // 4. Lift every IP block so the demo machine is never refused.
    $pdo->exec('DELETE FROM ip_blocks');

    // 5. Clean lockout slate for everybody who survived.
    $pdo->exec('UPDATE users SET failed_attempts = 0, lock_tier = 0, locked_until = NULL');

    $pdo->commit();

    echo 'Deleted ' . count($ids) . ' account(s).' . PHP_EOL;
    echo 'Accounts left: ' . count_rows($pdo, 'SELECT COUNT(*) FROM users') . PHP_EOL;
    echo PHP_EOL . 'Done. The kept accounts can log in, and a kept Gmail is free to register again.' . PHP_EOL;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[RESET_DEMO] ' . $ex->getMessage());
    fwrite(STDERR, 'Reset failed, nothing was changed: ' . $ex->getMessage() . PHP_EOL);
    exit(1);
}

echo PHP_EOL;
