<?php
/**
 * scripts/create_admin.php — the admin account for section 13.1.
 *
 * "Create the admin account yourself in the database — never through the
 *  registration form."
 *
 *     php scripts/create_admin.php [username] [password]
 *
 * Defaults to  admin / Admin@2026#VR
 * Run it again with a new password to rotate the credentials.
 */

require_once __DIR__ . '/../php/db.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'Admin@2026#VR';
$idNumber = '0000-0001';

$hash = password_hash($password, PASSWORD_BCRYPT);

$existing = $pdo->prepare('SELECT id_number FROM users WHERE id_number = ?');
$existing->execute([$idNumber]);

if ($existing->fetch()) {
    $stmt = $pdo->prepare(
        'UPDATE users SET username = ?, password = ?, role = ?, is_verified = 1, updated_at = ? WHERE id_number = ?'
    );
    $stmt->execute([$username, $hash, 'admin', date('Y-m-d H:i:s'), $idNumber]);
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
        'admin@velocityrides.local', '09000000000', $username,
        $hash, 'admin', 1, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'),
    ]);
    echo "admin created: $username\n";
}

echo "id_number: $idNumber\nrole: admin\nverified: yes\n";
