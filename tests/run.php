<?php
/**
 * tests/run.php - one command for the whole test suite.
 *
 *   C:\xampp\php\php.exe tests\run.php           (the rule tests only)
 *   C:\xampp\php\php.exe tests\run.php --http    (the rule tests and the
 *                                                  smoke test against the
 *                                                  running server)
 *
 * Apache and MySQL must be running for --http. The exit code is 0 only
 * when every file passed.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

$withHttp = in_array('--http', $argv, true) || in_array('--all', $argv, true);
$files = [__DIR__ . '/validate_test.php'];
if ($withHttp) {
    $files[] = __DIR__ . '/http_smoke.php';
}

$failed = 0;
$started = microtime(true);

foreach ($files as $file) {
    echo "\n### " . basename($file) . "\n";
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file);
    passthru($command, $code);
    if ($code !== 0) {
        $failed++;
    }
}

$seconds = number_format(microtime(true) - $started, 2);
echo "\n" . str_repeat('=', 74) . "\n";
echo $failed === 0
    ? "SUITE PASSED - " . count($files) . " file(s) in {$seconds}s\n"
    : "SUITE FAILED - $failed of " . count($files) . " file(s) failed\n";
if (!$withHttp) {
    echo "(the smoke test was skipped; add --http to include it)\n";
}
exit($failed === 0 ? 0 : 1);
