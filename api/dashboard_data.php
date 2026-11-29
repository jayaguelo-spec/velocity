<?php
/**
 * api/dashboard_data.php — the JSON feed behind the §13.3 auto-refresh.
 *
 * It serves exactly the same figures as dashboard.php, so a refresh can never
 * show different numbers than a page reload. An admin session is required:
 * anybody else gets HTTP 403 and no data at all.
 *
 * The check is written out here instead of calling require_admin() because
 * require_admin() prints an HTML message and logs ADMIN_ACCESS_DENIED on
 * every poll; this endpoint must stay silent and empty.
 */

/* The 60-second poll is not the user doing anything, so it must not push the
   idle clock forward — otherwise the dashboard would never time out (§8.4). */
define('SKIP_IDLE_REFRESH', true);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/monitor_data.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!is_logged_in() || !is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$filters = dashboard_filters($_GET);

echo json_encode(dashboard_payload($pdo, $filters), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
