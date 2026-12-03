<?php
/**
 * scripts/verify_setup.php — the check that runs ten minutes before the demo.
 *
 * It answers one question: is this machine ready to show the system? It
 * looks at the PHP build, the extensions the pages need, where the private
 * config really lives, whether that file starts with a byte-order mark, the
 * database and its nine tables, and the log folder. It changes nothing.
 *
 * Run it from the project folder:
 *   C:\xampp\php\php.exe scripts\verify_setup.php
 *
 * Exit code 0 means every check passed; 1 means at least one FAIL.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

require_once dirname(__DIR__) . '/php/config_loader.php';
require_once dirname(__DIR__) . '/php/seed.php';
require_once dirname(__DIR__) . '/php/db.php';

$failures = 0;
$warnings = 0;

function report(string $state, string $label, string $detail): void
{
    printf("[%-4s] %-38s %s\n", $state, $label, $detail);
}

function pass(string $label, string $detail = 'ok'): void
{
    report('PASS', $label, $detail);
}

function warn(string $label, string $detail): void
{
    global $warnings;
    $warnings++;
    report('WARN', $label, $detail);
}

function fail(string $label, string $detail): void
{
    global $failures;
    $failures++;
    report('FAIL', $label, $detail);
}

echo "Velocity Rides - setup check\n";
echo str_repeat('=', 74) . "\n";

/* 1. The PHP build. */
if (PHP_VERSION_ID >= 80000) {
    pass('PHP version', PHP_VERSION);
} else {
    fail('PHP version', PHP_VERSION . ' - PHP 8.0 or newer is required');
}

/* 2. The extensions the pages actually use. */
$extensions = [
    'pdo_mysql' => 'the database',
    'gd'        => 'the CAPTCHA picture',
    'mbstring'  => 'the text helpers',
    'openssl'   => 'the encrypted columns',
    'session'   => 'the sign-in',
];
foreach ($extensions as $extension => $purpose) {
    if (extension_loaded($extension)) {
        pass('Extension ' . $extension, $purpose);
    } else {
        fail('Extension ' . $extension, 'missing - needed for ' . $purpose);
    }
}

/* 3. Where the private config lives, and how it starts. */
$outside = APP_PRIVATE_DIR . DIRECTORY_SEPARATOR . 'config.php';
$inside  = APP_ROOT . DIRECTORY_SEPARATOR . 'config.php';
if (is_file($outside)) {
    pass('Private config', 'outside the web root: ' . $outside);
} elseif (is_file($inside)) {
    warn('Private config', 'config.php is inside the web root - move it to ' . APP_PRIVATE_DIR);
} else {
    fail('Private config', 'not found - copy config.sample.php to ' . $outside);
}

$configFile = is_file($outside) ? $outside : (is_file($inside) ? $inside : null);
if ($configFile !== null) {
    $head = (string) file_get_contents($configFile, false, null, 0, 3);
    if ($head === "\xEF\xBB\xBF") {
        warn('Config byte-order mark', 'the file starts with EF BB BF - re-save it as UTF-8 without BOM');
    } else {
        pass('Config byte-order mark', 'none');
    }
}

$config = app_config();

/* 4. The application key. */
$appKey = (string) ($config['app']['app_key'] ?? '');
if ($appKey === '' || $appKey === 'CHANGE_ME_WITH_base64_of_32_random_bytes') {
    fail('Application key', 'still the sample value - generate one with php -r "echo base64_encode(random_bytes(32));"');
} elseif (strlen((string) base64_decode($appKey, true)) < 32) {
    warn('Application key', 'shorter than 32 bytes');
} else {
    pass('Application key', '32 bytes');
}

/* 5. The demo switches. */
$idle = (int) ($config['app']['idle_timeout_seconds'] ?? 0);
pass('Idle timeout', $idle > 0 ? $idle . ' s (demo override)' : '900 s (the official 15 minutes)');
$smtpOn = !empty($config['smtp']['enabled']);
pass('SMTP', $smtpOn ? 'enabled - codes are really mailed' : 'disabled - codes are written to ' . APP_LOG_DIR);

/* 6. The log folder, which must stay outside the web root. */
if (is_dir(APP_LOG_DIR) && is_writable(APP_LOG_DIR)) {
    pass('Log folder', APP_LOG_DIR);
} else {
    fail('Log folder', 'missing or not writable: ' . APP_LOG_DIR);
}

/* 7. The database and its nine tables. */
$tables = [
    'users', 'security_answers', 'otp_codes', 'activity_log',
    'password_history', 'security_flags', 'ip_blocks', 'bikes', 'rentals',
];
try {
    $pdo->query('SELECT 1');
    pass('Database connection', $config['db']['name']);

    $stmt = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
    $stmt->execute([$config['db']['name']]);
    $present = array_column($stmt->fetchAll(), 'TABLE_NAME');

    foreach ($tables as $table) {
        if (in_array($table, $present, true)) {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
            pass('Table ' . $table, $count . ' row' . ($count === 1 ? '' : 's'));
        } else {
            fail('Table ' . $table, 'missing - import bikerental_db.sql');
        }
    }
} catch (Throwable $error) {
    fail('Database connection', 'cannot connect - is MySQL green in the XAMPP panel?');
}

echo str_repeat('-', 74) . "\n";
if ($failures === 0) {
    echo $warnings === 0
        ? "READY - every check passed.\n"
        : "READY - every check passed, with " . $warnings . " warning(s) to look at.\n";
    exit(0);
}
echo "NOT READY - " . $failures . " check(s) failed, " . $warnings . " warning(s).\n";
exit(1);
