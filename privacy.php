<?php
/**
 * privacy.php — the Privacy Notice required by section 4.3 (RA 10173).
 *
 * It has to state what is collected, why, how it is protected, how long it is
 * kept and who to contact — and every system field must be justified here (P5).
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

$app   = app_config()['app'];
$owner = $app['owner'] ?? 'the data protection officer';
?>
<?php page_start('Privacy Notice — ' . $app['name']); ?>
<?php site_header('privacy'); ?>

<main class="auth-main is-single">
    <section class="card wide">
        <h2>Privacy Notice</h2>
        <p class="card-sub">Data Privacy Act of 2012 — Republic Act No. 10173</p>

        <div class="legal">
            <p>
                <?php echo e($app['name']); ?> collects personal information so that a rider can register,
                reserve a bicycle and keep a record of past rentals. This notice explains what is collected,
                why it is needed, how it is protected, how long it is kept, and who to contact.
            </p>

            <h2>What we collect and why</h2>
            <p><strong>Personal information</strong> — needed to identify you as a rider:</p>
            <ul>
                <li><strong>ID Number</strong> — your unique identifier in this system.</li>
                <li><strong>First, middle and family name, name extension</strong> — to address you correctly and match you to your rentals.</li>
                <li><strong>Birthdate and age</strong> — the service is limited to riders aged 18 and above.</li>
                <li><strong>Address (Purok/Street, Barangay, Municipality/City, Province, Country, ZIP)</strong> — needed for the rental agreement and for returning equipment.</li>
                <li><strong>Email address</strong> — receives your one-time codes and security alerts.</li>
                <li><strong>Username and password</strong> — your log-in credentials. The password is stored only as a hash and can never be read back.</li>
                <li><strong>Emergency contact number</strong> — called only if something happens during a ride.</li>
                <li><strong>Riding skill level and preferred bike type</strong> — used to recommend a suitable bicycle.</li>
                <li><strong>Height</strong> — used to set the correct frame size.</li>
            </ul>

            <p><strong>Sensitive personal information</strong> — protected with a higher standard:</p>
            <ul>
                <li><strong>Driver's License Number</strong> — required as proof that you may ride on public roads. It is <strong>encrypted with AES-256</strong> before it is stored, and it is only decrypted when it is shown back to you.</li>
                <li><strong>Medical notes</strong> — optional, and only if you choose to share a condition that matters during a ride. It is never shown to other riders.</li>
                <li><strong>Security question answers</strong> — stored as hashes, exactly like a password, because they are only ever compared, never read.</li>
            </ul>

            <h2>How your data is protected</h2>
            <ul>
                <li>Passwords, security answers and one-time codes are stored as one-way hashes.</li>
                <li>The driver's license number is encrypted at rest and decrypted only for its owner.</li>
                <li>Every database query uses prepared statements, so user input can never alter a query.</li>
                <li>Every form carries an anti-forgery token, and public forms carry a captcha.</li>
                <li>Repeated failed log-ins are rate-limited, and the account owner is alerted by email.</li>
                <li>Security events are written to a log that can only be added to — never edited or deleted.</li>
                <li>Connection details and encryption keys are kept in a configuration file outside the web root and are never committed to the repository.</li>
            </ul>

            <h2>How long we keep it</h2>
            <p>
                Account details are kept while the account exists. Rental records are kept for one year after the
                last rental for accounting and dispute purposes. Security logs are kept for one year. Deleted
                accounts are removed within thirty days of the request, except where the law requires us to keep
                a record longer.
            </p>

            <h2>Your rights</h2>
            <p>
                Under RA 10173 you have the right to be informed, to object, to access, to correct, to erase or
                block, to damages, and to data portability. You may also file a complaint with the National
                Privacy Commission.
            </p>

            <h2>Who to contact</h2>
            <p>
                Questions about this notice, or requests to access or correct your data, may be sent to
                <strong><?php echo e($owner); ?></strong> through the contact details published on the main page
                of <?php echo e($app['name']); ?>.
            </p>

            <h2>Consent</h2>
            <p>
                Registration is only completed when the consent box on the registration form is ticked.
                The date and time of that consent is stored with the account.
            </p>
        </div>

        <div class="card-footer">
            <a href="register.php">Back to registration</a>
        </div>
    </section>
</main>

<?php page_end(); ?>
