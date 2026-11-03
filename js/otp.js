/* ---------------------------------------------------------------
   js/otp.js — visible countdown for "Resend code" (section 6.2).
   The rule is enforced on the server; this only shows the wait.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    var button = document.getElementById('resendBtn');
    if (!button) { return; }

    var left = parseInt(button.getAttribute('data-cooldown') || '0', 10);
    if (left <= 0) { return; }

    button.disabled = true;

    var timer = setInterval(function () {
        left--;

        if (left <= 0) {
            clearInterval(timer);
            button.disabled = false;
            button.textContent = 'Resend code';
            return;
        }

        button.textContent = 'Resend available in ' + left + 's';
    }, 1000);
}());
