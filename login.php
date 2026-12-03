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
    // Flow: the landing page decides nothing — the role does.
    header('Location: ' . (is_admin() ? 'admin.php' : 'index.php'));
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

/* Wrong-password attempts counted PER TYPED ACCOUNT NAME, so switching to
   another account starts again at zero instead of continuing the last one's
   count. Counted for the name that was typed whether or not it exists, so the
   number never reveals which usernames are real (§9). */
function ui_failures_for(string $username): int
{
    $key = mb_strtolower(trim($username));
    return (int) ($_SESSION['login_failures_by_user'][$key] ?? 0);
}

function ui_failures_bump(string $username): void
{
    $key = mb_strtolower(trim($username));
    $_SESSION['login_failures_by_user'][$key] = ui_failures_for($username) + 1;
}

function ui_failures_clear(string $username): void
{
    $key = mb_strtolower(trim($username));
    unset($_SESSION['login_failures_by_user'][$key]);
}

/**
 * §8.2 — how many tries are left before the next lock.
 *
 * The lockout tiers fire on the 3rd, 6th and 9th consecutive failure
 * (LOCKOUT_THRESHOLDS in php/lockout.php), so every completed group of three
 * wrong passwords ends in a lock: 1st failure = 2 left, 2nd = 1 left, 3rd =
 * locked. After the lock expires the account gets three fresh tries.
 */
