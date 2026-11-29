<?php
/**
 * php/monitor_data.php — the numbers behind the monitoring dashboard (§13.2).
 *
 * Shared by dashboard.php (first paint) and api/dashboard_data.php (the
 * 60-second auto-refresh), so both always show the same figures.
 *
 * Rules kept here on purpose:
 *   - every query is a prepared statement (protection 1);
 *   - nothing in this file writes, updates or deletes (protection 9);
 *   - the only inputs are the dashboard's own filter values, and they are
 *     bound as parameters, never pasted into the SQL (protection 1).
 */

/**
 * Clean the dashboard filters that came from the URL.
 *
 * Dates are only accepted in the exact Y-m-d shape; anything else is dropped
 * so a bad value can never reach the query.
 *
 * @param  array<string, mixed> $get  Usually $_GET.
 * @return array<string, string>
 */
function dashboard_filters(array $get): array
{
    $filters = ['from' => '', 'to' => '', 'event' => '', 'username' => '', 'ip' => ''];

    foreach (['from', 'to'] as $key) {
        $value = trim((string) ($get[$key] ?? ''));
        $date  = DateTime::createFromFormat('Y-m-d', $value);
        if ($value !== '' && $date !== false) {
            $filters[$key] = $value;
        }
    }

    foreach (['event', 'username', 'ip'] as $key) {
        $filters[$key] = mb_substr(trim((string) ($get[$key] ?? '')), 0, 100);
    }

    return $filters;
}

/**
 * The event types that actually exist in the log, for the filter dropdown.
 *
 * @return string[]
 */
function dashboard_event_types(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT DISTINCT event_type FROM activity_log ORDER BY event_type');
    $stmt->execute();

    return array_map(static fn (array $row): string => (string) $row['event_type'], $stmt->fetchAll());
}

/**
 * §13.2 item 1 — today's summary cards.
 *
 * "Locked now" and "blocked now" are read from the live tables instead of the
 * log, because they describe the present state, not a past event.
 *
 * @return array<string, int>
 */
function dashboard_summary(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        "SELECT
            COALESCE(SUM(event_type = 'LOGIN_SUCCESS'), 0)    AS login_success,
            COALESCE(SUM(event_type = 'LOGIN_FAILED'), 0)     AS login_failed,
            COALESCE(SUM(event_type = 'OTP_SENT'), 0)         AS otp_sent,
            COALESCE(SUM(event_type = 'OTP_FAILED'), 0)       AS otp_failed,
            COALESCE(SUM(event_type = 'ALERT_EMAIL_SENT'), 0) AS alerts_sent
         FROM activity_log
         WHERE DATE(created_at) = CURDATE()"
    );
    $stmt->execute();
    $row = $stmt->fetch() ?: [];

    $summary = [
        'login_success' => (int) ($row['login_success'] ?? 0),
        'login_failed'  => (int) ($row['login_failed'] ?? 0),
        'otp_sent'      => (int) ($row['otp_sent'] ?? 0),
        'otp_failed'    => (int) ($row['otp_failed'] ?? 0),
        'alerts_sent'   => (int) ($row['alerts_sent'] ?? 0),
    ];

    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()');
    $stmt->execute();
    $summary['locked_now'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM ip_blocks WHERE blocked_until > NOW()');
    $stmt->execute();
    $summary['blocked_now'] = (int) $stmt->fetchColumn();

    return $summary;
}

/**
 * §13.2 item 2 — failed log-ins for each of the last 24 hours.
 *
 * The log only stores rows where something happened, so the empty hours are
 * filled in here. Each entry carries a "level" from 0 to 10 that the
 * stylesheet turns into a bar height (no inline styles, per §15).
 *
 * @return array<int, array{hour: string, label: string, count: int, level: int}>
 */
