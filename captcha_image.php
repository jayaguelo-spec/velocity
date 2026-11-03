<?php
/**
 * captcha_image.php — serves a brand-new puzzle picture (section 7.1).
 *
 * The answer never leaves the server: the SVG only contains the drawing,
 * the expected text lives in the session.
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/captcha.php';

$code = captcha_new();

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo captcha_svg($code);
