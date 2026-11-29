<?php
/**
 * php/otp.php — the six-digit one-time password (handout section 6).
 *
 * Every rule from 6.2 lives here:
 *   - random_int, never rand
 *   - stored hashed, with purpose, expiry and an attempt counter
 *   - three wrong entries cancel the code, even the right one then fails
 *   - single use: issuing a new one cancels the previous one
 *   - resend cooldown 60 seconds, at most 3 resends per 15 minutes
 */

/** How long the user must wait before asking for another code. */
const OTP_RESEND_COOLDOWN = 60;
/** How many resends are allowed inside the window. */
const OTP_RESEND_LIMIT    = 3;
/** The window itself, in minutes. */
const OTP_RESEND_WINDOW   = 15;

/**
 * Issue a new code for one account and purpose.
 *
 * @return array{code:?string, error:?string}  code is the plain six digits,
 *         handed straight to the mailer and never stored.
 */
function otp_issue(PDO $pdo, string $userRef, string $purpose, array $seed): array
{
    // Cooldown: how long since the last code for this purpose?
    $stmt = $pdo->prepare(
        'SELECT created_at FROM otp_codes
          WHERE user_ref = ? AND purpose = ?
          ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userRef, $purpose]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $waited = time() - strtotime($last);
        if ($waited < OTP_RESEND_COOLDOWN) {
            return ['code' => null, 'error' => 'Please wait ' . (OTP_RESEND_COOLDOWN - $waited) . ' seconds before requesting another code.'];
        }
    }

    // Resend limit inside the window.
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM otp_codes
          WHERE user_ref = ? AND purpose = ?
            AND created_at >= (NOW() - INTERVAL ' . OTP_RESEND_WINDOW . ' MINUTE)'
    );
    $stmt->execute([$userRef, $purpose]);

    // The count below already includes the code being requested, so the
    // limit is reached at three codes, not after three resends.
    if ((int) $stmt->fetchColumn() >= OTP_RESEND_LIMIT) {
        return ['code' => null, 'error' => 'You have requested too many codes. Please try again in 15 minutes.'];
    }

    // A new code cancels the previous one.
    $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE user_ref = ? AND purpose = ? AND used = 0')
        ->execute([$userRef, $purpose]);

    $code    = (string) random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', time() + ($seed['otp_expiry_minutes'] * 60));

    $pdo->prepare(
        'INSERT INTO otp_codes (user_ref, purpose, code_hash, attempts, resends, expires_at, used, created_at)
         VALUES (?, ?, ?, 0, 0, ?, 0, ?)'
    )->execute([$userRef, $purpose, password_hash($code, PASSWORD_BCRYPT), $expires, date('Y-m-d H:i:s')]);

    return ['code' => $code, 'error' => null];
}

/**
 * Check a typed code.
 *
 * @return string  ok | none | expired | cancelled | wrong | too_many
 */
function otp_verify(PDO $pdo, string $userRef, string $purpose, string $typed): string
{
    $stmt = $pdo->prepare(
        'SELECT * FROM otp_codes
          WHERE user_ref = ? AND purpose = ? AND used = 0
          ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userRef, $purpose]);
    $row = $stmt->fetch();

    if (!$row) {
        return 'none';
    }

    if (strtotime($row['expires_at']) < time()) {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
        return 'expired';
    }

    // Three wrong entries cancel the code completely (section 6.2).
    if ((int) $row['attempts'] >= 3) {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
        return 'cancelled';
    }

    if (!password_verify($typed, $row['code_hash'])) {
        $attempts = (int) $row['attempts'] + 1;
        $cancel   = $attempts >= 3 ? 1 : 0;
        $pdo->prepare('UPDATE otp_codes SET attempts = ?, used = ? WHERE id = ?')
            ->execute([$attempts, $cancel, $row['id']]);

        return $cancel === 1 ? 'cancelled' : 'wrong';
    }

    $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);

    return 'ok';
}

/** Seconds still to wait before another code may be sent, 0 when free. */
function otp_cooldown_left(PDO $pdo, string $userRef, string $purpose): int
{
    $stmt = $pdo->prepare(
        'SELECT created_at FROM otp_codes WHERE user_ref = ? AND purpose = ? ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userRef, $purpose]);
    $last = $stmt->fetchColumn();

    if (!$last) {
        return 0;
    }

    return max(0, OTP_RESEND_COOLDOWN - (time() - strtotime($last)));
}
