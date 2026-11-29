<?php
/**
 * scripts/monitor.php — the monitoring script required by §14.
 *
 * What it does, in the handout's words:
 *   §14.1  reads the activity log for the last 24 hours and looks for four
 *          patterns:
 *            1. one IP address with more failures than the fixed threshold;
 *            2. one username that failed from three or more different IPs;
 *            3. five or more OTP failures for the same account inside ten
 *               minutes;
 *            4. any successful log-in between 00:00 and 04:59.
 *          Each finding is written to the security_flags table, and the same
 *          pattern/target is never flagged twice on the same day.
 *   §14.2  it runs on the command line and prints a readable report. Opened
 *          in a browser it returns "Page Not Found." and does nothing else.
 *   §14.3  every query is a prepared statement, and the only table it writes
 *          is security_flags — it never edits the activity log.
 *
 * Run it from the project folder:
 *   C:\xampp\php\php.exe scripts\monitor.php
 */

// §14.2 — command line only. A browser must not be able to trigger a scan.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

require_once dirname(__DIR__) . '/php/config_loader.php';
require_once dirname(__DIR__) . '/php/seed.php';
require_once dirname(__DIR__) . '/php/db.php';

/** How far back the scan looks. */
const LOOKBACK_HOURS = 24;

/** Pattern 3: this many OTP failures inside this many seconds. */
const OTP_WINDOW_SECONDS = 600;
const OTP_FAILS_PER_WINDOW = 5;

/** Pattern 2: an account failing from this many different addresses. */
const TARGETED_IP_COUNT = 3;

/** Pattern 4: anything that succeeds before this hour (00:00 - 04:59). */
const OFF_HOURS_END = 5;

$threshold = (int) seed_params()['ip_block_threshold'];

/**
 * Write one finding, unless the same pattern/target was already flagged today.
 *
 * The unique key uniq_flag_day (pattern, target, flag_date) does the checking,
 * so running the script twice in one day cannot duplicate anything.
 *
 * @return bool True when a new row was written.
 */
function write_flag(PDO $pdo, string $pattern, string $severity, string $target, string $message): bool
{
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO security_flags (pattern, severity, target, message, flag_date, created_at)
         VALUES (?, ?, ?, ?, CURDATE(), NOW())'
    );
    $stmt->execute([
        mb_substr($pattern, 0, 40),
        mb_substr($severity, 0, 10),
        mb_substr($target, 0, 100),
        mb_substr($message, 0, 255),
    ]);

    return $stmt->rowCount() === 1;
}

// ---------------------------------------------------------------
// Pattern 1 — one IP address above the fixed failure threshold.
// ---------------------------------------------------------------
$ipFindings = [];

$stmt = $pdo->prepare(
    'SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
     FROM activity_log
     WHERE event_type = \'LOGIN_FAILED\'
       AND ip_address IS NOT NULL
       AND created_at >= (NOW() - INTERVAL ? HOUR)
     GROUP BY ip_address
     HAVING failures > ?
     ORDER BY failures DESC'
);
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->bindValue(2, $threshold, PDO::PARAM_INT);
$stmt->execute();

foreach ($stmt->fetchAll() as $row) {
    $ipFindings[] = [
        'pattern'  => 'IP over threshold',
        'severity' => 'HIGH',
        'target'   => (string) $row['ip_address'],
        'message'  => $row['failures'] . ' failures from ' . $row['usernames']
                      . ' username(s) in 24 hours; threshold is ' . $threshold . '.',
    ];
}

// ---------------------------------------------------------------
// Pattern 2 — one username failing from three or more addresses.
// ---------------------------------------------------------------
$targetedFindings = [];

$stmt = $pdo->prepare(
    'SELECT username_typed, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS failures
     FROM activity_log
     WHERE event_type = \'LOGIN_FAILED\'
       AND username_typed IS NOT NULL
       AND ip_address IS NOT NULL
       AND created_at >= (NOW() - INTERVAL ? HOUR)
     GROUP BY username_typed
     HAVING ips >= ?
     ORDER BY ips DESC, failures DESC'
);
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->bindValue(2, TARGETED_IP_COUNT, PDO::PARAM_INT);
$stmt->execute();

foreach ($stmt->fetchAll() as $row) {
    $targetedFindings[] = [
        'pattern'  => 'Account targeted',
        'severity' => 'MEDIUM',
        'target'   => (string) $row['username_typed'],
        'message'  => $row['failures'] . ' failures from ' . $row['ips'] . ' different IP addresses in 24 hours.',
    ];
}

// ---------------------------------------------------------------
// Pattern 3 — five or more OTP failures for one account in ten minutes.
//
// The rows are read once and a sliding ten-minute window is walked in PHP,
// because a ten-minute window does not line up with clock hours in SQL.
// ---------------------------------------------------------------
$otpFindings = [];

