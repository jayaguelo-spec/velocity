<?php
/**
 * register.php — section 4 of the handout.
 *
 * Everything is checked twice:
 *   - js/register.js  for a friendly instant message
 *   - php/validate.php on the server, which is the only check that counts
 *
 * On success: the account is saved with is_verified = 0, a six-digit code is
 * emailed, and the visitor is sent to verify.php. Nothing can log in before
 * that code is accepted (section 6.1).
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/captcha.php';
require_once __DIR__ . '/php/otp.php';
require_once __DIR__ . '/php/mailer.php';
require_once __DIR__ . '/php/layout.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$errors   = [];
$old      = $_POST;
$strength = 'Weak';
$silent   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    // Section 7 — the captcha is checked on the server, before anything else.
    if (!captcha_check($_POST['captcha'] ?? '')) {
        $errors['captcha'] = 'The characters you typed do not match the image.';
        log_event($pdo, 'CAPTCHA_FAILED', $_POST['username'] ?? null, null, 'Registration captcha');
    }

    $result   = validate_registration($_POST, $SEED, $pdo);
    $errors   = array_merge($result['errors'], $errors);
    $data     = $result['data'];
    $strength = $result['strength'];

    // Protection 8 — the honeypot. A bot is refused without being told why.
    if (isset($errors['_honeypot'])) {
        log_event($pdo, 'CSRF_REJECTED', $_POST['username'] ?? null, null, 'Honeypot field was filled');
        unset($errors['_honeypot']);
        $silent = true;
    }

    if (!$errors && !$silent) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users
                    (id_number, first_name, middle_name, last_name, name_ext, gender,
                     email, phone, password, birthdate, age, height_cm,
                     purok, barangay, municipality, province, country, zip_code,
                     username, role, is_verified, consent_at,
                     license_no_enc, emergency_contact, skill_level, preferred_bike, medical_notes,
                     created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NULL,
                         ?, ?, ?, ?, ?, ?,
                         ?, ?, ?, ?, ?, ?,
                         ?, "user", 0, NOW(),
                         ?, ?, ?, ?, ?,
                         NOW(), NOW())'
            );

            $stmt->execute([
                $data['id_number'],
                $data['first_name'],
                $data['middle_name'] !== '' ? $data['middle_name'] : null,
                $data['last_name'],
                $data['name_ext'] !== '' ? $data['name_ext'] : null,
                $data['email'],
                $data['emergency_contact'],       // the old phone column stays NOT NULL
                password_hash($_POST['password'], PASSWORD_BCRYPT),
                $data['birthdate'],
                $data['age'],
                (int) $data['height_cm'],
                $data['purok'],
                $data['barangay'],
                $data['municipality'],
                $data['province'],
                $data['country'],
                $data['zip_code'],
                $data['username'],
                aes_encrypt($data['license_no']), // protection 13
                $data['emergency_contact'],
                $data['skill_level'],
                $data['preferred_bike'],
                $data['medical_notes'] !== '' ? $data['medical_notes'] : null,
            ]);

            // Section 5 — answers are hashed after lowercasing, so
            // "Bantay" and "bantay" both match.
            $answerStmt = $pdo->prepare(
                'INSERT INTO security_answers (user_ref, question_no, answer_hash, created_at)
                 VALUES (?, ?, ?, NOW())'
            );

            foreach ($data['answers'] as $slot => $answer) {
                $answerStmt->execute([
                    $data['id_number'],
                    $slot,
                    password_hash(mb_strtolower(trim($answer)), PASSWORD_BCRYPT),
                ]);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log('[REGISTER] ' . $ex->getMessage());
            $errors['_form'] = 'We could not save your registration. Please try again.';
        }

        if (!$errors) {
            log_event($pdo, 'REGISTERED', $data['username'], $data['id_number'], 'Account saved, awaiting email verification');

            $otp = otp_issue($pdo, $data['id_number'], 'register', $SEED);

            if ($otp['code'] !== null) {
                $expiresAt = date('g:i A', time() + ($SEED['otp_expiry_minutes'] * 60));

                send_mail(
                    $data['email'],
                    'Verify your account — ' . $CONFIG['app']['name'],
                    otp_mail_body('Verify your account', $otp['code'], $expiresAt, $CONFIG['app']['name'])
                );

                log_event($pdo, 'OTP_SENT', $data['username'], $data['id_number'], 'Registration code emailed');
            } else {
                $errors['_form'] = $otp['error'];
            }

            $_SESSION['pending_verify'] = [
                'id_number' => $data['id_number'],
                'username'  => $data['username'],
                'email'     => $data['email'],
                'issued_at' => time(),
            ];

            if (!$errors) {
                header('Location: verify.php');
                exit;
            }
        }
    }
}

$v = function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

// A server-side error decides which tab opens first, so the message is never hidden.
// Every field that lives in the Account & Security tab belongs in this list.
$accountErrorKeys = [
    'email', 'username', 'password', 'confirm_password',
    'license_no', 'emergency_contact', 'skill_level', 'preferred_bike',
    'height_cm', 'medical_notes', 'captcha', 'consent', '_form',
];
$openAccount = false;
foreach (array_keys($errors) as $key) {
    if (in_array($key, $accountErrorKeys, true)
        || strpos($key, 'answer_') === 0
        || strpos($key, 'question_') === 0) {
        $openAccount = true;
        break;
    }
}

// How many fields failed — decides whether the summary box shows at all.
$errorCount = count($errors) - (isset($errors['_form']) ? 1 : 0);

// Per-tab counts, so the user can see which tab still needs attention.
$personalErrorKeys  = [
    'id_number', 'first_name', 'middle_name', 'last_name', 'name_ext', 'name_ext_other',
    'birthdate', 'gender', 'purok', 'barangay', 'municipality',
    'province', 'country', 'zip_code',
];
$personalErrorCount = 0;
$accountErrorCount  = 0;

foreach (array_keys($errors) as $key) {
    if ($key === '_form' || $key === '_honeypot') {
        continue;
    }

    if (in_array($key, $personalErrorKeys, true)) {
        $personalErrorCount++;
    } else {
        $accountErrorCount++;
    }
}
?>
<?php page_start('Register — ' . $CONFIG['app']['name'], 'auth-page register-page'); ?>
<?php site_header('register'); ?>

<main class="auth-main">
    <!-- Landscape intro band (this page shows the site header and footer) -->
    <section class="auth-hero reg-intro">
        <div class="reg-intro-copy">
            <h1>Join the ride. <span>Ride protected.</span></h1>
            <p>Create your Velocity Rides account to reserve bikes, track your trips and keep your rental records in one place.</p>
        </div>
        <ul class="reg-intro-points">
            <li><i class="fa-solid fa-shield-halved"></i><span>One-time code sent to your email</span></li>
            <li><i class="fa-solid fa-lock"></i><span>Sensitive details encrypted</span></li>
            <li><i class="fa-solid fa-bicycle"></i><span>Book any bike in minutes</span></li>
        </ul>
    </section>

    <section class="card">
        <div class="reg-badge" aria-hidden="true"><i class="fa-solid fa-user-plus"></i></div>
        <h2>Create Your <span class="reg-hl">Account</span></h2>
        <p class="card-sub">Fill in the details below to register and get started.
            Fields marked <span class="text-danger">*</span> are required.</p>

        <?php echo alert_box($errors['_form'] ?? null); ?>
        <?php if ($silent): ?>
            <div class="alert alert-info">Thank you. If the details are valid, a verification code will arrive shortly.</div>
        <?php else: ?>

        <form id="registerForm" method="post" action="register.php" novalidate>
            <?php echo csrf_field(); ?>

            <!-- protection 8: a person never sees this field -->
            <div class="hp-field" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <!-- Validation summary — the server fills it in and js/register.js keeps it up to date -->
            <div class="alert alert-error register-summary" id="register-summary" role="alert"<?php echo $errorCount > 0 ? '' : ' hidden'; ?>>
                <span id="register-summary-text"><?php
                    if ($errorCount > 0) {
                        echo $errorCount === 1
                            ? 'Please correct the highlighted field below.'
                            : 'Please correct the highlighted fields below.';
                    }
                ?></span>
            </div>

            <!-- Two tabs — still ONE form and ONE submit -->
            <div class="reg-tabs" role="tablist" aria-label="Registration sections">
                <button type="button" role="tab" id="tab-personal"
                        class="reg-tab <?php echo $openAccount ? '' : 'is-active'; ?>"
                        aria-controls="panel-personal" aria-selected="<?php echo $openAccount ? 'false' : 'true'; ?>"
                        data-panel="panel-personal">
                    <i class="fa-solid fa-id-card" aria-hidden="true"></i> Personal Information
                    <span class="reg-tab-count" data-tab-count="panel-personal"
                          aria-hidden="true"<?php echo $personalErrorCount > 0 ? '' : ' hidden'; ?>><?php echo (int) $personalErrorCount; ?></span>
                </button>
                <button type="button" role="tab" id="tab-account"
                        class="reg-tab <?php echo $openAccount ? 'is-active' : ''; ?>"
                        aria-controls="panel-account" aria-selected="<?php echo $openAccount ? 'true' : 'false'; ?>"
                        data-panel="panel-account">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Account &amp; Security
                    <span class="reg-tab-count" data-tab-count="panel-account"
                          aria-hidden="true"<?php echo $accountErrorCount > 0 ? '' : ' hidden'; ?>><?php echo (int) $accountErrorCount; ?></span>
                </button>
            </div>

            <div class="reg-panel form-grid <?php echo $openAccount ? '' : 'is-active'; ?>"
                 id="panel-personal" role="tabpanel" aria-labelledby="tab-personal"
                 <?php echo $openAccount ? 'hidden' : ''; ?>>
                <div class="section-title">Identity</div>

                <?php
                echo form_field('id_number', 'ID Number', [
                    'required'    => true,
                    'value'       => $v('id_number'),
                    'placeholder' => 'xxxx-xxxx',
                    'error'       => $errors['id_number'] ?? null,
                    'attrs'       => 'inputmode="numeric" maxlength="9"',
                    'hint'        => 'Format xxxx-xxxx. This is your primary key and cannot be changed.',
                ]);

                echo form_field('first_name', 'First Name', [
                    'required'    => true,
                    'value'       => $v('first_name'),
                    'error'       => $errors['first_name'] ?? null,
                    'attrs'       => 'autocomplete="given-name" maxlength="' . (int) $SEED['name_max'] . '" data-counter="1"',
                    'extra_class' => 'name-field',
                    'data_label'  => 'First Name',
                ]);

                echo form_field('middle_name', 'Middle Name', [
                    'optional'    => true,
                    'value'       => $v('middle_name'),
                    'error'       => $errors['middle_name'] ?? null,
                    'attrs'       => 'maxlength="' . (int) $SEED['name_max'] . '" data-counter="1"',
                    'extra_class' => 'name-field',
                    'data_label'  => 'Middle Name',
                    'hint'        => 'Optional. If you have a middle initial instead of a middle name, type it as a name '
                                     . '(for example <strong>D.</strong> or <strong>Dela Cruz</strong>). '
                                     . '2 to ' . (int) $SEED['name_max'] . ' characters — letters only.',
                ]);

                echo form_field('last_name', 'Family Name', [
                    'required'    => true,
                    'value'       => $v('last_name'),
                    'error'       => $errors['last_name'] ?? null,
                    'attrs'       => 'autocomplete="family-name" maxlength="' . (int) $SEED['name_max'] . '" data-counter="1"',
                    'extra_class' => 'name-field',
                    'data_label'  => 'Family Name',
                ]);

                echo form_field('name_ext', 'Name Extension', [
                    'optional'    => true,
                    'type'        => 'select',
                    'value'       => $v('name_ext'),
                    'error'       => $errors['name_ext'] ?? null,
                    'options'     => ['Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'Other' => 'Other'],
                ]);

                // section 4.5 — "Other" opens this box. The Roman numerals are
                // never added to the dropdown above; whatever is typed here is
                // saved exactly as typed.
                $extOtherHidden = $v('name_ext') !== 'Other';
                echo '<div class="field" id="nameExtOtherField"' . ($extOtherHidden ? ' hidden' : '') . '>'
                   . '<label for="name_ext_other">Specify Extension<span class="opt">optional</span></label>'
                   . '<input type="text" id="name_ext_other" name="name_ext_other" maxlength="4"'
                   . ' value="' . e(strtoupper($v('name_ext_other'))) . '"'
                   . ' placeholder="I, II, III, IV, IX, X" autocomplete="off">'
                   . '<div class="hint">Choose <strong>Other</strong> above and type one of: I, II, III, IV, IX, X.</div>'
                   . '</div>';

                echo form_field('birthdate', 'Birthdate', [
                    'required' => true,
                    'type'     => 'date',
                    'value'    => $v('birthdate'),
                    'error'    => $errors['birthdate'] ?? null,
                    'attrs'    => 'max="' . date('Y-m-d') . '"',
                ]);

                echo form_field('age', 'Age', [
                    'value'  => '',
                    'attrs'  => 'readonly disabled',
                    'hint'   => 'Calculated from your birthdate. The server recalculates it.',
                    'id'     => 'age',
                ]);
                ?>

                <div class="section-title">Address</div>
                <?php
                echo form_field('purok', 'Purok / Street', [
                    'required'    => true,
                    'value'       => $v('purok'),
                    'error'       => $errors['purok'] ?? null,
                    'placeholder' => 'Purok 3, Mabini Street',
                ]);

                echo form_field('barangay', 'Barangay', [
                    'required' => true,
                    'value'    => $v('barangay'),
                    'error'    => $errors['barangay'] ?? null,
                ]);

                echo form_field('municipality', 'Municipality / City', [
                    'required' => true,
                    'value'    => $v('municipality'),
                    'error'    => $errors['municipality'] ?? null,
                ]);

                echo form_field('province', 'Province', [
                    'required' => true,
                    'value'    => $v('province'),
                    'error'    => $errors['province'] ?? null,
                ]);

                echo form_field('country', 'Country', [
                    'required' => true,
                    'value'    => $v('country') !== '' ? $v('country') : 'Philippines',
                    'error'    => $errors['country'] ?? null,
                ]);

                echo form_field('zip_code', 'ZIP Code', [
                    'required'    => true,
                    'value'       => $v('zip_code'),
                    'error'       => $errors['zip_code'] ?? null,
                    'placeholder' => '8600',
                    'attrs'       => 'inputmode="numeric" maxlength="4"',
                ]);
                ?>

            </div><!-- /panel-personal -->

            <div class="reg-panel form-grid <?php echo $openAccount ? 'is-active' : ''; ?>"
                 id="panel-account" role="tabpanel" aria-labelledby="tab-account"
                 <?php echo $openAccount ? '' : 'hidden'; ?>>
                <div class="section-title">Account</div>
                <?php
                echo form_field('email', 'Email Address', [
                    'required'    => true,
                    'type'        => 'email',
                    'value'       => $v('email'),
                    'error'       => $errors['email'] ?? null,
                    'placeholder' => 'you@example.com',
                    'hint'        => 'Your codes and security alerts are sent here. Use an inbox you can open on demo day.',
                ]);

                echo form_field('username', 'Username', [
                    'required' => true,
                    'value'    => $v('username'),
                    'error'    => $errors['username'] ?? null,
                    'hint'     => $SEED['username_min'] . ' to ' . $SEED['username_max'] . ' characters, letters and numbers only, starting with a letter.',
                    'attrs'    => 'autocomplete="username" data-check="1" minlength="' . (int) $SEED['username_min'] . '" maxlength="' . (int) $SEED['username_max'] . '"',
                ]);
                ?>

                <div class="field">
                    <label for="password">Password<span class="req" aria-hidden="true">*</span></label>
                    <div class="pass-row">
                        <input type="password" id="password" name="password"
                               class="<?php echo isset($errors['password']) ? 'is-bad' : ''; ?>"
                               required autocomplete="new-password"
                               minlength="<?php echo (int) $SEED['password_min']; ?>" maxlength="64">
                        <?php echo password_toggle('password'); ?>
                    </div>
                    <div class="strength" id="strengthMeter" data-level="<?php echo e($strength); ?>">
                        <span class="bar"><span></span></span>
                        <span class="label"><?php echo e($strength); ?></span>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="error"><?php echo e($errors['password']); ?></div>
                    <?php endif; ?>
                    <div class="hint">At least <?php echo (int) $SEED['password_min']; ?> characters, up to 64. Mixed case, numbers and symbols make it Strong.</div>
                </div>

                <?php
                echo form_field('confirm_password', 'Re-enter Password', [
                    'required' => true,
                    'type'     => 'password',
                    'toggle'   => true,
                    'error'    => $errors['confirm_password'] ?? null,
                    'attrs'    => 'autocomplete="new-password"',
                ]);
                ?>

                <div class="section-title">Security questions</div>
                <?php
                // Section 5 — the user picks three DIFFERENT questions from the bank.
                // js/register.js hides a question from the other two dropdowns
                // once it is chosen; php/validate.php refuses duplicates anyway.
                for ($slot = 1; $slot <= 3; $slot++) {
                    echo form_field('question_' . $slot, 'Question ' . $slot, [
                        'required' => true,
                        'type'     => 'select',
                        'value'    => (string) ($old['question_' . $slot] ?? ''),
                        'error'    => $errors['question_' . $slot] ?? null,
                        'options'  => QUESTION_BANK,
                        'hint'     => $slot === 1
                            ? 'Each question can be used only once — a question you have already chosen disappears from the other two lists.'
                            : '',
                    ]);

                    echo form_field('answer_' . $slot, 'Answer ' . $slot, [
                        'required' => true,
                        'value'    => (string) ($old['answer_' . $slot] ?? ''),
                        'error'    => $errors['answer_' . $slot] ?? null,
                        'hint'     => 'Letters and spaces only, 2 to 50 characters. Not case sensitive.',
                    ]);
                }
                ?>

                <div class="section-title">Rider details</div>
                <?php
                echo form_field('license_no', 'Driver\'s License Number', [
                    'required'    => true,
                    'value'       => $v('license_no'),
                    'error'       => $errors['license_no'] ?? null,
                    'placeholder' => 'N01-23-456789',
                    'hint'        => 'Encrypted in the database. Only you can read it back.',
                ]);

                echo form_field('emergency_contact', 'Emergency Contact Number', [
                    'required'    => true,
                    'value'       => $v('emergency_contact'),
                    'error'       => $errors['emergency_contact'] ?? null,
                    'placeholder' => '09171234567',
                    'attrs'       => 'inputmode="numeric" maxlength="11"',
                ]);

                echo form_field('skill_level', 'Riding Skill Level', [
                    'required' => true,
                    'type'     => 'select',
                    'value'    => $v('skill_level'),
                    'error'    => $errors['skill_level'] ?? null,
                    'options'  => array_combine(SKILL_LEVELS, SKILL_LEVELS),
                ]);

                echo form_field('preferred_bike', 'Preferred Bike Type', [
                    'required' => true,
                    'type'     => 'select',
                    'value'    => $v('preferred_bike'),
                    'error'    => $errors['preferred_bike'] ?? null,
                    'options'  => array_combine(PREFERRED_BIKES, PREFERRED_BIKES),
                ]);

                echo form_field('height_cm', 'Height (cm)', [
                    'required'    => true,
                    'value'       => $v('height_cm'),
                    'error'       => $errors['height_cm'] ?? null,
                    'placeholder' => '170',
                    'attrs'       => 'inputmode="numeric" maxlength="3"',
                ]);

                echo form_field('medical_notes', 'Medical Notes', [
                    'optional'    => true,
                    'type'        => 'textarea',
                    'value'       => $v('medical_notes'),
                    'error'       => $errors['medical_notes'] ?? null,
                    'placeholder' => 'Any condition we should know about',
                    'full'        => true,
                ]);
                ?>

                <div class="section-title">Verification</div>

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
                    <label class="consent" for="consent">
                        <input type="checkbox" id="consent" name="consent" value="1"
                               <?php echo !empty($old['consent']) ? 'checked' : ''; ?> required>
                        <span>
                            I have read the <a href="privacy.php" target="_blank" rel="noopener">Privacy Notice</a>
                            and agree to the collection and processing of my personal data in accordance with the
                            Data Privacy Act of 2012 (RA 10173).<span class="req" aria-hidden="true">*</span>
                        </span>
                    </label>
                    <?php if (isset($errors['consent'])): ?>
                        <div class="error"><?php echo e($errors['consent']); ?></div>
                    <?php endif; ?>
                </div>

            </div><!-- /panel-account -->

            <!-- one submit for both tabs, always visible -->
            <div class="reg-actions">
                <p class="reg-note">Both tabs are saved together &mdash; you can submit from either one.</p>
                <button type="submit" class="btn" id="submitBtn">Create account</button>
            </div>
        </form>

        <div class="card-footer">
            Already registered? <a href="login.php">Log-in here</a>
        </div>
        <?php endif; ?>
    </section>
</main>

<?php page_end(['js/captcha.js', 'js/register.js']); ?>
