<?php
/**
 * forgot_password.php — handout section 10.
 *
 * Four steps, and the visitor cannot jump ahead by typing a URL:
 *   1. username + CAPTCHA
 *   2. "Choose the following question" — the account's three questions only
 *      (a username that does not exist sees the same three questions, so the
 *      page never says "no such user" — protection 4)
 *   3. the reset OTP by email
 *   4. change_password.php, which only opens while the server remembers that
 *      steps 1–3 were completed for this session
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

$reset    = $_SESSION['reset'] ?? null;
$step     = $reset['step'] ?? 'identify';
$error    = null;
$errors   = [];
$notice   = null;
$typed    = '';
$lockLeft = 0;
$cooldown = ($reset && $step === 'otp') ? otp_cooldown_left($pdo, (string) $reset['id_number'], 'reset') : 0;

/** The three questions this account chose at registration. */
function reset_questions(PDO $pdo, ?string $idNumber): array
{
    if ($idNumber !== null) {
        $stmt = $pdo->prepare('SELECT question_no FROM security_answers WHERE user_ref = ? ORDER BY question_no');
        $stmt->execute([$idNumber]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if ($rows) {
            $questions = [];
            foreach ($rows as $number) {
                $questions[(int) $number] = QUESTION_BANK[(int) $number] ?? 'Security question';
            }
            return $questions;
        }
    }

    // A decoy set, so an unknown username reaches the same step as a real one.
    return fallback_questions();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    $action = (string) ($_POST['action'] ?? 'identify');

    /* ---------- step 1: who are you ---------- */
    if ($action === 'identify') {
        $typed = trim((string) ($_POST['username'] ?? ''));

        if (!captcha_check((string) ($_POST['captcha'] ?? ''))) {
            $errors['captcha'] = 'The characters you typed do not match the image.';
            log_event($pdo, 'CAPTCHA_FAILED', $typed, null, 'Forgot-password captcha');
            ip_register_failure($pdo, client_ip(), $SEED);
        } elseif ($typed === '') {
            $errors['username'] = 'Username is required.';
        } else {
            $user = find_account($pdo, $typed);

            if ($user !== null && (int) $user['lock_left'] > 0) {
                $lockLeft = (int) $user['lock_left'];
                $error = 'This account is locked. Try again in '
                       . max(1, (int) ceil($lockLeft / 60)) . ' minute(s).';
                http_response_code(429);
            } else {
                // Unknown usernames walk the same road, they simply cannot
                // pass the answer check later.
                $_SESSION['reset'] = [
                    'id_number' => $user['id_number'] ?? null,
                    'username'  => $typed,
                    'step'      => 'question',
                    'started'   => time(),
                ];
                $reset = $_SESSION['reset'];
                $step  = 'question';

                log_event($pdo, 'RESET_REQUESTED', $typed, $user['id_number'] ?? null, 'Forgot Password started');
            }
        }
    }

    /* ---------- step 2: the security question ---------- */
    if ($action === 'question') {
        if (!$reset || $step !== 'question') {
            header('Location: forgot_password.php');
            exit;
        }

        $questionNo = (int) ($_POST['question_no'] ?? 0);
        $answer     = trim((string) ($_POST['answer'] ?? ''));
        $again      = trim((string) ($_POST['answer_confirm'] ?? ''));

        $allowed = reset_questions($pdo, $reset['id_number']);

        if (!array_key_exists($questionNo, $allowed)) {
            $errors['question_no'] = 'Please choose one of your questions.';
        } elseif ($answer === '') {
            $errors['answer'] = 'Your Answer is required.';
        } elseif ($again === '') {
            $errors['answer_confirm'] = 'Re-enter Answer is required.';
        } elseif ($answer !== $again) {
            $errors['answer_confirm'] = 'Your Answer and Re-enter Answer do not match.';
        } elseif (!preg_match('/^[A-Za-z ]{2,50}$/', $answer) || str_contains($answer, '  ')) {
            $errors['answer'] = 'Answers are 2 to 50 letters and spaces, with no double spaces.';
        } else {
            $ok = false;

            if ($reset['id_number'] !== null) {
                $stmt = $pdo->prepare('SELECT answer_hash FROM security_answers WHERE user_ref = ? AND question_no = ?');
                $stmt->execute([$reset['id_number'], $questionNo]);
                $hash = $stmt->fetchColumn();

                if ($hash) {
                    $ok = password_verify(mb_strtolower($answer), $hash);
                }
            }

            if (!$ok) {
                // A wrong answer counts toward the same lockout as log-in.
                $user = $reset['id_number'] !== null ? find_account($pdo, $reset['username']) : null;

                if ($user !== null) {
                    [, $seconds] = record_account_failure($pdo, $user, $SEED, $reset['username']);
                    if ($seconds > 0) {
                        $lockLeft = $seconds;
                        $error = 'Too many wrong answers. This account is locked for '
                               . $seconds . ' second(s).';
                        http_response_code(429);
                    }
                }

                log_event($pdo, 'LOGIN_FAILED', $reset['username'], $reset['id_number'], 'Wrong security answer');
                ip_register_failure($pdo, client_ip(), $SEED);

                if ($error === null) {
                    $error = 'That answer is not correct.';
                }
            } else {
                $otp = otp_issue($pdo, (string) $reset['id_number'], 'reset', $SEED);

                if ($otp['code'] === null) {
                    $error = $otp['error'];
                } else {
                    $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));

                    $stmt = $pdo->prepare('SELECT email FROM users WHERE id_number = ?');
                    $stmt->execute([$reset['id_number']]);
                    $email = (string) $stmt->fetchColumn();

                    send_mail(
                        $email,
                        'Password reset code — ' . $CONFIG['app']['name'],
                        otp_mail_body('Password reset code', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                    );

                    log_event($pdo, 'OTP_SENT', $reset['username'], $reset['id_number'], 'Password reset code emailed');

                    $_SESSION['reset']['step']  = 'otp';
                    $_SESSION['reset']['email'] = $email;

                    header('Location: forgot_password.php');
                    exit;
                }
            }
        }
    }

    /* ---------- step 3: the reset OTP ---------- */
    if ($action === 'otp') {
        if (!$reset || $step !== 'otp') {
            header('Location: forgot_password.php');
            exit;
        }

        if (isset($_POST['resend'])) {
            $otp = otp_issue($pdo, (string) $reset['id_number'], 'reset', $SEED);

            if ($otp['code'] === null) {
                $error = $otp['error'];
            } else {
                $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));
                send_mail(
                    (string) $reset['email'],
                    'Password reset code — ' . $CONFIG['app']['name'],
                    otp_mail_body('Password reset code', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                );
                log_event($pdo, 'OTP_SENT', $reset['username'], $reset['id_number'], 'Password reset code re-sent');
                $notice = 'A new code has been sent.';
            }

            $cooldown = otp_cooldown_left($pdo, (string) $reset['id_number'], 'reset');
        } elseif (isset($_POST['cancel'])) {
            unset($_SESSION['reset']);
            header('Location: forgot_password.php');
            exit;
        } else {
            $code = trim((string) ($_POST['code'] ?? ''));

            if (!preg_match('/^\d{6}$/', $code)) {
                $errors['code'] = 'Enter the six-digit code from your email.';
            } else {
                $result = otp_verify($pdo, (string) $reset['id_number'], 'reset', $code);

                if ($result === 'ok') {
                    // Section 10 "your call": the server remembers the verified
                    // visitor in the session, for ten minutes only, and the
                    // permission is consumed the moment a password is saved.
                    $_SESSION['reset_verified'] = [
                        'id_number' => $reset['id_number'],
                        'username'  => $reset['username'],
                        'expires'   => time() + 600,
                    ];

                    unset($_SESSION['reset']);

                    header('Location: change_password.php');
                    exit;
                }

                log_event($pdo, 'OTP_FAILED', $reset['username'], $reset['id_number'], 'Reset code: ' . $result);
                ip_register_failure($pdo, client_ip(), $SEED);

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

$questions = reset_questions($pdo, $reset['id_number'] ?? null);
?>
<?php page_start('Forgot Password — ' . $CONFIG['app']['name']); ?>
<?php site_header('login'); ?>

<main class="auth-main is-single">
    <section class="card narrow">
        <h2>Forgot Password</h2>
        <p class="card-sub">
            Step <?php echo $step === 'identify' ? '1 of 3' : ($step === 'question' ? '2 of 3' : '3 of 3'); ?>.
            Fields marked <span class="text-danger">*</span> are required.
        </p>

        <?php echo alert_box($error); ?>
        <?php echo alert_box($notice, 'ok'); ?>

        <?php if ($lockLeft > 0): ?>
            <div class="alert alert-error" id="lockBanner" data-seconds="<?php echo (int) $lockLeft; ?>">
                Too many wrong answers. Try again in <strong id="lockCountdown"><?php echo (int) $lockLeft; ?></strong> second(s).
            </div>
        <?php endif; ?>

        <?php if ($step === 'identify'): ?>
            <form method="post" action="forgot_password.php" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="identify">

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
                        <button type="submit" class="btn" id="loginBtn">Continue</button>
                    </div>
                </div>
            </form>

        <?php elseif ($step === 'question'): ?>
            <p class="card-sub">
                Account: <strong><?php echo e($reset['username']); ?></strong>
            </p>

            <form method="post" action="forgot_password.php" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="question">

                <div class="form-grid is-one-column">
                    <?php
                    echo form_field('question_no', 'Choose the following question', [
                        'required' => true,
                        'type'     => 'select',
                        'value'    => (string) ($_POST['question_no'] ?? ''),
                        'error'    => $errors['question_no'] ?? null,
                        'options'  => $questions,
                        'full'     => true,
                    ]);

                    echo form_field('answer', 'Your Answer', [
                        'required' => true,
                        'error'    => $errors['answer'] ?? null,
                        'full'     => true,
                        'attrs'    => 'maxlength="50" autocomplete="off"',
                        'hint'     => 'Letters and spaces only, 2 to 50 characters. Not case sensitive.',
                    ]);

                    echo form_field('answer_confirm', 'Re-enter Answer', [
                        'required' => true,
                        'error'    => $errors['answer_confirm'] ?? null,
                        'full'     => true,
                        'attrs'    => 'maxlength="50" autocomplete="off"',
                    ]);
                    ?>

                    <div class="field full">
                        <button type="submit" class="btn" id="loginBtn">Check my answer</button>
                    </div>
                </div>
            </form>

        <?php else: ?>
            <p class="card-sub">
                A six-digit reset code was sent to <strong><?php echo e((string) ($reset['email'] ?? 'your email')); ?></strong>.
                It expires in <?php echo (int) $SEED['otp_expiry_minutes']; ?> minutes.
            </p>

            <form method="post" action="forgot_password.php">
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

                <button type="submit" class="btn" id="loginBtn">Verify code</button>
            </form>

            <form method="post" action="forgot_password.php" class="resend-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="otp">
                <button type="submit" name="resend" value="1" class="btn btn-ghost"
                        id="resendBtn" data-cooldown="<?php echo (int) $cooldown; ?>"
                        <?php echo $cooldown > 0 ? 'disabled' : ''; ?>>
                    <?php echo $cooldown > 0 ? 'Resend available in ' . (int) $cooldown . 's' : 'Resend code'; ?>
                </button>
            </form>

            <form method="post" action="forgot_password.php" class="resend-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="otp">
                <button type="submit" name="cancel" value="1" class="link-button">Start over</button>
            </form>
        <?php endif; ?>

        <div class="card-footer">
            <p>Remembered it? <a href="login.php">Back to Log-in</a></p>
        </div>
    </section>
</main>

<?php page_end($step === 'otp' ? ['js/otp.js'] : ($step === 'identify' ? ['js/captcha.js'] : [])); ?>
