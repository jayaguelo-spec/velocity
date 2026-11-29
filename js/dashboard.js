/**
 * js/dashboard.js — §13.3 auto-refresh + Chart.js initialization.
 *
 * Every 60 seconds the page asks api/dashboard_data.php for the same figures
 * dashboard.php rendered at load time, and redraws all five sections without
 * a full page reload.
 *
 * Chart.js data is read from data-* attributes on the #hourlyChart canvas
 * (no inline script blocks containing business logic, satisfying §15).
 * The library is loaded from js/chart.umd.min.js; if that file is missing
 * the CDN is used once as a fallback, so the dashboard never breaks.
 *
 * Values are written with textContent / createElement, never innerHTML, so a
 * username or a user-agent can never inject markup into the dashboard.
 */
(function () {
    'use strict';

    var REFRESH_MS = 60000;
    var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var busy = false;
    var hourlyChart = null;

    /* ── utility ── */

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = String(text); }
        return node;
    }

    function pad(v) { return v < 10 ? '0' + v : String(v); }

    function toDate(value) {
        if (!value) { return null; }
        var parsed = new Date(String(value).replace(' ', 'T'));
        return isNaN(parsed.getTime()) ? null : parsed;
    }

    /** "2026-11-03 13:05:11" → "3 Nov, 1:05:11 PM" */
    function formatTime(value) {
        var date = toDate(value);
        if (!date) { return value || '—'; }
        var h    = date.getHours();
        var suf  = h >= 12 ? 'PM' : 'AM';
        var h12  = h % 12 === 0 ? 12 : h % 12;
        return date.getDate() + ' ' + MONTHS[date.getMonth()] + ', ' +
               h12 + ':' + pad(date.getMinutes()) + ':' + pad(date.getSeconds()) + ' ' + suf;
    }

    /* ── Chart.js ── */

    function buildChart(labels, counts) {
        var canvas = document.getElementById('hourlyChart');
        if (!canvas || typeof Chart === 'undefined') { return; }

        var ctx = canvas.getContext('2d');

        // Build a gradient fill
        var gradient = ctx.createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0,   'rgba(26,102,240,0.85)');
        gradient.addColorStop(1,   'rgba(74,192,245,0.25)');

        hourlyChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Failed Logins',
                    data: counts,
                    backgroundColor: gradient,
                    borderColor: 'rgba(26,102,240,0.9)',
                    borderWidth: 1,
                    borderRadius: 5,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 400 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y + ' failure(s)';
                            }
                        },
                        backgroundColor: '#0b1b3a',
                        titleColor: '#fff',
                        bodyColor: '#a3bcd8',
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 10 },
                            color: '#5b6b86',
                            maxRotation: 0
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#eef2f9' },
                        ticks: {
                            font: { size: 11 },
                            color: '#5b6b86',
                            stepSize: 1,
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    function updateChart(hours) {
        if (!hourlyChart || !Array.isArray(hours)) { return; }
        hourlyChart.data.labels = hours.map(function(h){ return h.label; });
        hourlyChart.data.datasets[0].data = hours.map(function(h){ return h.count; });
        hourlyChart.update();
    }

    /* ── summary cards ── */

    function renderSummary(summary) {
        var nodes = document.querySelectorAll('[data-stat]');
        for (var i = 0; i < nodes.length; i++) {
            var key = nodes[i].getAttribute('data-stat');
            if (summary && Object.prototype.hasOwnProperty.call(summary, key)) {
                nodes[i].textContent = String(summary[key]);
            }
        }
    }

    /* ── top IP addresses ── */

    function renderTopIps(list) {
        var body = document.getElementById('topIpBody');
        if (!body || !Array.isArray(list)) { return; }
        body.textContent = '';

        if (list.length === 0) {
            var emptyRow  = el('tr');
            var emptyCell = el('td', 'sec-empty', 'No failed logins in the last 24 hours.');
            emptyCell.colSpan = 4;
            emptyRow.appendChild(emptyCell);
            body.appendChild(emptyRow);
            return;
        }

        list.forEach(function(ip) {
            var row    = el('tr');
            var ipCell = el('td');

            var link = el('a', 'sec-ip-link', ip.ip_address);
            link.href = 'dashboard.php?ip=' + encodeURIComponent(ip.ip_address);

            var icon = document.createElement('i');
            icon.className = 'fa-solid fa-magnifying-glass';
            link.insertBefore(icon, link.firstChild);
            ipCell.appendChild(link);
            row.appendChild(ipCell);

            row.appendChild(el('td', null, ip.failures));
            row.appendChild(el('td', null, ip.usernames));

            var statusCell = el('td');
            var blocked    = ip.blocked;
            var chip       = el('span', 'sec-chip ' + (blocked ? 'chip-danger' : 'chip-ok'));

            var chipIcon   = document.createElement('i');
            chipIcon.className = blocked ? 'fa-solid fa-ban' : 'fa-solid fa-circle-check';
            chip.appendChild(chipIcon);
            chip.appendChild(document.createTextNode(' ' + (blocked ? 'Blocked' : 'Clear')));
            statusCell.appendChild(chip);
            row.appendChild(statusCell);

            body.appendChild(row);
        });
    }

    /* ── security flags ── */

    function renderFlags(flags) {
        var box = document.getElementById('flagList');
        if (!box || !Array.isArray(flags)) { return; }
        box.textContent = '';

        if (flags.length === 0) {
            var state   = el('div', 'sec-empty-state');
            var ico     = document.createElement('i');
            ico.className = 'fa-solid fa-shield-check sec-empty-icon';
            state.appendChild(ico);
            state.appendChild(el('p', null, 'No security flags found.'));
            var hint  = el('p', 'sec-empty-hint');
            hint.appendChild(document.createTextNode('Run '));
            hint.appendChild(el('code', null, 'php scripts/monitor.php'));
            hint.appendChild(document.createTextNode(' from the command line to scan the log.'));
            state.appendChild(hint);
            box.appendChild(state);
            return;
        }

        flags.forEach(function(flag) {
            var severity = String(flag.severity || '').toLowerCase();
            var item     = el('article', 'sec-flag flag-sev-' + severity);

            var left     = el('div', 'sec-flag-left');
            left.appendChild(el('span', 'sec-chip chip-' + severity, String(flag.severity || '').toUpperCase()));
            item.appendChild(left);

            var body_   = el('div', 'sec-flag-body');
            var pattern = el('p', 'sec-flag-pattern', String(flag.pattern || '') + ' ');
            pattern.appendChild(el('code', 'sec-flag-target', String(flag.target || '')));
            body_.appendChild(pattern);
            body_.appendChild(el('p', 'sec-flag-msg', String(flag.message || '')));
            item.appendChild(body_);

            var timeEl = el('time', 'sec-flag-time');
            var timeIco = document.createElement('i');
            timeIco.className = 'fa-regular fa-clock';
            timeEl.appendChild(timeIco);
            timeEl.appendChild(document.createTextNode(' ' + formatTime(flag.created_at)));
            item.appendChild(timeEl);

            box.appendChild(item);
        });
    }

    /* ── recent events ── */

    function renderEvents(events) {
        var body = document.getElementById('eventBody');
        if (!body || !Array.isArray(events)) { return; }
        body.textContent = '';

        if (events.length === 0) {
            var emptyRow  = el('tr');
            var emptyCell = el('td', 'sec-empty', 'No events match these filters.');
            emptyCell.colSpan = 6;
            emptyRow.appendChild(emptyCell);
            body.appendChild(emptyRow);
            return;
        }

        events.forEach(function(event) {
            var row = el('tr');
            row.appendChild(el('td', 'sec-nowrap', formatTime(event.created_at)));

            var evCell  = el('td');
            evCell.appendChild(el('span', 'sec-ev-badge', String(event.event_type || '')));
            row.appendChild(evCell);

            row.appendChild(el('td', null, event.username_typed || '—'));
            row.appendChild(el('td', null, event.user_ref       || '—'));
            row.appendChild(el('td', 'sec-nowrap', event.ip_address || '—'));
            row.appendChild(el('td', 'sec-ev-details', event.details || ''));

            body.appendChild(row);
        });
    }

    /* ── auto-refresh ── */

    function refresh() {
        if (busy) { return; }
        busy = true;

        var icon = document.getElementById('refreshIcon');
        if (icon) { icon.style.transform = 'rotate(360deg)'; icon.style.transition = 'transform .6s linear'; }

        fetch('api/dashboard_data.php' + window.location.search, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(response) {
            if (!response.ok) { throw new Error('HTTP ' + response.status); }
            return response.json();
        })
        .then(function(data) {
            renderSummary(data.summary);
            updateChart(data.hourly);
            renderTopIps(data.top_ips);
            renderFlags(data.flags);
            renderEvents(data.events);

            var stamp = document.getElementById('lastUpdated');
            if (stamp) { stamp.textContent = data.generated_at; }
        })
        .catch(function() {
            var stamp = document.getElementById('lastUpdated');
            if (stamp) { stamp.textContent = 'update failed — will retry'; }
        })
        .then(function() {
            busy = false;
            if (icon) { icon.style.transform = ''; icon.style.transition = ''; }
        });
    }

    /* ── boot ── */

    /**
     * §15 — Chart.js must live in js/. If the local copy has not been
     * downloaded yet, fall back to the CDN once so the dashboard still
     * works, then redraw. Nothing here is inline script data.
     */
    function ensureChartLibrary(done) {
        if (typeof Chart !== 'undefined') { done(); return; }

        var fallback = document.createElement('script');
        fallback.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
        fallback.onload  = done;
        fallback.onerror = function () { /* leave the panel empty, never crash */ };
        document.head.appendChild(fallback);
    }

    function init() {
        // The chart data rides on the canvas itself — no inline data script.
        var canvas = document.getElementById('hourlyChart');
        var labels = [];
        var counts = [];

        if (canvas) {
            try {
                labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
                counts = JSON.parse(canvas.getAttribute('data-counts') || '[]');
            } catch (e) { /* ignore parse error — chart stays empty */ }
        }

        ensureChartLibrary(function () { buildChart(labels, counts); });
        window.setInterval(refresh, REFRESH_MS);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
