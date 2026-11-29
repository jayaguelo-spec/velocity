/* ---------------------------------------------------------------
   js/password_meter.js — handout §11.

   The Change Password page needs the same Weak / Medium / Strong
   meter the registration form shows. Instead of copying the rule
   into a second file, this plugin attaches to the box that has
   data-strength-meter="<id of the meter>" and applies exactly the
   same thresholds as php/validate.php → password_strength().

   No inline scripts anywhere (§15): the page loads this file.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    function classes(value) {
        var n = 0;
        if (/[a-z]/.test(value))        { n += 1; }
        if (/[A-Z]/.test(value))        { n += 1; }
        if (/\d/.test(value))           { n += 1; }
        if (/[^A-Za-z0-9]/.test(value)) { n += 1; }
        return n;
    }

    /** Mirrors password_strength() in php/validate.php exactly. */
    function strengthOf(value, minLength) {
        if (value.length >= 12 && classes(value) === 4)      { return 'Strong'; }
        if (value.length >= minLength && classes(value) >= 3) { return 'Medium'; }
        return 'Weak';
    }

    Array.prototype.forEach.call(
        document.querySelectorAll('[data-strength-meter]'),
        function (input) {
            var meter = document.getElementById(input.getAttribute('data-strength-meter'));
            if (!meter) { return; }

            var minAttr = parseInt(input.getAttribute('minlength') || '8', 10);
            var minLength = isNaN(minAttr) ? 8 : minAttr;
            var label = meter.querySelector('.label');

            function paint() {
                var level = strengthOf(input.value, minLength);
                meter.setAttribute('data-level', level);
                if (label) { label.textContent = level; }
            }

            input.addEventListener('input', paint);
            paint();
        }
    );

    /* ---------- Show / Hide password (the same eye as log-in / register) ----------
       The Change Password page renders the eye button but only loads this file,
       so before this block the button did nothing. js/register.js binds the eye
       on the registration form; the data-eye-bound flag keeps the two files
       from ever toggling the same box twice. */
    Array.prototype.forEach.call(document.querySelectorAll('.pass-toggle'), function (button) {
        if (button.getAttribute('data-eye-bound') === '1') { return; }
        button.setAttribute('data-eye-bound', '1');

        var target = document.getElementById(button.getAttribute('data-toggle-for'));
        if (!target) { return; }

        button.addEventListener('click', function () {
            var hidden = target.type === 'password';
            target.type = hidden ? 'text' : 'password';
            button.classList.toggle('is-visible', hidden);   /* CSS swaps the eye */
            button.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            target.focus();
        });
    });
}());
