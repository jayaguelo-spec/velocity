<?php
/**
 * login.php — handout section 8: a two-step log-in.
 *
 * Step 1: username, password and CAPTCHA. Nothing is created yet.
 * Step 2: the six-digit code from the email. Only now is the session built,
 *         and the session ID is regenerated first (protection 6).
 *
 * Everything the page shows on a mistake is "Invalid username or password.",
 * whether or not the account exists (protection 4).
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/captcha.php';
require_once __DIR__ . '/php/otp.php';
require_once __DIR__ . '/php/mailer.php';
require_once __DIR__ . '/php/lockout.php';
require_once __DIR__ . '/php/layout.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$ip       = client_ip();
$ipLeft   = ip_block_seconds_left($pdo, $ip);
$pending  = $_SESSION['login_pending'] ?? null;
$step     = $pending ? 'otp' : 'password';
$error    = null;
$errors   = [];
$notice   = null;
$typed    = '';
$lockLeft = 0;
$cooldown = $pending ? otp_cooldown_left($pdo, $pending['id_number'], 'login') : 0;

/** The visible counter behind the "Forgot Password?" link (section 8.2). */
function ui_failures(): int
{
    return (int) ($_SESSION['login_failures'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    $action = (string) ($_POST['action'] ?? 'password');

    /* ==========================================================
     * Step 1 — username, password, captcha
     * ========================================================== */
    if ($action === 'password') {
        $typed    = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $_SESSION['login_last_username'] = $typed;

        // Protection 5: a blocked machine is refused before anything is checked.
        if ($ipLeft > 0) {
            log_event($pdo, 'LOGIN_FAILED', $typed, null, 'Refused: IP is blocked');
            $error = 'Too many failed attempts from this network. Try again in '
                   . max(1, (int) ceil($ipLeft / 60)) . ' minute(s).';
            http_response_code(429);
        } elseif (!captcha_check((string) ($_POST['captcha'] ?? ''))) {
            // Section 7 "your call": a failed captcha counts toward the IP
            // counter only, so a bot cannot lock an account it cannot name.
            $errors['captcha'] = 'The characters you typed do not match the image.';
            log_event($pdo, 'CAPTCHA_FAILED', $typed, null, 'Log-in captcha');
            $_SESSION['login_failures'] = ui_failures() + 1;
            ip_register_failure($pdo, $ip, $SEED);
        } elseif ($typed === '') {
            $errors['username'] = 'Username is required.';
        } elseif ($password === '') {
            $errors['password'] = 'Password is required.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, id_number, username, first_name, last_name, email, password,
                        role, is_verified, failed_attempts, lock_tier, locked_until,
                        GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), locked_until)) AS lock_left
                   FROM users WHERE username = ?'
            );
            $stmt->execute([$typed]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($user === null) {
                // Same message, no alert email, one more mark against the IP.
                log_event($pdo, 'LOGIN_FAILED', $typed, null, 'Unknown username');
                ip_register_failure($pdo, $ip, $SEED);
                $error = 'Invalid username or password.';
                $_SESSION['login_failures'] = ui_failures() + 1;
            } elseif ((int) $user['lock_left'] > 0) {
                // The lockout is a database rule: reloading changes nothing.
                $lockLeft = (int) $user['lock_left'];
                log_event($pdo, 'LOGIN_FAILED', $typed, $user['id_number'], 'Refused: account is locked');
                $error = 'Too many failed attempts. Try again in '
                       . max(1, (int) ceil($lockLeft / 60)) . ' minute(s).';
                http_response_code(429);
            } elseif (!password_verify($password, $user['password'])) {
                // A lockout that has already run out starts a fresh count,
                // but the tier already reached is remembered.
                $previous = (int) $user['failed_attempts'];
                if ($user['locked_until'] !== null && (int) $user['lock_left'] === 0) {
                    $previous = 0;
                }

                $failures = $previous + 1;
                $tier     = lockout_tier_for($failures);

                if ($tier > (int) $user['lock_tier']) {
                    $seconds  = lockout_seconds($tier, $SEED);
                    $lockLeft = $seconds;

                    $pdo->prepare(
                        'UPDATE users
                            SET failed_attempts = ?, lock_tier = ?,
                                locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND)
                          WHERE id_number = ?'
                    )->execute([$failures, $tier, $seconds, $user['id_number']]);

                    log_event($pdo, 'LOCKOUT_TIER_' . $tier, $typed, $user['id_number'], $failures . ' consecutive failures');
                    send_lockout_alert($pdo, $user, $failures, $tier, $typed);

                    $error = 'Too many failed attempts. Your account is locked for '
                           . $seconds . ' second(s).';
                } else {
                    $pdo->prepare('UPDATE users SET failed_attempts = ? WHERE id_number = ?')
                        ->execute([$failures, $user['id_number']]);
                    $error = 'Invalid username or password.';
                }

                log_event($pdo, 'LOGIN_FAILED', $typed, $user['id_number'], 'Wrong password');
                ip_register_failure($pdo, $ip, $SEED);
                $_SESSION['login_failures'] = ui_failures() + 1;
            } elseif ((int) $user['is_verified'] !== 1) {
                // The password is right, so this is the owner — send the
                // registration code again instead of saying anything else.
                $otp = otp_issue($pdo, $user['id_number'], 'register', $SEED);

                if ($otp['code'] !== null) {
                    $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));
                    send_mail(
                        $user['email'],
                        'Verify your account — ' . $CONFIG['app']['name'],
                        otp_mail_body('Verify your account', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                    );
                    log_event($pdo, 'OTP_SENT', $user['username'], $user['id_number'], 'Registration code re-sent at log-in');
                }

                $_SESSION['pending_verify'] = [
                    'id_number' => $user['id_number'],
                    'username'  => $user['username'],
                    'email'     => $user['email'],
                    'issued_at' => time(),
                ];

                header('Location: verify.php');
                exit;
            } else {
                $otp = otp_issue($pdo, $user['id_number'], 'login', $SEED);

                if ($otp['code'] === null) {
                    $error = $otp['error'];
                } else {
                    $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));
                    send_mail(
                        $user['email'],
                        'Your log-in code — ' . $CONFIG['app']['name'],
                        otp_mail_body('Your log-in code', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                    );
                    log_event($pdo, 'OTP_SENT', $user['username'], $user['id_number'], 'Log-in code emailed');

                    $_SESSION['login_pending'] = [
                        'id_number' => $user['id_number'],
                        'username'  => $user['username'],
                        'email'     => $user['email'],
                        'issued_at' => time(),
                    ];

                    header('Location: login.php');
                    exit;
                }
            }
        }
    }

    /* ==========================================================
     * Step 2 — the emailed code
     * ========================================================== */
    if ($action === 'otp') {
        if (!$pending) {
            // Section 6.2: the step cannot be skipped by typing the URL.
            header('Location: login.php');
            exit;
        }

        if (isset($_POST['resend'])) {
            $otp = otp_issue($pdo, $pending['id_number'], 'login', $SEED);

            if ($otp['code'] === null) {
                $error = $otp['error'];
            } else {
                $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));
                send_mail(
                    $pending['email'],
                    'Your log-in code — ' . $CONFIG['app']['name'],
                    otp_mail_body('Your log-in code', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                );
                log_event($pdo, 'OTP_SENT', $pending['username'], $pending['id_number'], 'Log-in code re-sent');
                $notice = 'A new code has been sent to ' . $pending['email'] . '.';
            }

            $cooldown = otp_cooldown_left($pdo, $pending['id_number'], 'login');
        } elseif (isset($_POST['cancel'])) {
            unset($_SESSION['login_pending']);
            header('Location: login.php');
            exit;
        } else {
            $code = trim((string) ($_POST['code'] ?? ''));

            if (!preg_match('/^\d{6}$/', $code)) {
                $errors['code'] = 'Enter the six-digit code from your email.';
            } else {
                $result = otp_verify($pdo, $pending['id_number'], 'login', $code);

                if ($result === 'ok') {
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE id_number = ?');
                    $stmt->execute([$pending['id_number']]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$user) {
                        $error = 'Invalid username or password.';
                    } else {
                        // A successful log-in resets the failure counter (8.3).
                        $pdo->prepare(
                            'UPDATE users SET failed_attempts = 0, lock_tier = 0, locked_until = NULL WHERE id_number = ?'
                        )->execute([$user['id_number']]);

                        session_regenerate_id(true);           // protection 6

                        $fullName = trim($user['first_name'] . ' ' . $user['last_name']);

                        $_SESSION['user'] = [
                            'id_number' => $user['id_number'],
                            'id'        => $user['id'],
                            'username'  => $user['username'],
                            'name'      => $fullName,
                            'email'     => $user['email'],
                            'role'      => $user['role'],
                        ];

                        // the older pages of the system still read these keys
                        $_SESSION['user_id']       = $user['id'];
                        $_SESSION['user_name']     = $fullName;
                        $_SESSION['user_email']    = $user['email'];
                        $_SESSION['last_activity'] = time();

                        unset($_SESSION['login_pending'], $_SESSION['login_failures'], $_SESSION['login_last_username']);

                        log_event($pdo, 'LOGIN_SUCCESS', $user['username'], $user['id_number'], 'Password and OTP accepted');

                        header('Location: index.php');
                        exit;
                    }
                } else {
                    log_event($pdo, 'OTP_FAILED', $pending['username'], $pending['id_number'], 'Log-in code: ' . $result);
                    ip_register_failure($pdo, $ip, $SEED);

                    $errors['code'] = match ($result) {
                        'expired'   => 'That code has expired. Request a new one.',
                        'cancelled' => 'Too many wrong codes. Request a new one.',
                        'none'      => 'There is no active code. Request a new one.',
                        default     => 'That code is not correct.',
                    };
                }
            }
        }
    }
}

