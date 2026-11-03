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
?>
<?php page_start('Register — ' . $CONFIG['app']['name']); ?>
<?php site_header('register'); ?>

<main class="auth-main">
    <section class="auth-hero">
        <h1>Join the ride.<br><span>Ride protected.</span></h1>
        <p>Create your Velocity Rides account to reserve bikes, track your trips and keep your rental records in one place.</p>
        <ul>
            <li><i class="fa-solid fa-shield-halved"></i><span>Your account is protected by a one-time code sent to your email.</span></li>
            <li><i class="fa-solid fa-lock"></i><span>Sensitive details are encrypted before they reach the database.</span></li>
            <li><i class="fa-solid fa-bicycle"></i><span>Book a mountain, road, electric or hybrid bike in minutes.</span></li>
        </ul>
    </section>

    <section class="card">
        <h2>Create your account</h2>
        <p class="card-sub">Fields marked <span class="text-danger">*</span> are required. Everything else is optional.</p>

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

            <div class="form-grid">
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
                    'attrs'       => 'autocomplete="given-name"',
                    'extra_class' => 'name-field',
                    'data_label'  => 'First Name',
                ]);

                echo form_field('middle_name', 'Middle Name', [
                    'optional'    => true,
                    'value'       => $v('middle_name'),
                    'error'       => $errors['middle_name'] ?? null,
                    'extra_class' => 'name-field',
                    'data_label'  => 'Middle Name',
                ]);

                echo form_field('last_name', 'Family Name', [
                    'required'    => true,
                    'value'       => $v('last_name'),
                    'error'       => $errors['last_name'] ?? null,
                    'attrs'       => 'autocomplete="family-name"',
                    'extra_class' => 'name-field',
                    'data_label'  => 'Family Name',
                ]);

                echo form_field('name_ext', 'Name Extension', [
                    'optional'    => true,
                    'type'        => 'select',
                    'value'       => $v('name_ext'),
                    'error'       => $errors['name_ext'] ?? null,
                    'extra_class' => 'name-field',
                    'data_label'  => 'Name Extension',
                    'options'     => ['Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'I' => 'I', 'II' => 'II', 'III' => 'III', 'IV' => 'IV', 'IX' => 'IX', 'X' => 'X'],
                ]);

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
                    'attrs'    => 'autocomplete="username" data-check="1"',
                ]);
                ?>

                <div class="field full">
                    <label for="password">Password<span class="req" aria-hidden="true">*</span></label>
                    <input type="password" id="password" name="password"
                           class="<?php echo isset($errors['password']) ? 'is-bad' : ''; ?>"
                           required autocomplete="new-password"
                           minlength="<?php echo (int) $SEED['password_min']; ?>" maxlength="64">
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
                    'error'    => $errors['confirm_password'] ?? null,
                    'attrs'    => 'autocomplete="new-password"',
                ]);
                ?>

                <div class="section-title">Security questions</div>
                <?php
                $slot = 0;
                foreach (seeded_questions() as $number => $question) {
                    $slot++;
                    echo form_field('answer_' . $number, $question, [
                        'required' => true,
                        'error'    => $errors['answer_' . $number] ?? null,
                        'full'     => true,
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

                <div class="field full">
                    <button type="submit" class="btn" id="submitBtn">Create account</button>
                </div>
            </div>
        </form>

        <div class="card-footer">
            Already registered? <a href="login.php">Log-in here</a>
        </div>
        <?php endif; ?>
    </section>
</main>

<?php page_end(['js/captcha.js', 'js/register.js']); ?>
