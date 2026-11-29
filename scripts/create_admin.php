<?php
/**
 * scripts/create_admin.php — the admin account for section 13.1.
 *
 * "Create the admin account yourself in the database — never through the
 *  registration form."
 *
 *     php scripts/create_admin.php [username] [password] [email]
 *
 * The email matters: the admin signs in through the SAME two-step log-in as
 * everybody else, so the log-in OTP is mailed there. Use an inbox you can open
 * on demo day (section 6.4 / 16.2).
 *
 * Defaults: admin / Admin@2026#VR / admin@velocityrides.local
 * Run it again with new values to rotate the credentials.
 */

require_once __DIR__ . '/../php/db.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'Admin@2026#VR';
$email    = $argv[3] ?? 'admin@velocityrides.local';
$idNumber = '0000-0001';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "That is not a valid email address: $email\n");
    exit(1);
}

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "The password must be at least 8 characters (section 2.3).\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);

$existing = $pdo->prepare('SELECT id_number FROM users WHERE id_number = ?');
$existing->execute([$idNumber]);

if ($existing->fetch()) {
    // Rotating an existing admin: refresh the credentials AND the inbox.
    $stmt = $pdo->prepare(
        'UPDATE users SET username = ?, password = ?, email = ?, phone = ?, role = ?,
                is_verified = 1, failed_attempts = 0, lock_tier = 0, locked_until = NULL,
                updated_at = ?
          WHERE id_number = ?'
    );
    $stmt->execute([$username, $hash, $email, '09000000000', 'admin', date('Y-m-d H:i:s'), $idNumber]);
    echo "admin updated: $username\n";
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO users
            (id_number, first_name, last_name, birthdate, age, purok, barangay,
             municipality, province, country, zip_code, email, phone, username,
             password, role, is_verified, consent_at, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $idNumber, 'System', 'Administrator', '1990-01-01', 36, 'Poblacion', 'San Juan',
        'Butuan City', 'Agusan del Norte', 'Philippines', '8600',
        $email, '09000000000', $username,
        $hash, 'admin', 1, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'),
    ]);
    echo "admin created: $username\n";
}

echo "id_number: $idNumber\n";
echo "email:     $email   <- the log-in OTP is sent here\n";
echo "role:      admin\n";
echo "verified:  yes\n";
