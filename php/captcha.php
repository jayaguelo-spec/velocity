<?php
/**
 * php/captcha.php — our own captcha (section 7, option B).
 *
 * The GD extension is not loaded on this machine, so the puzzle is drawn as
 * an SVG instead of a PNG. Same idea, same server-side check:
 *
 *   - 6 random characters, case-insensitive comparison
 *   - noise lines so a simple OCR script struggles
 *   - the answer lives in the session, never in the page
 *   - a brand-new puzzle after every attempt (successful or not)
 *
 * Documented as a design decision: the protection is the server-side compare,
 * not the picture.
 */

/** Characters that cannot be confused with each other (no O/0, I/l/1). */
const CAPTCHA_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** Create a new puzzle and store the answer in the session. */
function captcha_new(): string
{
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= CAPTCHA_ALPHABET[random_int(0, strlen(CAPTCHA_ALPHABET) - 1)];
    }

    $_SESSION['captcha_code'] = mb_strtolower($code);
    $_SESSION['captcha_at']   = time();

    return $code;
}

/** Check a typed answer, case-insensitively (section 7.1). */
function captcha_check(string $typed): bool
{
    $expected = $_SESSION['captcha_code'] ?? '';
    $issued   = (int) ($_SESSION['captcha_at'] ?? 0);

    // One attempt per puzzle, and a puzzle older than 10 minutes is dead.
    unset($_SESSION['captcha_code'], $_SESSION['captcha_at']);

    if ($expected === '' || $typed === '' || (time() - $issued) > 600) {
        return false;
    }

    return hash_equals($expected, mb_strtolower(trim($typed)));
}

/**
 * The <img> tag for a form. The picture is produced by captcha_image.php,
 * which builds a fresh puzzle every time it is loaded.
 */
function captcha_img_tag(): string
{
    return '<img id="captchaImage" src="captcha_image.php" alt="Captcha image" '
         . 'class="captcha-img" width="220" height="60">'
         . '<button type="button" class="captcha-refresh" id="captchaRefresh" '
         . 'title="New puzzle">&#8635;</button>';
}

/** True when GD can draw the puzzle (section 7, option B — PHP GD). */
function captcha_gd_ready(): bool
{
    return extension_loaded('gd') && function_exists('imagecreatetruecolor');
}

/**
 * A bold TrueType face for the characters. The first file that exists wins;
 * an empty string means "fall back to the SVG drawing".
 */
function captcha_font_path(): string
{
    static $font = null;

    if ($font !== null) {
        return $font;
    }

    $candidates = [
        'C:\\Windows\\Fonts\\arialbd.ttf',
        'C:\\Windows\\Fonts\\arial.ttf',
        'C:\\Windows\\Fonts\\segoeuib.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
    ];

    $font = '';
    foreach ($candidates as $file) {
        if (is_file($file) && is_readable($file)) {
            $font = $file;
            break;
        }
    }

    return $font;
}

/**
 * The PNG itself — used by captcha_image.php when GD is available.
 *
 * 6 characters, noise lines, noise dots and a random tilt on every letter,
 * the same rules as the SVG version it replaces.
 */
function captcha_png(string $code): string
{
    $w = 220;
    $h = 60;

    $img = imagecreatetruecolor($w, $h);
    imageantialias($img, true);

    $bg = imagecolorallocate($img, 11, 27, 44);          // #0b1b2c
    imagefilledrectangle($img, 0, 0, $w, $h, $bg);

    // Noise lines.
    for ($i = 0; $i < 7; $i++) {
        $line = imagecolorallocatealpha(
            $img,
            random_int(60, 120),
            random_int(150, 230),
            255,
            random_int(60, 95)
        );
        imagesetthickness($img, random_int(1, 2));
        imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $line);
    }
    imagesetthickness($img, 1);

    // Noise dots.
    $dot = imagecolorallocatealpha($img, 120, 200, 255, random_int(80, 110));
    for ($i = 0; $i < 45; $i++) {
        imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $dot);
    }

    // The characters, each one tilted a little differently.
    $font  = captcha_font_path();
    $ink   = imagecolorallocate($img, 127, 212, 255);     // #7fd4ff
    $x     = 20;

    for ($i = 0; $i < strlen($code); $i++) {
        imagettftext(
            $img,
            random_int(24, 29),                            // point size
            random_int(-20, 20),                           // tilt in degrees
            $x,
            random_int(42, 50),                            // baseline
            $ink,
            $font,
            $code[$i]
        );
        $x += 31;
    }

    ob_start();
    imagepng($img);
    imagedestroy($img);

    return (string) ob_get_clean();
}

/** The SVG fallback — used only when GD or a TrueType font is missing. */
function captcha_svg(string $code): string
{
    $w = 220;
    $h = 60;

    $svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
    $svg .= '<rect width="' . $w . '" height="' . $h . '" fill="#0b1b2c"/>';

    // Noise lines.
    for ($i = 0; $i < 7; $i++) {
        $svg .= '<line x1="' . random_int(0, $w) . '" y1="' . random_int(0, $h) . '" '
              . 'x2="' . random_int(0, $w) . '" y2="' . random_int(0, $h) . '" '
              . 'stroke="rgba(' . random_int(60, 120) . ',' . random_int(150, 230) . ',255,0.55)" '
              . 'stroke-width="' . random_int(1, 2) . '"/>';
    }

    // Noise dots.
    for ($i = 0; $i < 45; $i++) {
        $svg .= '<circle cx="' . random_int(0, $w) . '" cy="' . random_int(0, $h) . '" r="1" '
              . 'fill="rgba(120,200,255,0.35)"/>';
    }

    // The characters, each one tilted a little differently.
    $x = 22;
    for ($i = 0; $i < strlen($code); $i++) {
        $angle = random_int(-22, 22);
        $y     = random_int(38, 46);
        $size  = random_int(24, 30);
        $svg  .= '<text x="' . $x . '" y="' . $y . '" '
               . 'transform="rotate(' . $angle . ' ' . $x . ' ' . $y . ')" '
               . 'font-family="Georgia, serif" font-size="' . $size . '" font-weight="700" '
               . 'fill="#7fd4ff" letter-spacing="1">' . htmlspecialchars($code[$i]) . '</text>';
        $x += 31;
    }

    $svg .= '</svg>';

    return $svg;
}
