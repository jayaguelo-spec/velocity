<?php
/**
 * php/db.php — one PDO connection, one place.
 *
 * - Credentials come from the config file outside the web root.
 * - Every query in this project uses prepared statements (protection 1).
 * - On first run it creates the database and installs the schema files
 *   (base tables, the section 4 migration, then the security tables).
 */

require_once __DIR__ . '/config_loader.php';

$CONFIG = app_config();
$DB     = $CONFIG['db'];

if (!preg_match('/^[A-Za-z0-9_]+$/', $DB['name'])) {
    // The database name comes from our own config, but never trust a string
    // that ends up in a query, not even our own.
    http_response_code(500);
    exit('Configuration error.');
}

try {
    $dsn = 'mysql:host=' . $DB['host'] . ';charset=utf8mb4';

    $pdo = new PDO($dsn, $DB['user'], $DB['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $exists = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
    $exists->execute([$DB['name']]);

    $freshInstall = ($exists->fetch() === false);

    if ($freshInstall) {
        $pdo->exec('CREATE DATABASE `' . $DB['name'] . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    }

    $pdo = new PDO(
        'mysql:host=' . $DB['host'] . ';dbname=' . $DB['name'] . ';charset=utf8mb4',
        $DB['user'],
        $DB['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    // Base tables (bikes, rentals, users) — only on a fresh install.
    $baseSchema = dirname(__DIR__) . '/database/schema.sql';
    if ($freshInstall && is_file($baseSchema)) {
        $pdo->exec(file_get_contents($baseSchema));
    }

    // Section 4 migration — id_number, username, role, licence and the rest.
    // One-time ADD COLUMN statements, so a fresh install must run it before
    // any page tries to read those columns. Existing databases skip it.
    $migration = dirname(__DIR__) . '/database/migrate_cp2.sql';
    if ($freshInstall && is_file($migration)) {
        $pdo->exec(file_get_contents($migration));
    }

    // Security tables — CREATE TABLE IF NOT EXISTS, safe to run every boot.
    $secSchema = dirname(__DIR__) . '/database/security_schema.sql';
    if (is_file($secSchema)) {
        $pdo->exec(file_get_contents($secSchema));
    }
} catch (PDOException $e) {
    // Protection 10: the visitor never sees a database error.
    error_log('[DB] ' . $e->getMessage());

    $logDir = APP_LOG_DIR;
    if (is_dir($logDir) && is_writable($logDir)) {
        file_put_contents(
            $logDir . DIRECTORY_SEPARATOR . 'errors.log',
            '[' . date('Y-m-d H:i:s') . '] [DB] ' . $e->getMessage() . PHP_EOL,
            FILE_APPEND
        );
    }

    http_response_code(503);
    exit('The system is temporarily unavailable. Please try again later.');
}
