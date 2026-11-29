<?php
/**
 * php/seed.php — the fixed security settings for this project.
 *
 * The updated handout (section 2.3) removed the student-number formulas.
 * Nothing is derived from D1, D2 or a modulus any more: every student uses
 * the same values below, and the pages read them from seed_params().
 */

/** The eight security questions from handout section 5, 1-indexed. */
const QUESTION_BANK = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother\'s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];

/**
 * Returns every fixed security parameter.
 */
function seed_params(): array
{
    $params = [
        'username_min'         => 6,
        'username_max'         => 20,
        'password_min'         => 8,
        'name_max'             => 50,

        'fails_before_forgot'  => 2,
        'lock_tier1'           => 15,
        'lock_tier2'           => 30,
        'lock_tier3'           => 60,

        'otp_expiry_minutes'   => 5,
        'idle_timeout_minutes' => 15,
        'ip_block_threshold'   => 10,
    ];

    /* §8.4 — the official idle timeout is 15 minutes (section 2.3).
     *
     * A DEMO OVERRIDE is allowed so the automatic log-out can be shown in
     * seconds instead of quarter of an hour. It lives in the private config
     * file (outside the web root, never committed) and is off by default:
     *
     *     'app' => [ 'idle_timeout_seconds' => 30, ... ]
     *
     * Leave it out (or 0) for the official 900 seconds.
     */
    $params['idle_timeout_seconds'] = $params['idle_timeout_minutes'] * 60;

    if (function_exists('app_config')) {
        $override = (int) (app_config()['app']['idle_timeout_seconds'] ?? 0);

        if ($override > 0) {
            $params['idle_timeout_seconds'] = $override;
        }
    }

    return $params;
}

/**
 * The decoy set that Forgot Password shows when the typed account does not
 * exist. A real account always uses the three questions its owner chose at
 * registration (stored in security_answers), so this set belongs to nobody.
 */
function fallback_questions(): array
{
    return [
        1 => QUESTION_BANK[1],
        2 => QUESTION_BANK[2],
        3 => QUESTION_BANK[3],
    ];
}