function ui_attempts_left(int $failures): int
{
    if ($failures <= 0) {
        return 3;
    }

    $used = $failures % 3;

    return $used === 0 ? 3 : 3 - $used;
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
            /* §9 "say nothing extra": the dedicated network panel below already
               shows the blocked notice, so no duplicate red line is printed. */
            http_response_code(429);
        } elseif (!captcha_check((string) ($_POST['captcha'] ?? ''))) {
            // Section 7 "your call": a failed captcha counts toward the IP
            // counter only, so a bot cannot lock an account it cannot name.
            // It is NOT a wrong password: counting it here used to eat one of
            // the three tries, so the "2 attempts left" counter could jump or
            // never appear at all.
            $errors['captcha'] = 'The characters you typed do not match the image.';
            log_event($pdo, 'CAPTCHA_FAILED', $typed, null, 'Log-in captcha');
            ip_register_failure($pdo, $ip, $SEED);
        } elseif ($typed === '') {
            $errors['username'] = 'Username is required.';
        } elseif ($password === '') {
            $errors['password'] = 'Password is required.';
        } else {
            $user = find_account($pdo, $typed);

            if ($user === null) {
                // Same message, no alert email, one more mark against the IP.
                log_event($pdo, 'LOGIN_FAILED', $typed, null, 'Unknown username');
                ip_register_failure($pdo, $ip, $SEED);
                $error = 'Invalid username or password.';
                $_SESSION['login_failures'] = ui_failures() + 1;
                ui_failures_bump($typed);
            } elseif ((int) $user['lock_left'] > 0) {
                // The lockout is a database rule: reloading changes nothing.
                $lockLeft = (int) $user['lock_left'];
                log_event($pdo, 'LOGIN_FAILED', $typed, $user['id_number'], 'Refused: account is locked');
                /* The countdown banner (#lockBanner) is the one and only notice,
                   so it can tick down and clear itself (§8.3). */
                http_response_code(429);
            } elseif (!password_verify($password, $user['password'])) {
                [$tier, $seconds] = record_account_failure($pdo, $user, $SEED, $typed);

                if ($seconds > 0) {
                    /* A tier was just reached: show the banner with the countdown
                       instead of a second, static red alert that never clears. */
                    $lockLeft = $seconds;
                } else {
                    $error = 'Invalid username or password.';
                }

                log_event($pdo, 'LOGIN_FAILED', $typed, $user['id_number'], 'Wrong password');
                ip_register_failure($pdo, $ip, $SEED);
                $_SESSION['login_failures'] = ui_failures() + 1;
                ui_failures_bump($typed);
            } elseif ((int) $user['is_verified'] !== 1) {
                // The password was right: the "wrong password" counter is done.
                $_SESSION['login_failures'] = 0;
                ui_failures_clear($typed);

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
                // The password was right: the "wrong password" counter is done.
                $_SESSION['login_failures'] = 0;
                ui_failures_clear($typed);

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
                        /* §8.4 — the idle clock must start when the user is
                           finally INSIDE the system (the dashboard), not on
                           the log-in form itself. Typing the password and the
                           OTP code must not eat into the session, so the
                           timestamp is cleared here and php/bootstrap.php
                           stamps it on the first page load after this
                           redirect (10 s demo / 15 min official). */
                        unset($_SESSION['last_activity']);

                        unset($_SESSION['login_pending'], $_SESSION['login_failures'], $_SESSION['login_last_username']);

                        log_event($pdo, 'LOGIN_SUCCESS', $user['username'], $user['id_number'], 'Password and OTP accepted');

                        // Flow: an admin opens the management panel, a customer
                        // opens the customer page (the public home page).
                        header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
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

$lastTyped   = $typed !== '' ? $typed : (string) ($_SESSION['login_last_username'] ?? '');
$lastAccount = $lastTyped !== '' ? find_account($pdo, $lastTyped) : null;
$failCount   = $lastTyped !== '' ? login_failure_count($pdo, $lastTyped) : 0;
$showForgot  = max(ui_failures(), $failCount) >= $SEED['fails_before_forgot'];

/* §8.3 — the countdown must survive a reload. Rather than trusting the session,
   ask the database how long is really left on this account's lock, so a page
   refresh (or clearing cookies) still shows the true remaining seconds and
   keeps the Log-in button and the register link disabled. */
if ($lockLeft === 0 && $lastAccount !== null) {
    $lockLeft = (int) $lastAccount['lock_left'];
}

/* §8.2 — how many tries are left before the next lock. For a registered name
   the number comes from the account row itself (failed_attempts), so a reload,
   a second tab or a cleared cookie cannot reset it; for a name that is not
   registered it comes from the per-name session counter, so an unknown name
   never reveals that it does not exist. */
$usedTries = $lastAccount !== null
    ? (int) $lastAccount['failed_attempts']
    : ui_failures_for($lastTyped);
$leftTries = ui_attempts_left($usedTries);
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

    <!-- ── Night-ride intro (PRESENTATION ONLY — every security check on this
         page is unchanged): the page opens dark, real cyclists ride the road,
         the camera crashes into the login page and the card appears out of the
         impact. The video is muted/autoplay; the crash itself is pure CSS. ── -->
    <div class="ride-scene" aria-hidden="true">
        <!-- Real cycling footage (muted, autoplay, no controls). It rides for
             ~1.9s, then the camera CRASHES: flash, shake, and the login card
             appears out of the impact. Falls back to the page background when
             videos or motion are not available. -->
        <video class="ride-video" src="images/ride-intro.mp4" autoplay muted playsinline
               preload="auto" tabindex="-1" disablepictureinpicture></video>
        <div class="ride-night"></div>

        <!-- crash effects -->
        <span class="ride-flash"></span>
        <span class="ride-ring"></span>
        <span class="ride-dust d1"></span>
        <span class="ride-dust d2"></span>
        <span class="ride-dust d3"></span>
    </div>
    <!-- ── LEFT PANEL: cyclists photo + branding ── -->
    <section class="auth-hero">
        <!-- Corner accent stripes -->
        <div class="hero-stripe-tl" aria-hidden="true"></div>
        <div class="hero-stripe-br" aria-hidden="true"></div>

        <!-- Top: Logo + tagline -->
        <div class="auth-hero-top">
            <a href="index.php" class="auth-hero-brand">
                <!-- V checkmark logo -->
                <svg viewBox="0 0 46 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="lg1" x1="4" y1="2" x2="42" y2="38" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#ffffff"/>
                            <stop offset="1" stop-color="#4cc0f5"/>
                        </linearGradient>
                    </defs>
                    <path d="M5 6L18.5 33L41 5" stroke="url(#lg1)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <!-- Text block -->
                <span class="auth-hero-brand-text">
                    <!-- "VelocityVibe" + bike icon on one row -->
                    <span class="auth-hero-name-row">
                        Velocity<em>Vibe</em>
                        <svg class="auth-hero-brand-bike" viewBox="0 0 26 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="4.5" cy="15.5" r="3.5"/><circle cx="21.5" cy="15.5" r="3.5"/>
                            <path d="M4.5 15.5 8.5 7h7l4 8.5"/><path d="M8 7h6"/>
                        </svg>
                    </span>
                    <!-- Tagline below the name row -->
                    <span class="auth-hero-tagline">Ride protected. Live stronger.</span>
                    <!-- Hand-drawn blue swoosh under the tagline (mockup) -->
                    <svg class="auth-hero-swoosh" viewBox="0 0 240 14" fill="none" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="swGrad" x1="0" y1="0" x2="240" y2="0" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#2b7cf7" stop-opacity="0"/>
                                <stop offset=".35" stop-color="#2b7cf7"/>
                                <stop offset="1" stop-color="#4cc0f5"/>
                            </linearGradient>
                        </defs>
                        <path d="M2 10C60 3.5 150 1.5 238 6" stroke="url(#swGrad)" stroke-width="3.5" stroke-linecap="round"/>
                    </svg>
                </span>
            </a>
        </div>

        <!-- Bottom: trust badge -->
        <div class="auth-hero-bottom">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.75 20 6v5.6c0 4.9-3.4 8.4-8 9.65-4.6-1.25-8-4.75-8-9.65V6z"/>
                <path d="M8.6 11.9l2.5 2.5 4.4-4.9"/>
            </svg>
            Your Health. Our Priority.
        </div>
    </section>

    <!-- ── RIGHT PANEL: login card ── -->
    <section class="card">

        <!-- Small logo inside card -->
        <div class="card-logo">
            <svg class="card-v" viewBox="0 0 46 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="lg2" x1="4" y1="2" x2="42" y2="38" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#1a66f0"/><stop offset="1" stop-color="#4cc0f5"/>
                    </linearGradient>
                </defs>
                <path d="M5 6L18.5 33L41 5" stroke="url(#lg2)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <svg class="card-bike" viewBox="0 0 26 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="4.5" cy="15.5" r="3.5"/><circle cx="21.5" cy="15.5" r="3.5"/>
                <path d="M4.5 15.5 8.5 7h7l4 8.5"/><path d="M8 7h6"/>
            </svg>
        </div>

        <h2>Welcome to Velocity Rides</h2>
        <p class="card-sub">Login to continue your journey</p>

        <?php echo alert_box($error); ?>

        <?php if ($lockLeft > 0): ?>
            <?php
            /* §8.3 — name the whole tier, not just what is left. Without this
               the banner said "Try again in 5 second(s)" whenever the user
               re-submitted near the end of the lock, and it looked as if the
               tier-1 lock were five seconds long instead of fifteen. */
            $lockTier  = max(1, (int) ($lastAccount['lock_tier'] ?? 1));
            $lockTotal = max((int) $lockLeft, (int) lockout_seconds($lockTier, $SEED));
            ?>
            <div class="alert alert-error" id="lockBanner" data-seconds="<?php echo (int) $lockLeft; ?>">
                Too many wrong passwords &mdash; your account is locked for
                <strong><?php echo (int) $lockTotal; ?> seconds</strong>.
                Try again in <strong id="lockCountdown"><?php echo (int) $lockLeft; ?></strong> second(s).
            </div>
        <?php endif; ?>

        <?php if ($ipLeft > 0): ?>
            <div class="alert alert-error">
                This network is blocked. Try again in <?php echo max(1, (int) ceil($ipLeft / 60)); ?> minute(s).
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-info">You were logged out after a period of inactivity.</div>
        <?php endif; ?>

        <?php if (isset($_GET['loggedout'])): ?>
            <div class="alert alert-ok">You have been logged out.</div>
        <?php endif; ?>

        <?php
        /* §8.2 — a VISIBLE attempt counter (display only; the lockout itself is
           still the database rule in php/lockout.php). After the first wrong
           password it says "2 attempts left", after the second "1 attempt
           left", and the third one locks the account and replaces this meter
           with the countdown banner above. */
        $dotsOn = 3 - $leftTries;

        /* The meter belongs to a REAL account: the number is read from that
           account row, so it survives a reload, a new tab or a cleared cookie
           — a plain GET shows it too. It is hidden while the account is
           already locked (the banner takes over), when nothing has been typed
           yet, and when the typed name has no account row at all: there is
           nothing to lock, so there is nothing to count. */
        if ($lockLeft === 0 && $lastAccount !== null && $leftTries < 3):
        ?>
        <div class="try-meter" role="status">
            <span class="try-meter-label">Wrong password</span>
            <span class="try-dots" aria-hidden="true">
                <?php for ($dot = 1; $dot <= 3; $dot++): ?><i class="<?php echo $dot <= $dotsOn ? 'is-on' : ''; ?>"></i><?php endfor; ?>
            </span>
            <span class="try-meter-text">
                <?php if ($leftTries === 1): ?>
                    <strong>1</strong> attempt left &middot; the next wrong password locks the account
                <?php else: ?>
                    <strong><?php echo (int) $leftTries; ?></strong> attempts left before the account locks
                <?php endif; ?>
            </span>
        </div>
        <?php endif; ?>

        <form id="loginForm" method="post" action="login.php" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="password">

            <div class="form-grid is-one-column">

                <!-- Username field with icon -->
                <div class="field full">
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="username" name="username"
                               placeholder="Username or Email"
                               value="<?php echo e($typed); ?>"
                               required autocomplete="username"
                               class="<?php echo isset($errors['username']) ? 'is-bad' : ''; ?>">
                    </div>
                    <?php if (isset($errors['username'])): ?>
                        <div class="error"><?php echo e($errors['username']); ?></div>
                    <?php endif; ?>
                </div>

                <!-- Password field with icon + toggle -->
                <div class="field full">
                    <div class="input-wrap pass-row">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        <input type="password" id="password" name="password"
                               placeholder="Password"
                               required autocomplete="current-password"
                               class="<?php echo isset($errors['password']) ? 'is-bad' : ''; ?>">
                        <button type="button" class="pass-toggle" id="togglePassword" aria-label="Show password">
                            <!-- crossed-out eye = password is hidden (default) -->
                            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            <!-- open eye = password is visible -->
                            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="error"><?php echo e($errors['password']); ?></div>
                    <?php endif; ?>
                </div>

                <!-- Remember me + Forgot password row -->
                <div class="field full login-meta-row">
                    <label class="remember-label">
                        <input type="checkbox" name="remember" value="1"> Remember me
                    </label>
                    <?php if ($showForgot): ?>
                        <a href="forgot_password.php" class="forgot-link">Forgot Password?</a>
                    <?php endif; ?>
                </div>

                <!-- CAPTCHA -->
                <div class="field full">
                    <div class="captcha-row">
                        <?php echo captcha_img_tag(); ?>
                        <input type="text" id="captcha" name="captcha" required
                               autocomplete="off" maxlength="6"
                               placeholder="Type the characters"
                               class="<?php echo isset($errors['captcha']) ? 'is-bad' : ''; ?>">
                    </div>
                    <?php if (isset($errors['captcha'])): ?>
                        <div class="error"><?php echo e($errors['captcha']); ?></div>
                    <?php endif; ?>
                </div>

                <!-- Submit button -->
                <div class="field full">
                    <button type="submit" class="btn" id="loginBtn"
                            <?php echo ($lockLeft > 0 || $ipLeft > 0) ? 'disabled' : ''; ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        Log In
                    </button>
                </div>

            </div>
        </form>

        <!-- Footer links -->
        <div class="card-footer">
            <p>Don't have an account? <a href="register.php" id="registerLink"
               <?php echo ($lockLeft > 0 || $ipLeft > 0) ? 'class="is-disabled" aria-disabled="true"' : ''; ?>>Register here</a></p>
        </div>
    </section>
</main>
<?php endif; ?>

<?php page_end($step === 'otp' ? ['js/captcha.js', 'js/otp.js'] : ['js/captcha.js', 'js/login.js']); ?>
