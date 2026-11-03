<?php
/**
 * php/config_loader.php
 *
 * Loads the real config file from OUTSIDE the web root (protection 11).
 * Falls back to the project folder only if the outside file is missing,
 * so a fresh clone still boots (it will simply use the sample values).
 */

function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    // dirname(__DIR__, 2) = C:\xampp   (two levels above the project folder)
    $outside = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'velocity_config' . DIRECTORY_SEPARATOR . 'config.php';
    $inside  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';

    if (is_file($outside)) {
        $config = require $outside;
    } elseif (is_file($inside)) {
        // Development fallback only — this path is listed in .gitignore.
        $config = require $inside;
    } else {
        $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.sample.php';
    }

    date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Manila');

    return $config;
}
