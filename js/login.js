/* ---------------------------------------------------------------
   js/login.js — convenience only (section 8.2).
   Show Password, the lockout countdown, and the disabled register link.
   None of this protects anything: the lockout lives in the database and the
   server refuses a blocked attempt even if these buttons are re-enabled.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    /* ---------- Show / Hide password ---------- */
    var toggle = document.getElementById('togglePassword');
    var box = document.getElementById('password');

    if (toggle && box) {
        toggle.addEventListener('click', function () {
            var hidden = box.type === 'password';
            box.type = hidden ? 'text' : 'password';
            /* the icon pair lives in the markup — CSS shows the right one */
            toggle.classList.toggle('is-visible', hidden);
            toggle.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            box.focus();
        });
    }

    /* ---------- lockout countdown (shown while the server says locked) ---------- */
    var banner = document.getElementById('lockBanner');
    var label = document.getElementById('lockCountdown');
    var loginBtn = document.getElementById('loginBtn');
    var registerLink = document.getElementById('registerLink');

    /*
     * §8.3 — while the account is locked, BOTH the Log-in button and the
     * "Please register here" link are disabled, and both come back when the
     * countdown reaches zero.
     */
    function setFrozen(on) {
        if (loginBtn) {
            loginBtn.disabled = on;
        }
        if (registerLink) {
            registerLink.classList.toggle('is-disabled', on);
            if (on) {
                registerLink.setAttribute('aria-disabled', 'true');
            } else {
                registerLink.removeAttribute('aria-disabled');
            }
        }
    }

    /* One listener for the life of the page: it reads the flag every click,
       so the link works again as soon as the lock is over. */
    if (registerLink) {
        registerLink.addEventListener('click', function (event) {
            if (registerLink.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
            }
        });
    }

    if (banner) {
        var left = parseInt(banner.getAttribute('data-seconds') || '0', 10);

        if (left > 0) {
            setFrozen(true);

            var timer = setInterval(function () {
                left -= 1;

                if (left > 0) {
                    if (label) { label.textContent = String(left); }
                    return;
                }

                /* Lock over: unlock the form, tell the user, then clear the
                   banner so no stale red/green box stays on the page. */
                clearInterval(timer);
                setFrozen(false);
                banner.className = 'alert alert-ok';
                banner.textContent = 'You can try again now.';

                window.setTimeout(function () {
                    if (banner.parentNode) { banner.parentNode.removeChild(banner); }
                }, 3000);
            }, 1000);
        } else {
            /* Server said the lock is already over — nothing to freeze. */
            setFrozen(false);
        }
    } else if (loginBtn && loginBtn.disabled) {
        /* No countdown on the page (e.g. the IP is blocked): keep the form shut. */
        setFrozen(true);
    }

    /* ---------- stop a double submit ---------- */
    var form = document.getElementById('loginForm');

    if (form && loginBtn) {
        form.addEventListener('submit', function () {
            loginBtn.disabled = true;
            loginBtn.textContent = 'Checking…';
        });
    }
}());
