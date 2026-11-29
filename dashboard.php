<?php
/**
 * dashboard.php — the Security Monitoring Dashboard required by §13.
 *
 * §13.1  only an admin ever reaches the code below. require_admin() sends a
 *        visitor to the log-in page, refuses (and logs) a normal user, and
 *        every successful open writes ADMIN_VIEWED_DASHBOARD.
 * §13.2  the five required blocks: summary cards, 24-hour failure chart,
 *        top IP addresses, monitoring-script flags, recent events.
 * §13.3  read-only — there is not one form here that edits or deletes
 *        anything, and the figures refresh themselves from a JSON endpoint.
 *
 * The data comes from php/monitor_data.php so the first paint and the
 * auto-refresh can never disagree.
 */

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/monitor_data.php';

require_login();
require_admin($pdo);

$me = $_SESSION['user'] ?? [];

log_event(
    $pdo,
    'ADMIN_VIEWED_DASHBOARD',
    $me['username'] ?? null,
    $me['id_number'] ?? null,
    'Security monitoring dashboard opened'
);

$filters = dashboard_filters($_GET);
$data    = dashboard_payload($pdo, $filters);
$summary = $data['summary'];
$eventTypes = dashboard_event_types($pdo);

// The five names in §13.2 item 1, in the order the handout lists them.
$cards = [
    ['key' => 'login_success', 'label' => 'Successful Logins', 'tone' => 'ok',     'icon' => 'fa-circle-check'],
    ['key' => 'login_failed',  'label' => 'Failed Logins',      'tone' => 'warn',   'icon' => 'fa-triangle-exclamation'],
    ['key' => 'locked_now',    'label' => 'Accounts Locked',    'tone' => 'danger', 'icon' => 'fa-lock'],
    ['key' => 'blocked_now',   'label' => 'IPs Blocked',        'tone' => 'danger', 'icon' => 'fa-ban'],
    ['key' => 'otp_sent',      'label' => 'OTPs Sent',          'tone' => 'info',   'icon' => 'fa-envelope-circle-check'],
    ['key' => 'otp_failed',    'label' => 'OTP Failures',       'tone' => 'warn',   'icon' => 'fa-shield-halved'],
    ['key' => 'alerts_sent',   'label' => 'Alert Emails Sent',  'tone' => 'info',   'icon' => 'fa-bell'],
];

$hasFilter = $filters['from'] !== '' || $filters['to'] !== '' || $filters['event'] !== ''
          || $filters['username'] !== '' || $filters['ip'] !== '';

