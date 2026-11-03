<?php
/**
 * php/seed.php — every number in this project comes from the student number.
 *
 * Handout section 2.2:
 *   D2 = last digit, D1 = second-to-last digit
 *   Example: 2023-00147 -> D1 = 4, D2 = 7
 *
 * Nothing here is hard-coded; change seed_d1 / seed_d2 in config.php
 * and the whole system follows.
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
 * Returns every seeded parameter, already calculated.
 */
function seed_params(): array
{
    $app = app_config()['app'];
    $d1  = (int) ($app['seed_d1'] ?? 0);
    $d2  = (int) ($app['seed_d2'] ?? 0);

    return [
        'd1'                   => $d1,
        'd2'                   => $d2,

        'username_min'         => 6 + ($d1 % 3),
        'username_max'         => 16 + ($d2 % 5),
        'password_min'         => 8 + ($d2 % 4),
        'name_max'             => 20 + $d2,

        'fails_before_forgot'  => 2 + ($d1 % 2),
        'lock_tier1'           => 15 + $d1,
        'lock_tier2'           => 30 + (2 * $d1),
        'lock_tier3'           => 60 + (4 * $d1),

        'otp_expiry_minutes'   => 3 + ($d2 % 3),
        'idle_timeout_minutes' => 5 + ($d1 % 5),
        'ip_block_threshold'   => 8 + $d2,

        // Question numbers, then resolved to the bank text.
        'question_a'           => (($d2 % 8) + 1),
        'question_b'           => ((($d2 + 3) % 8) + 1),
        'question_c'           => ((($d2 + 5) % 8) + 1),
    ];
}

/**
 * The three seeded questions as  number => text,  in A, B, C order.
 */
function seeded_questions(): array
{
    $s = seed_params();

    return [
        $s['question_a'] => QUESTION_BANK[$s['question_a']],
        $s['question_b'] => QUESTION_BANK[$s['question_b']],
        $s['question_c'] => QUESTION_BANK[$s['question_c']],
    ];
}
