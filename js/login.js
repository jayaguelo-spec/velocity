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
            toggle.textContent = hidden ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            box.focus();
        });
    }

    /* ---------- lockout countdown (shown while the server says locked) ---------- */
    var banner = document.getElementById('lockBanner');
    var label = document.getElementById('lockCountdown');
    var loginBtn = document.getElementById('loginBtn');
    var registerLink = document.getElementById('registerLink');

    function freeze() {
        if (loginBtn) { loginBtn.disabled = true; }
        if (registerLink) {
            registerLink.classList.add('is-disabled');
            registerLink.setAttribute('aria-disabled', 'true');
            registerLink.addEventListener('click', function (event) {
                event.preventDefault();
            });
        }
    }

    if (banner && label) {
        var left = parseInt(banner.getAttribute('data-seconds') || '0', 10);

        freeze();

        if (left > 0) {
            var timer = setInterval(function () {
                left--;
                label.textContent = left > 0 ? String(left) : '0';

                if (left <= 0) {
                    clearInterval(timer);
                    banner.className = 'alert alert-ok';
                    banner.textContent = 'You can try again now.';
                    if (loginBtn) { loginBtn.disabled = false; }
                    if (registerLink) {
                        registerLink.classList.remove('is-disabled');
                        registerLink.removeAttribute('aria-disabled');
                    }
                }
            }, 1000);
        }
    } else if (loginBtn && loginBtn.disabled) {
        freeze();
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