$lastTyped  = $typed !== '' ? $typed : (string) ($_SESSION['login_last_username'] ?? '');
$failCount  = $lastTyped !== '' ? login_failure_count($pdo, $lastTyped) : 0;
$showForgot = max(ui_failures(), $failCount) >= $SEED['fails_before_forgot'];
?>
<?php page_start('Log-in — ' . $CONFIG['app']['name']); ?>
<?php site_header('login'); ?>

<?php if ($step === 'otp'): ?>
<main class="auth-main is-single">
    <section class="card narrow">
        <h2>Check your email</h2>
        <p class="card-sub">
            We sent a six-digit code to <strong><?php echo e($pending['email']); ?></strong>.
            It expires in <?php echo (int) $SEED['otp_expiry_minutes']; ?> minutes.
        </p>

        <?php echo alert_box($error); ?>
        <?php echo alert_box($notice, 'ok'); ?>

        <form method="post" action="login.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="otp">

            <?php
            echo form_field('code', 'Six-digit code', [
                'required'    => true,
                'error'       => $errors['code'] ?? null,
                'placeholder' => '000000',
                'full'        => true,
                'attrs'       => 'inputmode="numeric" maxlength="6" autocomplete="one-time-code"',
            ]);
            ?>

            <button type="submit" class="btn">Verify and log in</button>
        </form>

        <form method="post" action="login.php" class="resend-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="otp">
            <button type="submit" name="resend" value="1" class="btn btn-ghost"
                    id="resendBtn" data-cooldown="<?php echo (int) $cooldown; ?>"
                    <?php echo $cooldown > 0 ? 'disabled' : ''; ?>>
                <?php echo $cooldown > 0 ? 'Resend available in ' . (int) $cooldown . 's' : 'Resend code'; ?>
            </button>
        </form>

        <form method="post" action="login.php" class="resend-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="otp">
            <button type="submit" name="cancel" value="1" class="link-button">Use a different account</button>
        </form>
    </section>
