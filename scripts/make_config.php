<?php
/**
 * scripts/make_config.php — one-off helper.
 *
 * Copies config.sample.php to the real config location OUTSIDE the web root
 * and fills in a fresh 32-byte application key.
 *
 *     php scripts/make_config.php "C:\xampp\velocity_config\config.php"
 *
 * Safe to delete once the real config exists.
 */

$target = $argv[1] ?? null;

if (!$target) {
    fwrite(STDERR, "Usage: php scripts/make_config.php <absolute path to config.php>\n");
    exit(1);
}

$config = require __DIR__ . '/../config.sample.php';
$config['app']['app_key'] = base64_encode(random_bytes(32));

$dir = dirname($target);
if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
    fwrite(STDERR, "Cannot create $dir\n");
    exit(1);
}

$body = "<?php\n"
      . "/**\n"
      . " * Real secrets — outside the web root and listed in .gitignore.\n"
      . " * Never copy this file into the project folder and never commit it.\n"
      . " */\n\n"
      . "return " . var_export($config, true) . ";\n";

file_put_contents($target, $body);
echo "written: $target\n";
