<?php
/**
 * tests/validate_test.php - the rule tests for php/validate.php and php/crypto.php.
 *
 * Every case below is a plain assertion: the label, what was passed in, and
 * what the server is expected to answer. The strings are the exact messages
 * the registration form shows (Appendix D of the report).
 *
 * Run it from the project folder:
 *   C:\xampp\php\php.exe tests\validate_test.php
 */

require_once dirname(__DIR__) . '/php/config_loader.php';
require_once dirname(__DIR__) . '/php/validate.php';
require_once dirname(__DIR__) . '/php/crypto.php';

$passed = 0;
$failed = 0;

function is_same(string $label, string $expected, string $actual): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
        echo "[PASS] $label\n";
        return;
    }
    $failed++;
    echo "[FAIL] $label\n        expected: " . var_export($expected, true)
        . "\n        actual:   " . var_export($actual, true) . "\n";
}

function is_true(string $label, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] $label\n";
        return;
    }
    $failed++;
    echo "[FAIL] $label" . ($detail === '' ? '' : " ($detail)") . "\n";
}

echo "Velocity Rides - validation tests\n";
echo str_repeat('=', 74) . "\n\n";

/* ---------------- Names (handout section 4.5) ------------------------ */
echo "Names\n";
is_same('a normal first name is accepted', '', name_error('Jay', 'First Name', 50, true));
is_same('two-word first name is accepted', '', name_error('Maria Clara', 'First Name', 50, true));
is_same('an apostrophe is accepted', '', name_error("O'Brien", 'Family Name', 50, true));
is_same('a hyphen is accepted', '', name_error('Cruz-Reyes', 'Family Name', 50, true));
is_same('a middle initial is accepted', '', name_error('D.', 'Middle Name', 50, false));
is_same('an optional empty middle name is accepted', '', name_error('', 'Middle Name', 50, false));
is_same('an empty required name is refused', 'First Name is required.', name_error('', 'First Name', 50, true));
is_same('a digit is refused', 'Numbers are not allowed in First Name.', name_error('J4y', 'First Name', 50, true));
is_same('a symbol is refused', 'Special characters are not allowed in First Name.', name_error('Jay@', 'First Name', 50, true));
is_same('a double space is refused', 'Double space is not allowed.', name_error('Jay  Cruz', 'First Name', 50, true));
is_same('a leading space is refused', 'Spaces at the start or end are not allowed in First Name.', name_error(' Jay', 'First Name', 50, true));
is_same('three identical letters are refused', 'Three consecutive identical letters are not allowed.', name_error('Juaaan', 'First Name', 50, true));
is_same('all capitals are refused', 'Do not use all capital letters.', name_error('JUAN', 'First Name', 50, true));
is_same('a lower-case start is refused', 'First letter of your name must be capital.', name_error('jay', 'First Name', 50, true));
is_same('one letter is too short', 'First Name must be at least 2 characters.', name_error('J', 'First Name', 50, true));
is_same('a capital inside the word is refused', 'First letter of your name must be capital.', name_error('JoHn', 'First Name', 50, true));
is_same('fifty-two characters is too long', 'First Name must be at most 50 characters.', name_error('Jose' . str_repeat('ab', 24), 'First Name', 50, true));
is_same('exactly fifty characters is accepted', '', name_error('Jose' . str_repeat('ab', 23), 'First Name', 50, true));

/* ---------------- Purok / Street (section 4.7) ----------------------- */
echo "\nPurok / Street\n";
is_same('letters, digits and one space are accepted', '', street_error('Purok 1'));
is_same('an empty street is refused', 'Purok / Street is required.', street_error(''));
is_same('a double space is refused', 'Double space is not allowed.', street_error('Purok  1'));
is_same('a symbol is refused', 'Purok / Street may contain letters, numbers and spaces only.', street_error('Purok#1'));
is_same('two characters are too short', 'Purok / Street must be at least 3 characters.', street_error('P1'));
is_same('fifty-one characters are too long', 'Purok / Street must be at most 50 characters.', street_error(str_repeat('a', 51)));

/* ---------------- Barangay, Municipality, Province (section 4.7) ----- */
echo "\nPlaces\n";
is_same('a title-case municipality is accepted', '', place_error('Cabadbaran City', 'Municipality'));
is_same('an empty place is refused', 'Municipality is required.', place_error('', 'Municipality'));
is_same('a digit is refused', 'Municipality may contain letters and spaces only.', place_error('Cabadbaran1', 'Municipality'));
is_same('lower case is refused', 'Barangay must be in Title Case.', place_error('cabadbaran', 'Barangay'));
is_same('a lower-case name is refused', 'Province must be in Title Case.', place_error('agusan', 'Province'));

/* ---------------- Age (section 4.6) ---------------------------------- */
echo "\nAge\n";
$today = new DateTime('today');
$adult = (clone $today)->modify('-20 years')->format('Y-m-d');
$minor = (clone $today)->modify('-17 years')->format('Y-m-d');
is_true('twenty years old counts as 20', age_from_birthdate($adult) === 20, 'got ' . age_from_birthdate($adult));
is_true('seventeen years old counts as 17', age_from_birthdate($minor) === 17, 'got ' . age_from_birthdate($minor));
is_same('a malformed date is refused', '-1', (string) age_from_birthdate('not-a-date'));
is_same('a future date is refused', '-2', (string) age_from_birthdate((clone $today)->modify('+1 year')->format('Y-m-d')));

/* ---------------- Password strength (section 4.9) -------------------- */
echo "\nPassword strength\n";
is_same('eight lower-case letters are weak', 'Weak', password_strength('password', 8));
is_same('a long but one-class password is weak', 'Weak', password_strength(str_repeat('a', 20), 8));
is_same('three classes and enough length are medium', 'Medium', password_strength('Rider2026', 8));
is_same('four classes and twelve characters are strong', 'Strong', password_strength('Rider#2026ok!', 8));
is_same('a short password is weak even with four classes', 'Weak', password_strength('Ri#2', 8));

/* ---------------- AES-256 round trip (protection 13) ----------------- */
echo "\nEncryption\n";
$licence = 'N01-23-456789';
$sealed = aes_encrypt($licence);
is_true('the ciphertext differs from the plaintext', $sealed !== $licence);
is_same('the ciphertext decrypts back', $licence, aes_decrypt($sealed));
$sealedAgain = aes_encrypt($licence);
is_true('the same plaintext seals differently every time', $sealed !== $sealedAgain, 'the IV must be random');
is_same('a null value stays null', '', (string) aes_decrypt(null));

/* ---------------- The summary --------------------------------------- */
echo "\n" . str_repeat('-', 74) . "\n";
echo "$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
