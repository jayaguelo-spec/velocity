<?php
/**
 * config.sample.php — the SHAPE of the real config file.
 *
 * This file IS committed (it contains fake values only).
 * The real file is copied to a folder OUTSIDE the web root:
 *
 *     C:\xampp\velocity_config\config.php
 *
 * Protection 11: database, SMTP, CAPTCHA and encryption secrets
 * never live inside htdocs and never reach Git.
 */

return [
    'app' => [
        'name'      => 'Velocity Rides Bike Rental System',
        'timezone'  => 'Asia/Manila',
        'base_url'  => 'http://localhost/Velocity%20Rides%20(Bike%20Rental%20System)',

        // ---- Seed (handout section 2.2) -------------------------
        // D2 = last digit of student number, D1 = second-to-last.
        // Example: 2023-00147 -> D1 = 4, D2 = 7
        'seed_d1'   => 0,
        'seed_d2'   => 0,

        // 32 raw bytes, base64 encoded. Generate with:
        //   php -r "echo base64_encode(random_bytes(32));"
        'app_key'   => 'CHANGE_ME_WITH_base64_of_32_random_bytes',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'name' => 'bikerental_db',
        'user' => 'root',
        'pass' => '',
    ],

    // Section 6.4 — PHPMailer / SMTP account.
    // Gmail needs 2-Step Verification + an App Password.
    'smtp' => [
        'enabled'    => false,
        'host'       => 'smtp.gmail.com',
        'port'       => 587,
        'secure'     => 'tls',
        'user'       => 'your.address@gmail.com',
        'pass'       => 'your-app-password',
        'from'       => 'your.address@gmail.com',
        'from_name'  => 'Velocity Rides Security',
    ],

    // Section 7 — 'image' (own PHP GD captcha) or 'recaptcha'
    'captcha' => [
        'provider'         => 'image',
        'recaptcha_site'   => '',
        'recaptcha_secret' => '',
    ],
];
