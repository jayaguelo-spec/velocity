<?php
/**
 * php/config_loader.php
 *
 * Loads the real config file from OUTSIDE the web root (protection 11).
 * Falls back to the project folder only if the outside file is missing,
 * so a fresh clone still boots (it will simply use the sample values).
 */

/** The project folder itself, and the private folders above htdocs. */
define('APP_ROOT', dirname(__DIR__));
define('APP_PRIVATE_DIR', dirname(APP_ROOT, 2) . DIRECTORY_SEPARATOR . 'velocity_config');
define('APP_LOG_DIR', dirname(APP_ROOT, 2) . DIRECTORY_SEPARATOR . 'velocity_logs');

function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $outside = APP_PRIVATE_DIR . DIRECTORY_SEPARATOR . 'config.php';
    $inside  = APP_ROOT . DIRECTORY_SEPARATOR . 'config.php';

    if (is_file($outside)) {
        $config = require $outside;
    } elseif (is_file($inside)) {
        // Development fallback only — this path is listed in .gitignore.
        $config = require $inside;
    } else {
        $config = require APP_ROOT . DIRECTORY_SEPARATOR . 'config.sample.php';
    }

    date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Manila');

    return $config;
}