function dashboard_hourly(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H') AS bucket, COUNT(*) AS total
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED'
           AND created_at >= (NOW() - INTERVAL 23 HOUR)
         GROUP BY bucket"
    );
    $stmt->execute();

    $counts = [];
    foreach ($stmt->fetchAll() as $row) {
        $counts[(string) $row['bucket']] = (int) $row['total'];
    }

    $peak  = max(1, $counts === [] ? 1 : max($counts));
    $now   = new DateTimeImmutable('now');
    $hours = [];

    for ($back = 23; $back >= 0; $back--) {
        $moment = $now->modify('-' . $back . ' hours');
        $bucket = $moment->format('Y-m-d H');
        $count  = $counts[$bucket] ?? 0;

        $hours[] = [
            'hour'  => $moment->format('H:00'),
            'label' => $moment->format('ga'),
            'count' => $count,
            'level' => (int) round(($count / $peak) * 10),
        ];
    }

    return $hours;
}

/**
 * §13.2 item 3 — the five IP addresses with the most failures in 24 hours,
 * with the number of different usernames they tried and whether they are
 * blocked right now.
 *
 * @return array<int, array{ip_address: string, failures: int, usernames: int, blocked: bool}>
 */
function dashboard_top_ips(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        "SELECT a.ip_address,
                COUNT(*)                       AS failures,
                COUNT(DISTINCT a.username_typed) AS usernames,
                MAX(CASE WHEN b.blocked_until > NOW() THEN 1 ELSE 0 END) AS blocked
         FROM activity_log a
         LEFT JOIN ip_blocks b ON b.ip_address = a.ip_address
         WHERE a.event_type = 'LOGIN_FAILED'
           AND a.created_at >= (NOW() - INTERVAL 24 HOUR)
           AND a.ip_address IS NOT NULL
         GROUP BY a.ip_address
         ORDER BY failures DESC, a.ip_address ASC
         LIMIT 5"
    );
    $stmt->execute();

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            'ip_address' => (string) $row['ip_address'],
            'failures'   => (int) $row['failures'],
            'usernames'  => (int) $row['usernames'],
            'blocked'    => (int) $row['blocked'] === 1,
        ];
    }

    return $rows;
}

/**
 * §13.2 item 4 — the findings written by scripts/monitor.php.
 *
 * @return array<int, array<string, mixed>>
 */
function dashboard_flags(PDO $pdo, int $limit = 12): array
{
    $stmt = $pdo->prepare(
        'SELECT pattern, severity, target, message, flag_date, created_at
         FROM security_flags
         ORDER BY created_at DESC, id DESC
         LIMIT ?'
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * §13.2 item 5 — the latest 50 events, narrowed by the dashboard filters.
 *
 * @param  array<string, string> $filters  Output of dashboard_filters().
 * @return array<int, array<string, mixed>>
 */
function dashboard_events(PDO $pdo, array $filters, int $limit = 50): array
{
    $sql    = 'SELECT id, event_type, username_typed, user_ref, ip_address, user_agent, details, created_at
               FROM activity_log
               WHERE 1 = 1';
    $params = [];

    if ($filters['from'] !== '') {
        $sql .= ' AND created_at >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        $sql .= ' AND created_at <= ?';
        $params[] = $filters['to'] . ' 23:59:59';
    }
    if ($filters['event'] !== '') {
        $sql .= ' AND event_type = ?';
        $params[] = $filters['event'];
    }
    if ($filters['username'] !== '') {
        $sql .= ' AND username_typed LIKE ?';
        $params[] = '%' . $filters['username'] . '%';
    }
    if ($filters['ip'] !== '') {
        $sql .= ' AND ip_address LIKE ?';
        $params[] = '%' . $filters['ip'] . '%';
    }

    $sql .= ' ORDER BY id DESC LIMIT ?';

    $stmt = $pdo->prepare($sql);
    $position = 1;
    foreach ($params as $value) {
        $stmt->bindValue($position++, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue($position, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Everything the dashboard and its JSON endpoint need, in one call.
 *
 * @param  array<string, string> $filters
 * @return array<string, mixed>
 */
function dashboard_payload(PDO $pdo, array $filters): array
{
    return [
        'generated_at' => date('g:i:s A'),
        'summary'      => dashboard_summary($pdo),
        'hourly'       => dashboard_hourly($pdo),
        'top_ips'      => dashboard_top_ips($pdo),
        'flags'        => dashboard_flags($pdo),
        'events'       => dashboard_events($pdo, $filters),
    ];
}