</main>

<?php else: ?>
<main class="auth-main">
    <section class="auth-hero">
        <h1>Welcome back.<br><span>Ride protected.</span></h1>
        <p>Log in to reserve a bike and see your rental records. Two steps: your password, then a six-digit code sent to your email.</p>
        <ul>
            <li><i class="fa-solid fa-shield-halved"></i><span>A short lockout follows repeated failures, and the owner is warned by email.</span></li>
            <li><i class="fa-solid fa-key"></i><span>No session is created until the emailed code is accepted.</span></li>
            <li><i class="fa-solid fa-bicycle"></i><span>Mountain, road, electric or hybrid — your next ride is one log-in away.</span></li>
        </ul>
    </section>

    <section class="card narrow">
        <h2>Log in</h2>
        <p class="card-sub">Fields marked <span class="text-danger">*</span> are required.</p>

        <?php echo alert_box($error); ?>

        <?php if ($lockLeft > 0): ?>
            <div class="alert alert-error" id="lockBanner" data-seconds="<?php echo (int) $lockLeft; ?>">
                Too many failed attempts. Try again in <strong id="lockCountdown"><?php echo (int) $lockLeft; ?></strong> second(s).
            </div>
        <?php endif; ?>

        <?php if ($ipLeft > 0): ?>
            <div class="alert alert-error">
                This network is blocked after too many failed attempts. Try again in
                <?php echo max(1, (int) ceil($ipLeft / 60)); ?> minute(s).
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-info">You were logged out after a period of inactivity.</div>
        <?php endif; ?>

        <?php if (isset($_GET['loggedout'])): ?>
            <div class="alert alert-ok">You have been logged out.</div>
        <?php endif; ?>

        <form id="loginForm" method="post" action="login.php" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="password">

            <div class="form-grid is-one-column">
                <?php
                echo form_field('username', 'Username', [
                    'required' => true,
                    'value'    => $typed,
                    'error'    => $errors['username'] ?? null,
                    'full'     => true,
                    'attrs'    => 'autocomplete="username"',
                ]);
                ?>

                <div class="field full">
                    <label for="password">Password<span class="req" aria-hidden="true">*</span></label>
                    <div class="pass-row">
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password"
                               class="<?php echo isset($errors['password']) ? 'is-bad' : ''; ?>">
                        <button type="button" class="pass-toggle" id="togglePassword"
                                aria-label="Show password">Show</button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="error"><?php echo e($errors['password']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label for="captcha">Type the characters in the image<span class="req" aria-hidden="true">*</span></label>
                    <div class="captcha-row">
                        <?php echo captcha_img_tag(); ?>
                        <input type="text" id="captcha" name="captcha" required autocomplete="off" maxlength="6"
                               class="<?php echo isset($errors['captcha']) ? 'is-bad' : ''; ?>"
                               placeholder="6 characters">
                    </div>
                    <?php if (isset($errors['captcha'])): ?>
                        <div class="error"><?php echo e($errors['captcha']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <button type="submit" class="btn" id="loginBtn"
                            <?php echo ($lockLeft > 0 || $ipLeft > 0) ? 'disabled' : ''; ?>>Log in</button>
                </div>
            </div>
        </form>

        <div class="card-footer">
            <?php if ($showForgot): ?>
                <p class="forgot-line">
                    <a href="forgot_password.php">Forgot Password? Reset Here</a>
                </p>
            <?php endif; ?>
            <p>
                No account yet?
                <a href="register.php" id="registerLink"
                   <?php echo ($lockLeft > 0 || $ipLeft > 0) ? 'class="is-disabled" aria-disabled="true"' : ''; ?>>Please register here</a>
            </p>
        </div>
    </section>
</main>
<?php endif; ?>

<?php page_end($step === 'otp' ? ['js/captcha.js', 'js/otp.js'] : ['js/captcha.js', 'js/login.js']); ?>
