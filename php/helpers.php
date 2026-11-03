<?php
/**
 * php/helpers.php — the one escaping rule of the whole project.
 *
 * Protection 2: every value that reaches a page goes through e(), including
 * values that came from the database, because the log stores what attackers
 * typed. Keeping it in its own file means the mailer and the lockout module can
 * use it without pulling in the session.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
