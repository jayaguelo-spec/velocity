<?php
/**
 * verify.php — the registration OTP step (section 6.1).
 *
 * Section 6.2 / S5: this page cannot be reached by typing its URL.
 * It only opens when registration.php has put a pending account in the
 * session, and the session is cleared the moment the code is accepted.
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/otp.php';
require_once __DIR__ . '/php/mailer.php';
require_once __DIR__ . '/php/layout.php';

$pending = $_SESSION['pending_verify'] ?? null;

if (!$pending) {
    header('Location: register.php');
    exit;
}

$error    = null;
$notice   = null;
$cooldown = otp_cooldown_left($pdo, $pending['id_number'], 'register');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    if (isset($_POST['resend'])) {
        $otp = otp_issue($pdo, $pending['id_number'], 'register', $SEED);

        if ($otp['code'] === null) {
            $error = $otp['error'];
        } else {
            $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));

            send_mail(
                $pending['email'],
                'Verify your account — ' . $CONFIG['app']['name'],
                otp_mail_body('Verify your account', $otp['code'], $expiresAt, $CONFIG['app']['name'])
            );

            log_event($pdo, 'OTP_SENT', $pending['username'], $pending['id_number'], 'Registration code re-sent');
            $notice   = 'A new code has been sent to ' . $pending['email'] . '.';
            $cooldown = OTP_RESEND_COOLDOWN;
        }
    } else {
        $code   = trim($_POST['code'] ?? '');
        $result = otp_verify($pdo, $pending['id_number'], 'register', $code);

        if ($result === 'ok') {
            $pdo->prepare('UPDATE users SET is_verified = 1, updated_at = ? WHERE id_number = ?')
                ->execute([date('Y-m-d H:i:s'), $pending['id_number']]);

            log_event($pdo, 'ACCOUNT_VERIFIED', $pending['username'], $pending['id_number'], 'Registration code accepted');

            unset($_SESSION['pending_verify']);
            set_flash('login_notice', 'Your account is verified. You can log in now.');

            header('Location: login.php');
            exit;
        }

        log_event($pdo, 'OTP_FAILED', $pending['username'], $pending['id_number'], 'Registration code rejected: ' . $result);

        $error = match ($result) {
            'expired'   => 'That code has expired. Request a new one.',
            'cancelled' => 'Too many wrong codes. This code is cancelled — request a new one.',
            'wrong'     => 'That code is not correct.',
            default     => 'No active code found. Request a new one.',
        };
    }
}
?>
<?php page_start('Verify your account — ' . $CONFIG['app']['name']); ?>
<?php site_header('verify'); ?>

<main class="auth-main is-single">
    <section class="card narrow">
        <h2>Check your email</h2>
        <p class="card-sub">
            We sent a six-digit code to <strong><?php echo e($pending['email']); ?></strong>.
            It expires <?php echo (int) $SEED['otp_expiry_minutes']; ?> minutes after it was sent.
        </p>

        <?php echo alert_box($error); ?>
        <?php echo alert_box($notice, 'ok'); ?>

        <form method="post" action="verify.php" novalidate>
            <?php echo csrf_field(); ?>
            <div class="field code-field">
                <label for="code">Verification code<span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="code" name="code" required inputmode="numeric" maxlength="6"
                       autocomplete="one-time-code" placeholder="000000">
                <div class="hint">Three wrong entries cancel this code.</div>
            </div>
            <button type="submit" class="btn">Verify account</button>
        </form>

        <form method="post" action="verify.php" class="resend-form">
            <?php echo csrf_field(); ?>
            <button type="submit" name="resend" value="1" class="btn btn-ghost"
                    id="resendBtn" <?php echo $cooldown > 0 ? 'disabled' : ''; ?>
                    data-cooldown="<?php echo (int) $cooldown; ?>">
                <?php echo $cooldown > 0 ? 'Resend available in ' . (int) $cooldown . 's' : 'Resend code'; ?>
            </button>
        </form>

        <div class="card-footer">
            Wrong email? <a href="register.php">Start again</a>
        </div>
    </section>
</main>

<?php page_end(['js/otp.js']); ?>
