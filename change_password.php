<?php
/**
 * change_password.php — handout section 10, step 4.
 *
 * This page only opens while the server remembers, for this session and for
 * ten minutes, that steps 1–3 of the reset were completed. Typing the URL
 * therefore changes nothing.
 *
 * The permission is consumed the moment the password is saved, the old
 * password is kept in password_history, and any lockout is cleared.
 *
 * Section 11 — a password that repeats one of the last three is refused.
 * Section 9.1 — the owner is emailed the moment the password changes.
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/mailer.php';
require_once __DIR__ . '/php/layout.php';

/** Section 11 — how many replaced passwords an account may never repeat. */
const PASSWORD_HISTORY_DEPTH = 3;

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$grant = $_SESSION['reset_verified'] ?? null;

if (!$grant || (int) ($grant['expires'] ?? 0) < time()) {
    // No verified OTP for this session: back to the start of the reset.
    unset($_SESSION['reset_verified']);
    header('Location: forgot_password.php');
    exit;
}

$errors   = [];
$done     = false;
$strength = 'Weak';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    $strength = password_strength($password, $SEED['password_min']);

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (mb_strlen($password) < $SEED['password_min']) {
        $errors['password'] = 'Password must be at least ' . (int) $SEED['password_min'] . ' characters.';
    } elseif (mb_strlen($password) > 64) {
        $errors['password'] = 'Password must be at most 64 characters.';
    } elseif ($strength === 'Weak') {
        $errors['password'] = 'Your password is too weak. Use at least three of: lowercase, uppercase, numbers, symbols.';
    }

    if ($confirm === '') {
        $errors['confirm_password'] = 'Please re-enter your password.';
    } elseif ($password !== '' && $password !== $confirm) {
        $errors['confirm_password'] = 'Mismatch Password.';
    }

    // Section 11 — compare against the current password and the short history.
    // A "new" password that is really an old one never reaches the UPDATE.
    if (!$errors) {
        $idForHistory = (string) $grant['id_number'];

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id_number = ?');
        $stmt->execute([$idForHistory]);
        $oldHashes = array_filter([(string) $stmt->fetchColumn()]);

        $stmt = $pdo->prepare(
            'SELECT password_hash FROM password_history
              WHERE user_ref = ? ORDER BY id DESC LIMIT ' . PASSWORD_HISTORY_DEPTH
        );
        $stmt->execute([$idForHistory]);
        $oldHashes = array_merge($oldHashes, $stmt->fetchAll(PDO::FETCH_COLUMN));

        foreach ($oldHashes as $oldHash) {
            if (password_verify($password, (string) $oldHash)) {
                $errors['password'] = 'You cannot reuse one of your last '
                    . PASSWORD_HISTORY_DEPTH . ' passwords. Choose a different one.';
                break;
            }
        }
    }

    if (!$errors) {
        $idNumber = (string) $grant['id_number'];
        $hash     = password_hash($password, PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        try {
            // Keep the replaced hash, so the history of this account is whole.
            $stmt = $pdo->prepare('SELECT password FROM users WHERE id_number = ?');
            $stmt->execute([$idNumber]);
            $old = $stmt->fetchColumn();

            if ($old) {
                $pdo->prepare(
                    'INSERT INTO password_history (user_ref, password_hash, created_at) VALUES (?, ?, NOW())'
                )->execute([$idNumber, $old]);
            }

            // A reset also lifts the lockout: the owner just proved the account.
            $pdo->prepare(
                'UPDATE users
                    SET password = ?, failed_attempts = 0, lock_tier = 0, locked_until = NULL
                  WHERE id_number = ?'
            )->execute([$hash, $idNumber]);

            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log('[CHANGE_PASSWORD] ' . $ex->getMessage());
            $errors['_form'] = 'We could not save your new password. Please try again.';
        }

        if (!$errors) {
            // Section 10: the permission is spent, once.
            unset($_SESSION['reset_verified'], $_SESSION['reset'], $_SESSION['login_pending']);

            log_event($pdo, 'PASSWORD_CHANGED', (string) $grant['username'], $idNumber, 'Password changed after OTP');

            // Section 9.1 — tell the owner. Sent after the row is committed,
            // so the email can never describe a change that was rolled back.
            $stmt = $pdo->prepare('SELECT email FROM users WHERE id_number = ?');
            $stmt->execute([$idNumber]);
            $email = (string) $stmt->fetchColumn();

            if ($email !== '') {
                $app  = $CONFIG['app'];
                $body = '<h2>' . e($app['name']) . '</h2>'
                      . '<p><strong>Your password was changed</strong></p>'
                      . '<p>Time: ' . e(date('F j, Y g:i A')) . ' (Philippine time)<br>'
                      . 'IP address: ' . e(client_ip()) . '<br>'
                      . 'Browser: ' . e(client_user_agent()) . '</p>'
                      . '<p>If this was not you, reset your password again now: '
                      . '<a href="' . e(rtrim($app['base_url'] ?? '', '/') . '/forgot_password.php') . '">Forgot Password</a></p>'
                      . '<p>This message never contains the new password.</p>';

                $sent = send_mail($email, 'Your password was changed — ' . $app['name'], $body);

                log_event(
                    $pdo,
                    'ALERT_EMAIL_SENT',
                    (string) $grant['username'],
                    $idNumber,
                    'Password-changed notice to the account owner' . ($sent ? '' : ' (delivery not confirmed)')
                );
            }

            $done = true;
        }
    }
}
?>
<?php page_start('Set a new password — ' . $CONFIG['app']['name']); ?>
<?php site_header('login'); ?>