// Build Chart.js data arrays for the hourly chart (PHP → JS, no inline styles)
$chartLabels = [];
$chartCounts = [];
foreach ($data['hourly'] as $hour) {
    $chartLabels[] = $hour['label'];
    $chartCounts[] = (int) $hour['count'];
}
$chartLabelsJson = json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP);
$chartCountsJson = json_encode($chartCounts, JSON_HEX_TAG | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Security Monitoring | Velocity Vibe</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/logout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo idle_meta(); /* section 8.4 */ ?>
</head>
<body class="sec-body">

<!-- §3.1 — the approved system name sits ABOVE the header -->
<div class="site-name-bar"><?php echo e($CONFIG['app']['name']); ?></div>

<div class="sec-layout">

    <!-- ══════════════════════════════════════════
         SIDEBAR NAVIGATION
    ══════════════════════════════════════════ -->
    <aside class="sec-sidebar">
        <div class="sec-brand">
            <!-- Velocity Vibe V logo (SVG inline — same as login page) -->
            <svg class="sec-brand-logo" viewBox="0 0 60 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M5 5 L20 42 L30 20 L40 42 L55 5" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
            </svg>
            <span class="sec-brand-name">Velocity<strong>Vibe</strong></span>
        </div>
        <p class="sec-brand-tag">Security Operations Centre</p>

        <nav class="sec-nav">
            <a href="dashboard.php" class="sec-nav-link is-active">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Security Dashboard</span>
            </a>
            <a href="admin.php" class="sec-nav-link">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Fleet &amp; Bookings</span>
            </a>
            <a href="index.php" class="sec-nav-link">
                <i class="fa-solid fa-house"></i>
                <span>Customer Site</span>
            </a>
        </nav>

        <div class="sec-sidebar-foot">
            <div class="sec-admin-info">
                <i class="fa-solid fa-user-shield sec-admin-icon"></i>
                <div>
                    <p class="sec-admin-name"><?php echo e((string) ($me['username'] ?? 'Admin')); ?></p>
                    <p class="sec-admin-role">Administrator</p>
                </div>
            </div>
            <a href="logout.php" class="sec-logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                Log Out
            </a>
        </div>
    </aside>

    <!-- ══════════════════════════════════════════
         MAIN CONTENT AREA
    ══════════════════════════════════════════ -->
    <main class="sec-main">

        <!-- Page header -->
        <div class="sec-topbar">
            <div class="sec-topbar-left">
                <h1 class="sec-page-title">
                    <i class="fa-solid fa-shield-halved"></i>
                    Security Monitoring Dashboard
                </h1>
                <p class="sec-page-sub"><?php echo e(date('l, j F Y')); ?> &middot; IT 107 Section 13</p>
            </div>
            <div class="sec-topbar-right">
                <div class="sec-refresh-info">
                    <i class="fa-solid fa-rotate sec-refresh-icon" id="refreshIcon"></i>
                    <div>
                        <p class="sec-refresh-label">Last updated</p>
                        <p class="sec-refresh-time" id="lastUpdated"><?php echo e($data['generated_at']); ?></p>
                    </div>
                </div>
                <span class="sec-auto-badge">
                    <i class="fa-solid fa-circle-dot sec-pulse-dot"></i>
                    Auto-refresh 60s
                </span>
            </div>
        </div>

        <!-- ═══════════════════════════════════════
             §13.2 ITEM 1 — TODAY'S SUMMARY CARDS
        ═══════════════════════════════════════ -->
        <section class="sec-cards" aria-label="Today's security summary">
            <?php foreach ($cards as $card): ?>
            <article class="sec-card tone-<?php echo e($card['tone']); ?>">
                <div class="sec-card-icon-wrap tone-bg-<?php echo e($card['tone']); ?>">
                    <i class="fa-solid <?php echo e($card['icon']); ?>"></i>
                </div>
                <div class="sec-card-body">
                    <span class="sec-card-label"><?php echo e($card['label']); ?></span>
                    <span class="sec-card-value" data-stat="<?php echo e($card['key']); ?>">
                        <?php echo (int) $summary[$card['key']]; ?>
                    </span>
                </div>
            </article>
            <?php endforeach; ?>
        </section>

        <!-- ═══════════════════════════════════════
             §13.2 ITEM 2 — FAILED LOGINS PER HOUR (Chart.js)
             §13.2 ITEM 3 — TOP 5 IP ADDRESSES
        ═══════════════════════════════════════ -->
        <div class="sec-row">

            <!-- Failed Logins Chart -->
            <section class="sec-panel sec-panel-chart">
                <div class="sec-panel-head">
                    <h2><i class="fa-solid fa-chart-column"></i> Failed Logins Per Hour</h2>
                    <span class="sec-panel-sub">Last 24 hours</span>
                </div>
                <div class="sec-chart-wrap">
                    <!-- §15 — the chart data travels on the canvas itself, so the
                         page needs no inline <script> block at all. -->
                    <canvas id="hourlyChart"
                            aria-label="Failed logins per hour bar chart"
                            data-labels="<?php echo e($chartLabelsJson); ?>"
                            data-counts="<?php echo e($chartCountsJson); ?>"></canvas>
                </div>
                <p class="sec-note">Each bar represents one hour. Hover a bar for the exact count.</p>
            </section>

            <!-- Top 5 IP Addresses -->
            <section class="sec-panel">
                <div class="sec-panel-head">
                    <h2><i class="fa-solid fa-network-wired"></i> Top IP Addresses</h2>
                    <span class="sec-panel-sub">Last 24 hours &middot; by failures</span>
                </div>
                <div class="sec-table-wrap">
                    <table class="sec-table">
                        <thead>
                            <tr>
                                <th scope="col">IP Address</th>
                                <th scope="col">Failures</th>
                                <th scope="col">Usernames</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody id="topIpBody">
                            <?php if ($data['top_ips'] === []): ?>
                                <tr><td colspan="4" class="sec-empty">No failed logins in the last 24 hours.</td></tr>
                            <?php else: ?>
                                <?php foreach ($data['top_ips'] as $ip): ?>
                                <tr>
                                    <td><a href="dashboard.php?ip=<?php echo urlencode($ip['ip_address']); ?>" class="sec-ip-link"><i class="fa-solid fa-magnifying-glass"></i> <?php echo e($ip['ip_address']); ?></a></td>
                                    <td><strong><?php echo (int) $ip['failures']; ?></strong></td>
                                    <td><?php echo (int) $ip['usernames']; ?></td>
                                    <td>
                                        <?php if ($ip['blocked']): ?>
                                            <span class="sec-chip chip-danger"><i class="fa-solid fa-ban"></i> Blocked</span>
                                        <?php else: ?>
                                            <span class="sec-chip chip-ok"><i class="fa-solid fa-circle-check"></i> Clear</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="sec-note">Click an IP to filter events by that address below.</p>
            </section>

        </div>

        <!-- ═══════════════════════════════════════
             §13.2 ITEM 4 — SECURITY FLAGS
        ═══════════════════════════════════════ -->
        <section class="sec-panel">
            <div class="sec-panel-head">
                <h2><i class="fa-solid fa-flag"></i> Security Flags</h2>
                <span class="sec-panel-sub">Generated by scripts/monitor.php</span>
            </div>
            <div class="sec-flag-list" id="flagList">
                <?php if ($data['flags'] === []): ?>
                    <div class="sec-empty-state">
                        <i class="fa-solid fa-shield-check sec-empty-icon"></i>
                        <p>No security flags found.</p>
                        <p class="sec-empty-hint">Run <code>php scripts/monitor.php</code> from the command line to scan the log.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($data['flags'] as $flag): ?>
                    <article class="sec-flag flag-sev-<?php echo strtolower(e((string) $flag['severity'])); ?>">
                        <div class="sec-flag-left">
                            <span class="sec-chip chip-<?php echo strtolower(e((string) $flag['severity'])); ?>">
                                <?php echo e((string) $flag['severity']); ?>
                            </span>
                        </div>
                        <div class="sec-flag-body">
                            <p class="sec-flag-pattern">
                                <?php echo e((string) $flag['pattern']); ?>
                                <code class="sec-flag-target"><?php echo e((string) $flag['target']); ?></code>
                            </p>
                            <p class="sec-flag-msg"><?php echo e((string) $flag['message']); ?></p>
                        </div>
                        <time class="sec-flag-time">
                            <i class="fa-regular fa-clock"></i>
                            <?php echo e(date('j M Y, g:i A', strtotime((string) $flag['created_at']))); ?>
                        </time>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- ═══════════════════════════════════════
             §13.2 ITEM 5 — RECENT SECURITY EVENTS
        ═══════════════════════════════════════ -->
        <section class="sec-panel">
            <div class="sec-panel-head">
                <h2><i class="fa-solid fa-list-ul"></i> Recent Security Events</h2>
                <span class="sec-panel-sub">Latest 50 events</span>
            </div>

            <!-- Filter bar -->
            <form method="get" action="dashboard.php" class="sec-filters" id="eventFilters">
                <label class="sec-filter-field">
                    <span>From</span>
                    <input type="date" name="from" value="<?php echo e($filters['from']); ?>">
                </label>
                <label class="sec-filter-field">
                    <span>To</span>
                    <input type="date" name="to" value="<?php echo e($filters['to']); ?>">
                </label>
                <label class="sec-filter-field">
                    <span>Event Type</span>
                    <select name="event">
                        <option value="">All events</option>
                        <?php foreach ($eventTypes as $type): ?>
                        <option value="<?php echo e($type); ?>"<?php echo $filters['event'] === $type ? ' selected' : ''; ?>>
                            <?php echo e($type); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="sec-filter-field">
                    <span>Username</span>
                    <input type="text" name="username" maxlength="100" value="<?php echo e($filters['username']); ?>" placeholder="Search…">
                </label>
                <label class="sec-filter-field">
                    <span>IP Address</span>
                    <input type="text" name="ip" maxlength="45" value="<?php echo e($filters['ip']); ?>" placeholder="e.g. 192.168…">
                </label>
                <div class="sec-filter-actions">
                    <button type="submit" class="sec-btn sec-btn-primary">
                        <i class="fa-solid fa-filter"></i> Apply
                    </button>
                    <?php if ($hasFilter): ?>
                    <a class="sec-btn sec-btn-ghost" href="dashboard.php">
                        <i class="fa-solid fa-xmark"></i> Reset
                    </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Events table -->
            <div class="sec-table-scroll">
                <table class="sec-table sec-events-table">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Event Type</th>
                            <th scope="col">Username Typed</th>
                            <th scope="col">Account (Ref)</th>
                            <th scope="col">IP Address</th>
                            <th scope="col">Details</th>
                        </tr>
                    </thead>
                    <tbody id="eventBody">
                        <?php if ($data['events'] === []): ?>
                            <tr><td colspan="6" class="sec-empty">No events match these filters.</td></tr>
                        <?php else: ?>
                            <?php foreach ($data['events'] as $event): ?>
                            <tr>
                                <td class="sec-nowrap"><?php echo e(date('j M, g:i:s A', strtotime((string) $event['created_at']))); ?></td>
                                <td><span class="sec-ev-badge"><?php echo e((string) $event['event_type']); ?></span></td>
                                <td><?php echo e((string) ($event['username_typed'] ?? '—')); ?></td>
                                <td><?php echo e((string) ($event['user_ref'] ?? '—')); ?></td>
                                <td class="sec-nowrap"><?php echo e((string) ($event['ip_address'] ?? '—')); ?></td>
                                <td class="sec-ev-details"><?php echo e((string) ($event['details'] ?? '')); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Footer note — read-only declaration -->
        <footer class="sec-footer">
            <i class="fa-solid fa-lock"></i>
            Read-only view &middot; The activity log is append-only. This dashboard has no edit, delete, or clear controls by design.
        </footer>

        <!-- §3.1 — copyright footer -->
        <p class="sec-footer-copy">
            &copy; <?php echo date('Y'); ?> <?php echo e($CONFIG['app']['owner'] ?? 'Student Name'); ?>. All rights reserved.
        </p>

    </main>
</div>

<!-- Chart.js — §13.2 item 2 / §15: the library lives in js/, never a CDN.
     js/dashboard.js falls back to the CDN at run time only if this file is absent. -->
<script src="js/chart.umd.min.js"></script>
<script src="js/dashboard.js"></script>
<script src="js/idle.js"></script>
<script src="js/logout.js"></script>
</body>
</html>
