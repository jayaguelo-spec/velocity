<?php
/**
 * php/validate.php — every server-side rule from handout sections 4 and 5.
 *
 * The browser checks the same rules for convenience (js/validate.js), but the
 * browser is never trusted: deleting the JavaScript must still leave the server
 * refusing bad input (protection S3 / section 18).
 *
 * Every message names the actual mistake (section 4.10) and is shown directly
 * under its own field.
 */

/** Allowed lists for the dropdown fields. The server re-checks every value. */
const SKILL_LEVELS    = ['Beginner', 'Intermediate', 'Advanced'];
const PREFERRED_BIKES = ['Mountain', 'Road', 'Electric', 'Hybrid'];
const NAME_EXTENSIONS = ['', 'Jr.', 'Sr.', 'Other'];
/** The only values accepted when the user picks "Other" (section 4.5). */
const NAME_EXTENSION_OTHER = ['I', 'II', 'III', 'IV', 'IX', 'X'];

/**
 * Name rule set from section 4.5, applied to every name field.
 * Returns the first broken rule's message, or '' when the value is fine.
 */
function name_error(string $value, string $label, int $max, bool $required): string
{
    if ($value === '') {
        return $required ? "$label is required." : '';
    }

    if (preg_match('/\d/', $value)) {
        return "Numbers are not allowed in $label.";
    }

    if (preg_match('/[^A-Za-z .\'-]/', $value)) {
        return "Special characters are not allowed in $label.";
    }

    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }

    if ($value !== trim($value)) {
        return "Spaces at the start or end are not allowed in $label.";
    }

    // Juaaan and JuAaan are both rejected: case-insensitive, three in a row.
    if (preg_match('/(.)\1\1/i', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }

    /* Not all capital letters — but a MIDDLE INITIAL is a single capital by
       nature, so "D." or "J." is fine. The rule only applies from two letters
       up (JUAN, DELA CRUZ are still refused). */
    $letters = preg_replace('/[^A-Za-z]/', '', $value);
    if (mb_strlen((string) $letters) > 1 && mb_strtoupper($value) === $value) {
        return 'Do not use all capital letters.';
    }

    /* Title Case, and every part of a compound name starts with a capital:
       O'Brien and Cruz-Reyes are real names and must not be refused, while
       "jay", "JUAN" and "Maria clara" still are. */
    foreach (explode(' ', $value) as $word) {
        if ($word === '') {
            continue;
        }
        $expected = preg_replace_callback(
            '/[A-Za-z]+/',
            static fn (array $part): string => mb_strtoupper(mb_substr($part[0], 0, 1))
                . mb_strtolower(mb_substr($part[0], 1)),
            $word
        );
        if ($word !== $expected) {
            return "First letter of your name must be capital.";
        }
    }

    $length = mb_strlen($value);
    if ($length < 2) {
        return "$label must be at least 2 characters.";
    }

    if ($length > $max) {
        return "$label must be at most $max characters.";
    }

    return '';
}

/** Section 4.7 — Purok/Street allows letters, digits and spaces. */
function street_error(string $value): string
{
    if ($value === '') {
        return 'Purok / Street is required.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/[^A-Za-z0-9 ]/', $value)) {
        return 'Purok / Street may contain letters, numbers and spaces only.';
    }
    $length = mb_strlen($value);
    if ($length < 3) {
        return 'Purok / Street must be at least 3 characters.';
    }
    if ($length > 50) {
        return 'Purok / Street must be at most 50 characters.';
    }
    return '';
}

/** Section 4.7 — Barangay, Municipality, Province, Country. */
function place_error(string $value, string $label): string
{
    if ($value === '') {
        return "$label is required.";
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/[^A-Za-z ]/', $value)) {
        return "$label may contain letters and spaces only.";
    }

    foreach (explode(' ', $value) as $word) {
        $expected = mb_strtoupper(mb_substr($word, 0, 1)) . mb_strtolower(mb_substr($word, 1));
        if ($word !== $expected) {
            return "$label must be in Title Case.";
        }
    }

    $length = mb_strlen($value);
    if ($length < 2) {
        return "$label must be at least 2 characters.";
    }
    if ($length > 50) {
        return "$label must be at most 50 characters.";
    }
    return '';
}

