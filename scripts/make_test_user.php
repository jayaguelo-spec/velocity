<?php
/**
 * scripts/make_test_user.php — creates a verified throw-away account so the
 * lockout and IP blocking can be demonstrated without touching real data.
 *
 *   php scripts/make_test_user.php locktest 'Str0ng#Pass2026'
 */

require_once dirname(__DIR__) . '/php/bootstrap.php';

$username = $argv[1] ?? 'locktest';
$password = $argv[2] ?? 'Str0ng#Pass2026';
$idNumber = $argv[3] ?? '2026-9999';
$email    = $username . '@example.com';

$stmt = $pdo->prepare(
    'INSERT INTO users
        (id_number, first_name, last_name, email, phone, password, birthdate, age,
         purok, barangay, municipality, province, country, zip_code, username,
         role, is_verified, consent_at, failed_attempts, lock_tier, created_at, updated_at)
     VALUES (?, "Lock", "Test", ?, "09170000000", ?, "2000-01-01", 26,
         "Purok 1 Test", "Poblacion", "Malaybalay", "Bukidnon", "Philippines", "8700", ?,
         "user", 1, NOW(), 0, 0, NOW(), NOW())
     ON DUPLICATE KEY UPDATE password = VALUES(password), is_verified = 1,
         failed_attempts = 0, lock_tier = 0, locked_until = NULL'
);

$stmt->execute([$idNumber, $email, password_hash($password, PASSWORD_BCRYPT), $username]);

echo "ready: $username / $password (id $idNumber)\n";
