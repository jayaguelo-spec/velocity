<?php
/**
 * php/crypto.php — AES-256 encryption for one sensitive field (protection 13).
 *
 * Encryption is reversible (openssl_decrypt with the key), so it is right for
 * data we must show again — the driver's licence number.
 * Passwords, answers and OTPs are NOT encrypted: they are hashed, because we
 * only ever compare them (see the note in handout section 12).
 *
 * Stored format: base64( IV[16 bytes] . CIPHERTEXT )
 */

require_once __DIR__ . '/config_loader.php';

function app_key_bytes(): string
{
    $raw = (string) (app_config()['app']['app_key'] ?? '');
    $key = base64_decode($raw, true);

    if ($key === false || strlen($key) < 32) {
        // A weak or missing key must never silently produce weak ciphertext.
        error_log('[CRYPTO] app_key is missing or shorter than 32 bytes.');
        http_response_code(500);
        exit('The system is temporarily unavailable. Please try again later.');
    }

    return substr($key, 0, 32);
}

function aes_encrypt(string $plain): string
{
    $iv  = random_bytes(16);                       // a fresh IV for every value
    $cipher = openssl_encrypt($plain, 'aes-256-cbc', app_key_bytes(), OPENSSL_RAW_DATA, $iv);

    return base64_encode($iv . $cipher);
}

function aes_decrypt(?string $stored): string
{
    if ($stored === null || $stored === '') {
        return '';
    }

    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) <= 16) {
        return '';
    }

    $iv     = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $plain  = openssl_decrypt($cipher, 'aes-256-cbc', app_key_bytes(), OPENSSL_RAW_DATA, $iv);

    return $plain === false ? '' : $plain;
}