/** Section 4.6 — the server recalculates age; the browser's value is ignored. */
function age_from_birthdate(string $birthdate): int
{
    $date = DateTime::createFromFormat('Y-m-d', $birthdate);
    if (!$date) {
        return -1;
    }
    /* createFromFormat() keeps the CURRENT time on the date it builds, while
       'today' is midnight. On a birthday that made the rider one year younger
       for the rest of the day, so an 18th birthday was still refused. Both
       sides are compared at midnight. */
    $date->setTime(0, 0, 0);
    $today = new DateTime('today');
    if ($date > $today) {
        return -2;                      // in the future
    }
    return (int) $date->diff($today)->y;
}

/** Section 4.9 — the password meter. Weak cannot be submitted. */
function password_strength(string $password, int $minLength): string
{
    $classes = 0;
    $classes += preg_match('/[a-z]/', $password) ? 1 : 0;
    $classes += preg_match('/[A-Z]/', $password) ? 1 : 0;
    $classes += preg_match('/\d/', $password)    ? 1 : 0;
    $classes += preg_match('/[^A-Za-z0-9]/', $password) ? 1 : 0;

    if (mb_strlen($password) >= 12 && $classes === 4) {
        return 'Strong';
    }
    if (mb_strlen($password) >= $minLength && $classes >= 3) {
        return 'Medium';
    }
    return 'Weak';
}

/**
 * The whole registration form.
 *
 * @return array{errors: array<string,string>, data: array<string,mixed>, strength: string}
 */
