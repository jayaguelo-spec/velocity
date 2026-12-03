<?php
/**
 * tests/http_smoke.php - the smoke test that talks to the running server.
 *
 * Unit tests (tests/validate_test.php) prove the rules. This file proves the
 * pages themselves answer correctly: the public pages load, the CAPTCHA is a
 * real PNG, the security headers are sent, and every protected page sends an
 * anonymous visitor back to the sign-in page instead of showing data.
 *
 * Apache must be running. Run it from the project folder:
 *   C:\xampp\php\php.exe tests\http_smoke.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

require_once dirname(__DIR__) . '/php/config_loader.php';

$base = rtrim((string) (app_config()['app']['base_url'] ?? ''), '/');
if ($base === '') {
    fwrite(STDERR, "No base_url in the configuration.\n");
    exit(1);
}

$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "[PASS] $label\n";
        return;
    }
    $failed++;
    echo "[FAIL] $label" . ($detail === '' ? '' : "\n        $detail") . "\n";
}

/** One request: status, headers and the body. */
function fetch(string $url, bool $follow = false): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'VelocityRides-smoke-test',
    ]);
    $response = curl_exec($handle);
    if ($response === false) {
        $error = curl_error($handle);
        curl_close($handle);
        return ['status' => 0, 'headers' => [], 'body' => '', 'error' => $error];
    }
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);

    $rawHeaders = substr($response, 0, $headerSize);
    $headers = [];
    foreach (preg_split('/\r?\n/', trim($rawHeaders)) as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    return [
        'status' => $status,
        'headers' => $headers,
        'body' => substr($response, $headerSize),
        'error' => '',
    ];
}

echo "Velocity Rides - HTTP smoke test\n";
echo "server: $base\n";
echo str_repeat('=', 74) . "\n\n";

/* ---------------- The public pages ----------------------------------- */
echo "Public pages\n";
$login = fetch($base . '/login.php');
check('login.php answers', $login['status'] === 200, 'status ' . $login['status'] . ' ' . $login['error']);
check('the sign-in form is there', str_contains($login['body'], 'Welcome to Velocity Rides'));
check('the form carries a CSRF token', str_contains($login['body'], 'name="csrf_token"'));
check('the CAPTCHA element is on the page', str_contains($login['body'], 'captcha_image.php'));

$privacy = fetch($base . '/privacy.php');
check('privacy.php answers', $privacy['status'] === 200, 'status ' . $privacy['status']);
check('the privacy note mentions RA 10173', str_contains($privacy['body'], '10173'));

$register = fetch($base . '/register.php');
check('register.php answers', $register['status'] === 200, 'status ' . $register['status']);
check('the registration form is there', str_contains($register['body'], 'Join the ride'));
check('the consent checkbox is there', str_contains($register['body'], 'name="consent"'));

$forgot = fetch($base . '/forgot_password.php');
check('forgot_password.php answers', $forgot['status'] === 200, 'status ' . $forgot['status']);

/* ---------------- The CAPTCHA is a real picture ---------------------- */
echo "\nCAPTCHA\n";
$captcha = fetch($base . '/captcha_image.php');
$picture = substr($captcha['body'], 0, 8);
check('captcha_image.php answers', $captcha['status'] === 200, 'status ' . $captcha['status']);
check('it is sent as image/png', str_contains($captcha['headers']['content-type'] ?? '', 'image/png'),
    'content-type: ' . ($captcha['headers']['content-type'] ?? 'missing'));
check('the body starts with the PNG signature', $picture === "\x89PNG\r\n\x1A\n",
    'first bytes: ' . bin2hex(substr($captcha['body'], 0, 4)));

/* ---------------- The security headers ------------------------------- */
echo "\nHeaders\n";
check('X-Frame-Options: DENY', ($login['headers']['x-frame-options'] ?? '') === 'DENY');
check('X-Content-Type-Options: nosniff', ($login['headers']['x-content-type-options'] ?? '') === 'nosniff');
check('Referrer-Policy is set', ($login['headers']['referrer-policy'] ?? '') !== '', 
    'got: ' . ($login['headers']['referrer-policy'] ?? 'missing'));
check('the pages are not cached', str_contains($login['headers']['cache-control'] ?? '', 'no-store'),
    'cache-control: ' . ($login['headers']['cache-control'] ?? 'missing'));
check('the PHP version is not announced', !isset($login['headers']['x-powered-by']));

/* ---------------- Protected pages stay closed ------------------------ */
echo "\nProtected pages\n";
foreach (['dashboard.php' => 'login.php', 'admin.php' => 'login.php', 'change_password.php' => 'forgot_password.php'] as $page => $target) {
    /* change_password.php is only reachable through the verified OTP flow,
       so an anonymous visitor is sent to forgot_password.php on purpose
       (Appendix D, "Your call: how does the verified user reach Change
       Password?"). */
    $anonymous = fetch($base . '/' . $page);
    $location = $anonymous['headers']['location'] ?? '';
    check($page . ' sends an anonymous visitor to the ' . $target . ' page',
        in_array($anonymous['status'], [302, 303], true) && str_contains($location, $target),
        'status ' . $anonymous['status'] . ', location ' . ($location === '' ? 'missing' : $location));
    check($page . ' leaks no dashboard text', !str_contains($anonymous['body'], 'Security Monitoring'));
}

/* ---------------- The private configuration is not served ------------ */
echo "\nSecrets\n";
foreach (['config.php', 'php/config.php', '../velocity_config/config.php'] as $path) {
    $probe = fetch($base . '/' . $path);
    check($path . ' is not served', $probe['status'] !== 200 || !str_contains($probe['body'], 'app_key'),
        'status ' . $probe['status']);
}

echo "\n" . str_repeat('-', 74) . "\n";
echo "$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
