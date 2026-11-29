/* ---------------------------------------------------------------
   js/logout.js — ask "Log out?" before the session is destroyed.

   Every Log-out link still points at logout.php, so the page works
   with JavaScript switched off. This file only adds the confirmation
   step (Yes / No) and keeps keyboard focus inside the dialog.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    /* The page may include this file twice (own <script> plus the shared
       layout); the guard keeps a single dialog from being built. */
    if (window.vrLogoutReady) { return; }
    window.vrLogoutReady = true;

    var links = document.querySelectorAll('a[href$="logout.php"]');
    if (!links.length) { return; }

    var overlay = null;
    var dialog  = null;
    var cancel  = null;
    var confirm = null;
    var trigger = null;
    var target  = '';
    var lastFocus = null;

    function build() {
        overlay = document.createElement('div');
        overlay.className = 'vr-logout-overlay';
        overlay.setAttribute('aria-hidden', 'true');

        overlay.innerHTML =
            '<div class="vr-logout-dialog" role="alertdialog" aria-modal="true"' +
            '     aria-labelledby="vrLogoutTitle" aria-describedby="vrLogoutText">' +
                '<div class="vr-logout-icon" aria-hidden="true">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"' +
                    '     stroke-linecap="round" stroke-linejoin="round">' +
                        '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>' +
                        '<polyline points="16 17 21 12 16 7"/>' +
                        '<line x1="21" y1="12" x2="9" y2="12"/>' +
                    '</svg>' +
                '</div>' +
                '<h2 id="vrLogoutTitle">Log out of your account?</h2>' +
                '<p id="vrLogoutText">You will need your password and a new email code to sign back in.</p>' +
                '<div class="vr-logout-actions">' +
                    '<button type="button" class="vr-logout-cancel">No, stay signed in</button>' +
                    '<button type="button" class="vr-logout-confirm">Yes, log out</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(overlay);

        dialog  = overlay.querySelector('.vr-logout-dialog');
        cancel  = overlay.querySelector('.vr-logout-cancel');
        confirm = overlay.querySelector('.vr-logout-confirm');

        cancel.addEventListener('click', close);
        confirm.addEventListener('click', function () {
            window.location.assign(target);
        });

        /* clicking the dimmed background cancels, clicking the card does not */
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) { close(); }
        });

        document.addEventListener('keydown', onKey);
    }

    function open(event) {
        event.preventDefault();
        if (!overlay) { build(); }

        trigger = event.currentTarget || event.target;
        target  = trigger.href;
        lastFocus = trigger;

        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('vr-logout-open');

        cancel.focus();
    }

    function close() {
        if (!overlay || !overlay.classList.contains('is-open')) { return; }

        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('vr-logout-open');

        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
    }

    function onKey(event) {
        if (!overlay || !overlay.classList.contains('is-open')) { return; }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        /* keep Tab inside the two buttons while the dialog is open */
        if (event.key === 'Tab') {
            var first = cancel;
            var last  = confirm;

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }

    Array.prototype.forEach.call(links, function (link) {
        link.addEventListener('click', open);
    });
}());
