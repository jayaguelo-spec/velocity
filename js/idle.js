/* ---------------------------------------------------------------
   js/idle.js — section 8.4, the visible half of protection 6.

   The server (php/bootstrap.php) owns the rule: after the seeded idle
   seconds it destroys the session and sends the user to
   login.php?timeout=1. This file only warns before that happens and
   offers a button that restarts the countdown.

   §8.4 — moving the mouse, scrolling, typing or clicking anywhere does
   NOT buy any time: the countdown is measured with the wall clock from
   the moment the page was served, so the session ends exactly when the
   server says it should — even in a background tab, where the browser
   slows timers down, and even while the user keeps interacting.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    /* §8.4 — a page restored from the back/forward cache is a dead snapshot:
       the server never saw the request. Ask again, and if the session is gone
       the server sends the visitor to the log-in page (protection 6). */
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    var meta = document.querySelector('meta[name="idle-limit"]');
    if (!meta) { return; }

    var limit = parseInt(meta.getAttribute('content'), 10);
    if (!limit || limit < 1) { return; }

    /* §8.4 — the warning comes one minute before the cut-off. When a short
       demo timeout is configured (e.g. 10 seconds) a fixed 60-second warning
       would fire immediately, so it is capped to a third of the limit. */
    var WARN_BEFORE = Math.min(60, Math.max(5, Math.floor(limit / 3)));
    var warnAt  = Math.max(0, limit - WARN_BEFORE);

    var started = Date.now();
    var banner  = null;
    var counter = null;
    var leaving = false;

    /** Seconds still left, read from the clock — never from a tick count,
        which drifts whenever the browser throttles timers. */
    function secondsLeft() {
        return Math.max(0, limit - Math.floor((Date.now() - started) / 1000));
    }

    function leave() {
        if (leaving) { return; }
        leaving = true;
        window.location.href = 'login.php?timeout=1';
    }

    function buildBanner() {
        banner = document.createElement('div');
        banner.className = 'idle-warning';
        banner.setAttribute('role', 'alert');

        var text = document.createElement('p');
        text.appendChild(document.createTextNode('You have been idle. You will be logged out in '));
        counter = document.createElement('strong');
        counter.className = 'idle-warning-count';
        counter.textContent = String(secondsLeft());
        text.appendChild(counter);
        text.appendChild(document.createTextNode(' seconds.'));

        var actions = document.createElement('div');
        actions.className = 'idle-actions';

        var stay = document.createElement('button');
        stay.type = 'button';
        stay.className = 'btn btn-primary btn-sm';
        stay.textContent = 'Stay logged in';
        stay.addEventListener('click', function () {
            /* ?stay=1 is what tells the server to restart the clock; a plain
               reload would no longer do it. */
            var url = window.location.pathname + window.location.search;
            url += (url.indexOf('?') === -1 ? '?' : '&') + 'stay=1';
            window.location.href = url;
        });

        var out = document.createElement('a');
        out.className = 'btn btn-outline btn-sm';
        out.href = 'logout.php';
        out.textContent = 'Log out';

        actions.appendChild(stay);
        actions.appendChild(out);
        banner.appendChild(text);
        banner.appendChild(actions);
        document.body.appendChild(banner);
    }

    function paint() {
        var left = secondsLeft();

        if (left <= 0) {
            leave();
            return;
        }

        if (limit - left >= warnAt) {
            if (!banner) { buildBanner(); }
            if (counter) { counter.textContent = String(left); }
        }
    }

    /* 250 ms, so the page leaves the moment the limit is over instead of up
       to one second later. Coming back to the tab re-checks immediately. */
    window.setInterval(paint, 250);
    document.addEventListener('visibilitychange', paint);
    paint();
}());