$stmt = $pdo->prepare(
    'SELECT user_ref, username_typed, created_at
     FROM activity_log
     WHERE event_type = \'OTP_FAILED\'
       AND created_at >= (NOW() - INTERVAL ? HOUR)
     ORDER BY created_at ASC'
);
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->execute();

$otpTimes = [];
foreach ($stmt->fetchAll() as $row) {
    $account = trim((string) ($row['user_ref'] ?: $row['username_typed']));
    if ($account === '') {
        continue;
    }
    $otpTimes[$account][] = strtotime((string) $row['created_at']);
}

foreach ($otpTimes as $account => $times) {
    $left  = 0;
    $total = count($times);

    for ($right = 0; $right < $total; $right++) {
        while ($times[$right] - $times[$left] > OTP_WINDOW_SECONDS) {
            $left++;
        }

        if (($right - $left + 1) >= OTP_FAILS_PER_WINDOW) {
            $otpFindings[] = [
                'pattern'  => 'OTP guessing',
                'severity' => 'MEDIUM',
                'target'   => (string) $account,
                'message'  => OTP_FAILS_PER_WINDOW . ' or more OTP failures within '
                              . (OTP_WINDOW_SECONDS / 60) . ' minutes.',
            ];
            break;
        }
    }
}

// ---------------------------------------------------------------
// Pattern 4 — a successful log-in in the small hours (00:00 - 04:59).
// ---------------------------------------------------------------
$offHourFindings = [];

$stmt = $pdo->prepare(
    'SELECT username_typed, user_ref, ip_address, created_at
     FROM activity_log
     WHERE event_type = \'LOGIN_SUCCESS\'
       AND created_at >= (NOW() - INTERVAL ? HOUR)
       AND HOUR(created_at) < ?
     ORDER BY created_at DESC'
);
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->bindValue(2, OFF_HOURS_END, PDO::PARAM_INT);
$stmt->execute();

foreach ($stmt->fetchAll() as $row) {
    $offHourFindings[] = [
        'pattern'  => 'Off-hours log-in',
        'severity' => 'LOW',
        'target'   => (string) ($row['username_typed'] ?: $row['user_ref'] ?: 'unknown'),
        'message'  => 'Successful log-in at ' . date('g:i A', strtotime((string) $row['created_at']))
                      . ' from ' . ($row['ip_address'] ?? 'unknown address') . '.',
    ];
}

$findings = array_merge($ipFindings, $targetedFindings, $otpFindings, $offHourFindings);

// ---------------------------------------------------------------
// Write them, then report.
// ---------------------------------------------------------------
$written = 0;
$skipped = 0;

foreach ($findings as $finding) {
    if (write_flag($pdo, $finding['pattern'], $finding['severity'], $finding['target'], $finding['message'])) {
        $written++;
    } else {
        $skipped++;
    }
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM activity_log WHERE created_at >= (NOW() - INTERVAL ? HOUR)');
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->execute();
$scanned = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(event_type = 'LOGIN_FAILED'), 0) AS failed,
            COALESCE(SUM(event_type = 'OTP_FAILED'), 0)   AS otp_failed
     FROM activity_log
     WHERE created_at >= (NOW() - INTERVAL ? HOUR)"
);
$stmt->bindValue(1, LOOKBACK_HOURS, PDO::PARAM_INT);
$stmt->execute();
$counts = $stmt->fetch() ?: ['failed' => 0, 'otp_failed' => 0];

$line = str_repeat('-', 74);

echo PHP_EOL;
echo 'IT 107 Monitoring Report  -  ' . date('j F Y, g:i A') . ' ' . date('T') . PHP_EOL;
echo $line . PHP_EOL;
echo 'Scanned: ' . number_format($scanned) . ' events from the last ' . LOOKBACK_HOURS . ' hours.' . PHP_EOL;
echo 'Failed log-ins: ' . (int) $counts['failed'] . '    OTP failures: ' . (int) $counts['otp_failed']
     . '    IP threshold: ' . $threshold . PHP_EOL;
echo $line . PHP_EOL;

if ($findings === []) {
    echo 'No pattern matched. Nothing to flag.' . PHP_EOL;
} else {
    foreach ($findings as $finding) {
        echo '[' . str_pad($finding['severity'], 6) . '] '
            . str_pad($finding['pattern'], 20) . ' '
            . str_pad(mb_substr($finding['target'], 0, 22), 23) . ' '
            . $finding['message'] . PHP_EOL;
    }
}

echo $line . PHP_EOL;
echo 'New flags written: ' . $written . '    Already flagged today: ' . $skipped . PHP_EOL;
echo 'Open the dashboard to see them: dashboard.php' . PHP_EOL;
echo PHP_EOL;