function validate_registration(array $post, array $seed, PDO $pdo): array
{
    $errors = [];
    $data   = [];

    /* ---------------- Core identity ------------------------------ */
    $idNumber = trim($post['id_number'] ?? '');
    if ($idNumber === '') {
        $errors['id_number'] = 'ID Number is required.';
    } elseif (!preg_match('/^\d{4}-\d{4}$/', $idNumber)) {
        $errors['id_number'] = 'ID Number must follow the format xxxx-xxxx.';
    } elseif ($idNumber === '0000-0000') {
        $errors['id_number'] = 'ID Number must follow the format xxxx-xxxx.';
    }
    $data['id_number'] = $idNumber;

    $fields = [
        'first_name'  => ['First Name',  true],
        'middle_name' => ['Middle Name', false],
        'last_name'   => ['Family Name', true],
    ];

    foreach ($fields as $key => [$label, $required]) {
        $value = trim($post[$key] ?? '');
        $error = name_error($value, $label, $seed['name_max'], $required);
        if ($error !== '') {
            $errors[$key] = $error;
        }
        $data[$key] = $value;
    }

    /* Name Extension (section 4.5).
       Jr. and Sr. come straight from the dropdown. "Other" opens a small text
       box, and whatever Roman numeral the user typed is saved exactly as
       typed. The Roman numerals are NOT added to the dropdown list. */
    $ext      = trim((string) ($post['name_ext'] ?? ''));
    $extOther = strtoupper(trim((string) ($post['name_ext_other'] ?? '')));
    $data['name_ext'] = '';

    if ($ext === '') {
        // optional: nothing chosen is allowed
    } elseif ($ext === 'Jr.' || $ext === 'Sr.') {
        $data['name_ext'] = $ext;
    } elseif ($ext === 'Other') {
        if ($extOther === '') {
            $errors['name_ext'] = 'Please type your name extension: I, II, III, IV, IX or X.';
        } elseif (!in_array($extOther, NAME_EXTENSION_OTHER, true)) {
            $errors['name_ext'] = 'Name Extension must be I, II, III, IV, IX or X.';
        } else {
            $data['name_ext'] = $extOther;
        }
    } else {
        $errors['name_ext'] = 'Name Extension must be Jr., Sr., or Other.';
    }

    // The typed value is kept for redisplay when a later field fails.
    $data['name_ext_other'] = $extOther;

    /* ---------------- Birthdate and age -------------------------- */
    $birthdate = trim($post['birthdate'] ?? '');
    $data['birthdate'] = $birthdate;
    $data['age'] = 0;

    if ($birthdate === '') {
        $errors['birthdate'] = 'Birthdate is required.';
    } else {
        $age = age_from_birthdate($birthdate);
        if ($age === -1) {
            $errors['birthdate'] = 'Please enter a valid birthdate.';
        } elseif ($age === -2) {
            $errors['birthdate'] = 'A birthdate in the future is not allowed.';
        } elseif ($age < 18) {
            $errors['birthdate'] = 'You must be at least 18 years old to register.';
        } else {
            $data['age'] = $age;
        }
    }

    /* ---------------- Address (six fields, section 4.7) ---------- */
    $data['purok'] = trim($post['purok'] ?? '');
    $error = street_error($data['purok']);
    if ($error !== '') {
        $errors['purok'] = $error;
    }

    foreach (['barangay' => 'Barangay', 'municipality' => 'Municipality / City', 'province' => 'Province', 'country' => 'Country'] as $key => $label) {
        $data[$key] = trim($post[$key] ?? '');
        $error = place_error($data[$key], $label);
        if ($error !== '') {
            $errors[$key] = $error;
        }
    }

    $data['zip_code'] = trim($post['zip_code'] ?? '');
    if ($data['zip_code'] === '') {
        $errors['zip_code'] = 'ZIP Code is required.';
    } elseif (!preg_match('/^\d{4}$/', $data['zip_code'])) {
        $errors['zip_code'] = 'ZIP Code must be exactly 4 digits.';
    }

    /* ---------------- Email (section 4.8) ------------------------ */
    $data['email'] = mb_strtolower(trim($post['email'] ?? ''));
    if ($data['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (mb_strlen($data['email']) > 100) {
        $errors['email'] = 'Email must be at most 100 characters.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || str_contains($data['email'], ' ')) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    /* ---------------- Username (section 4.9) --------------------- */
    $data['username'] = trim($post['username'] ?? '');
    if ($data['username'] === '') {
        $errors['username'] = 'Username is required.';
    } elseif (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $data['username'])) {
        $errors['username'] = 'Username must start with a letter and contain letters and numbers only.';
    } elseif (mb_strlen($data['username']) < $seed['username_min']) {
        $errors['username'] = 'Username must be at least ' . $seed['username_min'] . ' characters.';
    } elseif (mb_strlen($data['username']) > $seed['username_max']) {
        $errors['username'] = 'Username must be at most ' . $seed['username_max'] . ' characters.';
    }

    /* ---------------- Password (section 4.9) --------------------- */
    $password = (string) ($post['password'] ?? '');
    $confirm  = (string) ($post['confirm_password'] ?? '');
    $strength = password_strength($password, $seed['password_min']);

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (mb_strlen($password) < $seed['password_min']) {
        $errors['password'] = 'Password must be at least ' . $seed['password_min'] . ' characters.';
    } elseif (mb_strlen($password) > 64) {
        $errors['password'] = 'Password must be at most 64 characters.';
    } elseif ($strength === 'Weak') {
        $errors['password'] = 'Your password is too weak. Use at least three of: lowercase, uppercase, numbers, symbols.';
    }

    if ($confirm === '') {
        $errors['confirm_password'] = 'Please re-enter your password.';
    } elseif ($password !== '' && $password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    /* ---------------- Security questions (section 5) ------------- */
    // The user picks three DIFFERENT questions from the bank, one per slot.
    $data['answers']   = [];
    $data['questions'] = [];
    $chosen            = [];

    for ($slot = 1; $slot <= 3; $slot++) {
        $questionKey = 'question_' . $slot;
        $answerKey   = 'answer_' . $slot;

        $questionNo = trim((string) ($post[$questionKey] ?? ''));
        $answer     = trim((string) ($post[$answerKey] ?? ''));

        if ($questionNo === '') {
            $errors[$questionKey] = 'Please choose a security question.';
        } elseif (!ctype_digit($questionNo) || !isset(QUESTION_BANK[(int) $questionNo])) {
            $errors[$questionKey] = 'Please choose a question from the list.';
        } elseif (in_array((int) $questionNo, $chosen, true)) {
            $errors[$questionKey] = 'Choose three different questions.';
        } else {
            $chosen[] = (int) $questionNo;
            $data['questions'][$slot] = (int) $questionNo;
        }

        if ($answer === '') {
            $errors[$answerKey] = 'This answer is required.';
        } elseif (str_contains($answer, '  ')) {
            $errors[$answerKey] = 'Double space is not allowed.';
        } elseif (!preg_match('/^[A-Za-z ]{2,50}$/', $answer)) {
            $errors[$answerKey] = 'Answers may contain letters and spaces only, 2 to 50 characters.';
        } elseif (isset($data['questions'][$slot])) {
            $data['answers'][$data['questions'][$slot]] = $answer;
        }
    }

    /* ---------------- Your system fields (section 4.2) ----------- */
    $license = strtoupper(trim($post['license_no'] ?? ''));
    $data['license_no'] = $license;
    if ($license === '') {
        $errors['license_no'] = 'Driver\'s License Number is required.';
    } elseif (!preg_match('/^[A-Z]\d{2}-\d{2}-\d{6}$/', $license)) {
        $errors['license_no'] = 'Driver\'s License Number must follow the format Nxx-xx-xxxxxx.';
    }

    $data['emergency_contact'] = trim($post['emergency_contact'] ?? '');
    if ($data['emergency_contact'] === '') {
        $errors['emergency_contact'] = 'Emergency Contact Number is required.';
    } elseif (!preg_match('/^09\d{9}$/', $data['emergency_contact'])) {
        $errors['emergency_contact'] = 'Contact number must be 11 digits and start with 09.';
    }

    $data['skill_level'] = trim($post['skill_level'] ?? '');
    if ($data['skill_level'] === '') {
        $errors['skill_level'] = 'Please select your riding skill level.';
    } elseif (!in_array($data['skill_level'], SKILL_LEVELS, true)) {
        $errors['skill_level'] = 'Please select a valid riding skill level.';
    }

    $data['preferred_bike'] = trim($post['preferred_bike'] ?? '');
    if ($data['preferred_bike'] === '') {
        $errors['preferred_bike'] = 'Please select your preferred bike type.';
    } elseif (!in_array($data['preferred_bike'], PREFERRED_BIKES, true)) {
        $errors['preferred_bike'] = 'Please select a valid bike type.';
    }

    $data['height_cm'] = trim($post['height_cm'] ?? '');
    if ($data['height_cm'] === '') {
        $errors['height_cm'] = 'Height is required.';
    } elseif (!preg_match('/^\d{3}$/', $data['height_cm']) || (int) $data['height_cm'] < 100 || (int) $data['height_cm'] > 250) {
        $errors['height_cm'] = 'Height must be a whole number between 100 and 250 cm.';
    }

    $data['medical_notes'] = trim($post['medical_notes'] ?? '');
    if ($data['medical_notes'] !== '') {
        if (mb_strlen($data['medical_notes']) > 100) {
            $errors['medical_notes'] = 'Medical notes must be at most 100 characters.';
        } elseif (!preg_match('/^[A-Za-z, ]+$/', $data['medical_notes'])) {
            $errors['medical_notes'] = 'Medical notes may contain letters, commas and spaces only.';
        }
    }

    /* ---------------- Consent, honeypot, uniqueness -------------- */
    if (empty($post['consent'])) {
        $errors['consent'] = 'You must agree to the Privacy Notice to register.';
    }

    // Protection 8: a hidden field real people never see.
    if (trim($post['website'] ?? '') !== '') {
        $errors['_honeypot'] = 'Registration refused.';
    }

    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    if (!isset($errors['username'])) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) {
            $errors['username'] = 'This username is already taken.';
        }
    }

    if (!isset($errors['id_number'])) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE id_number = ?');
        $stmt->execute([$data['id_number']]);
        if ($stmt->fetch()) {
            $errors['id_number'] = 'This ID Number is already registered.';
        }
    }

    return ['errors' => $errors, 'data' => $data, 'strength' => $strength];
}
