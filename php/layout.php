<?php
/**
 * php/layout.php — the shared skin of every page (handout section 3).
 *
 * Rules implemented here:
 *   3.1  the approved system name appears ABOVE the header
 *   3.2  header links follow the log-in state
 *   3.3  field name above the box, red asterisk for required,
 *        the word "optional" in red, error message under its own field
 *
 * Load it AFTER php/bootstrap.php.
 */

/** The little V mark used in the header. */
function brand_svg(): string
{
    return '<svg viewBox="0 0 46 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
         . '<defs><linearGradient id="brandGrad" x1="4" y1="2" x2="42" y2="38" gradientUnits="userSpaceOnUse">'
         . '<stop stop-color="#1b8cff"/><stop offset="1" stop-color="#8ce9ff"/></linearGradient></defs>'
         . '<path d="M5 6L18.5 33L41 5" stroke="url(#brandGrad)" stroke-width="8" '
         . 'stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * Section 3.2 — which links belong on this page.
 *
 * @param string $active one of: home, register, login, verify, privacy, dashboard
 */
function site_header(string $active = ''): void
{
    $app  = app_config()['app'];
    $home = 'index.php';

    echo '<div class="site-name-bar">' . e($app['name']) . '</div>';
    echo '<header class="site-header">';
    echo '<a class="brand" href="' . e($home) . '">' . brand_svg() . '<span>Velocity<span class="accent">Rides</span></span></a>';

    echo '<nav class="site-nav">';

    $link = function (string $href, string $label, string $key) use ($active): string {
        $class = $active === $key ? ' class="is-active"' : '';
        return '<a href="' . e($href) . '"' . $class . '>' . e($label) . '</a>';
    };

    echo $link($home, 'Home', 'home');

    if (is_logged_in()) {
        echo '<span class="sep">|</span>';
        echo $link('logout.php', 'Log-out', 'logout');
    } else {
        // Section 3.2: Log-out never appears for a visitor.
        if ($active !== 'register') {
            echo '<span class="sep">|</span>';
            echo $link('register.php', 'Register', 'register');
        }
        if ($active !== 'login') {
            echo '<span class="sep">|</span>';
            echo $link('login.php', 'Log-in', 'login');
        }
    }

    echo '</nav></header>';
}

/** Opens the document. */
function page_start(string $title, string $bodyClass = 'auth-page', bool $css = true): void
{
    echo '<!DOCTYPE html><html lang="en"><head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . '</title>';
    if ($css) {
        echo '<link rel="stylesheet" href="css/auth.css?v=' . @filemtime(__DIR__ . '/../css/auth.css') . '">';
    }
    if (is_logged_in()) {
        /* Log-out confirmation dialog (js/logout.js) */
        echo '<link rel="stylesheet" href="css/logout.css">';
    }
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">';
    echo '</head><body class="' . e($bodyClass) . '">';
}

/**
 * Closes the document: footer, then any page scripts, then the tags.
 *
 * @param string[] $scripts paths relative to the project root
 */
function page_end(array $scripts = []): void
{
    $owner = app_config()['app']['owner'] ?? 'Student Name';
    echo '<footer class="site-footer">&copy; ' . date('Y') . ' ' . e($owner) . '. All rights reserved.</footer>';

    foreach ($scripts as $src) {
        /* ?v=mtime busts the browser cache, so a fixed script (e.g. the eye
           toggle on the Change Password page) is never served from an old copy. */
        $ver = @filemtime(__DIR__ . '/../' . $src);
        echo '<script src="' . e($src) . ($ver ? '?v=' . $ver : '') . '" defer></script>';
    }

    if (is_logged_in()) {
        /* Log-out confirmation dialog; js/logout.js ignores a second load. */
        echo '<script src="js/logout.js" defer></script>';
    }

    echo '</body></html>';
}

/**
 * The Show/Hide eye — the very same control as on the log-in page, so the two
 * forms behave and look alike (js/register.js flips the input type).
 */
function password_toggle(string $targetId): string
{
    return '<button type="button" class="pass-toggle" data-toggle-for="' . e($targetId) . '"'
         . ' aria-label="Show password">'
         . '<svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
         . '<svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
         . '</button>';
}

/**
 * One labelled input, with its own error slot (sections 3.3 and 4.10).
 *
 * @param array{
 *   type?:string, value?:string, placeholder?:string, required?:bool,
 *   optional?:bool, error?:?string, hint?:string, full?:bool, attrs?:string,
 *   options?:array<string,string>, id?:string, maxlength?:int
 * } $o
 */
function form_field(string $name, string $label, array $o = []): string
{
    $type        = $o['type'] ?? 'text';
    $value       = (string) ($o['value'] ?? '');
    $placeholder = $o['placeholder'] ?? '';
    $required    = !empty($o['required']);
    $optional    = !empty($o['optional']);
    $error       = $o['error'] ?? null;
    $hint        = $o['hint'] ?? '';
    $full        = !empty($o['full']);
    $attrs       = $o['attrs'] ?? '';
    $id          = $o['id'] ?? $name;
    $extraClass  = $o['extra_class'] ?? '';
    $dataLabel   = $o['data_label'] ?? '';

    $classes = 'field' . ($full ? ' full' : '');
    $bad     = $error ? 'is-bad ' : '';
    $inputClass = trim($bad . $extraClass);

    $html  = '<div class="' . $classes . '">';
    $html .= '<label for="' . e($id) . '">' . e($label);
    if ($required) {
        $html .= '<span class="req" aria-hidden="true">*</span>';
    } elseif ($optional) {
        $html .= '<span class="opt">optional</span>';
    }
    $html .= '</label>';

    if ($type === 'textarea') {
        $html .= '<textarea id="' . e($id) . '" name="' . e($name) . '" placeholder="' . e($placeholder) . '"'
               . ($required ? ' required' : '') . ' ' . $attrs . '>' . e($value) . '</textarea>';
    } elseif ($type === 'select') {
        $html .= '<select id="' . e($id) . '" name="' . e($name) . '"' . ($required ? ' required' : '') . ' ' . $attrs . '>';
        $html .= '<option value="">Select…</option>';
        foreach (($o['options'] ?? []) as $optValue => $optLabel) {
            $sel = ((string) $optValue === $value) ? ' selected' : '';
            $html .= '<option value="' . e($optValue) . '"' . $sel . '>' . e($optLabel) . '</option>';
        }
        $html .= '</select>';
    } else {
        $input = '<input type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '"'
               . ' value="' . e($value) . '" placeholder="' . e($placeholder) . '"'
               . (!empty($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '')
               . ($dataLabel !== '' ? ' data-label="' . e($dataLabel) . '"' : '')
               . ($required ? ' required' : '')
               . ($inputClass !== '' ? ' class="' . e($inputClass) . '"' : '')
               . ' ' . $attrs . '>';

        /* A password box may carry the Show/Hide eye (option "toggle"). */
        $html .= ($type === 'password' && !empty($o['toggle']))
            ? '<div class="pass-row">' . $input . password_toggle($id) . '</div>'
            : $input;
    }

    if ($error) {
        $html .= '<div class="error" id="err_' . e($id) . '">' . e($error) . '</div>';
    }
    if ($hint !== '') {
        $html .= '<div class="hint">' . $hint . '</div>';
    }

    $html .= '</div>';

    return $html;
}

/** A red summarised banner, used only for messages that belong to no field. */
function alert_box(?string $message, string $kind = 'error'): string
{
    if (!$message) {
        return '';
    }
    return '<div class="alert alert-' . e($kind) . '">' . e($message) . '</div>';
}
