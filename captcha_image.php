<?php
/**
 * captcha_image.php — serves a brand-new puzzle picture (section 7.1).
 *
 * The answer never leaves the server: the picture only contains the drawing,
 * the expected text lives in the session.
 *
 * Section 7 option B is "your own image CAPTCHA (PHP GD)", so a PNG is drawn
 * with GD whenever the extension and a TrueType font are available. The SVG
 * drawing stays as a fallback for a machine without GD (the security is the
 * server-side compare either way).
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/captcha.php';

$code = captcha_new();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (captcha_gd_ready() && captcha_font_path() !== '') {
    header('Content-Type: image/png');
    echo captcha_png($code);
} else {
    header('Content-Type: image/svg+xml; charset=utf-8');
    echo captcha_svg($code);
}