<main class="auth-main is-single">
    <section class="card narrow">
        <h2>Set a new password</h2>

        <?php if ($done): ?>
            <p class="card-sub">
                The password for <strong><?php echo e((string) $grant['username']); ?></strong> has been changed.
                You can log in with it now.
            </p>

            <?php echo alert_box('Successfully Change Password.', 'ok'); ?>

            <a class="btn" href="login.php">Go to Log-in</a>
        <?php else: ?>
            <p class="card-sub">
                Step 4 of 4. Choose a new password for <strong><?php echo e((string) $grant['username']); ?></strong>.
                Fields marked <span class="text-danger">*</span> are required.
            </p>

            <?php echo alert_box($errors['_form'] ?? null); ?>

            <form method="post" action="change_password.php" novalidate>
                <?php echo csrf_field(); ?>

                <div class="form-grid is-one-column">
                    <?php
                    echo form_field('password', 'Enter Password', [
                        'type'     => 'password',
                        'required' => true,
                        'toggle'   => true,
                        'error'    => $errors['password'] ?? null,
                        'full'     => true,
                        'attrs'    => 'minlength="' . (int) $SEED['password_min'] . '" maxlength="64"'
                                      . ' autocomplete="new-password" data-strength-meter="strengthMeter"',
                        'hint'     => 'At least ' . (int) $SEED['password_min'] . ' characters, up to 64. Mixed case, numbers and symbols make it Strong.',
                    ]);
                    ?>

                    <!-- §11 — the Weak / Medium / Strong meter. Weak is refused. -->
                    <div class="field full strength-field">
                        <div class="strength" id="strengthMeter" data-level="<?php echo e($strength); ?>">
                            <span class="bar"><span></span></span>
                            <span class="label"><?php echo e($strength); ?></span>
                        </div>
                    </div>

                    <?php
                    echo form_field('confirm_password', 'Re-enter Password', [
                        'type'     => 'password',
                        'required' => true,
                        'toggle'   => true,
                        'error'    => $errors['confirm_password'] ?? null,
                        'full'     => true,
                        'attrs'    => 'maxlength="64" autocomplete="new-password"',
                    ]);
                    ?>

                    <div class="field full">
                        <button type="submit" class="btn">Save new password</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>

        <div class="card-footer">
            <p>Remembered it? <a href="login.php">Back to Log-in</a></p>
        </div>
    </section>
</main>

<?php page_end(['js/password_meter.js']); ?>
