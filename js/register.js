/* ---------------------------------------------------------------
   js/register.js — the friendly first line of defence (section 4).
   The server repeats every rule; this file only saves a round trip.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    var form = document.getElementById('registerForm');
    if (!form) { return; }

    /* ---------- password strength (same rules as php/validate.php) ---------- */
    var password   = document.getElementById('password');
    var meter      = document.getElementById('strengthMeter');
    var minLength  = password ? parseInt(password.getAttribute('minlength') || '8', 10) : 8;

    function classes(value) {
        var n = 0;
        if (/[a-z]/.test(value)) { n++; }
        if (/[A-Z]/.test(value)) { n++; }
        if (/\d/.test(value))    { n++; }
        if (/[^A-Za-z0-9]/.test(value)) { n++; }
        return n;
    }

    function strengthOf(value) {
        if (value.length >= 12 && classes(value) === 4) { return 'Strong'; }
        if (value.length >= minLength && classes(value) >= 3) { return 'Medium'; }
        return 'Weak';
    }

    if (password && meter) {
        password.addEventListener('input', function () {
            var level = strengthOf(password.value);
            meter.setAttribute('data-level', level);
            meter.querySelector('.label').textContent = level;
        });
    }

    /* ---------- age is calculated, never typed ---------- */
    var birthdate = document.getElementById('birthdate');
    var ageField  = document.getElementById('age');

    function refreshAge() {
        if (!birthdate || !ageField || !birthdate.value) { return; }
        var born  = new Date(birthdate.value);
        var today = new Date();
        var age   = today.getFullYear() - born.getFullYear();
        var m     = today.getMonth() - born.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < born.getDate())) { age--; }
        ageField.value = isNaN(age) ? '' : age;
    }

    if (birthdate) { birthdate.addEventListener('change', refreshAge); refreshAge(); }

    /* ---------- captcha refresh ---------- */
    var captchaImg  = document.getElementById('captchaImage');
    var captchaBtn  = document.getElementById('captchaRefresh');

    if (captchaImg && captchaBtn) {
        captchaBtn.addEventListener('click', function () {
            captchaImg.src = 'captcha_image.php?t=' + Date.now();
            var box = document.getElementById('captcha');
            if (box) { box.value = ''; box.focus(); }
        });
    }

    /* ---------- name rules, mirrored for instant feedback ---------- */
    var ID_NUMBER  = /^\d{4}-\d{4}$/;
    var EMAIL      = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var ZIP        = /^\d{4}$/;
    var CONTACT    = /^09\d{9}$/;
    var LICENSE    = /^[A-Z]\d{2}-\d{2}-\d{6}$/;
    var USERNAME   = /^[A-Za-z][A-Za-z0-9]*$/;

    function message(input) {
        var value = input.value.trim();
        var name  = input.id;

        if (name === 'id_number') {
            return value === '' ? 'ID Number is required.'
                : (ID_NUMBER.test(value) ? '' : 'ID Number must follow the format xxxx-xxxx.');
        }

        if (name === 'email') {
            return value === '' ? 'Email is required.'
                : (EMAIL.test(value) ? '' : 'Please enter a valid email address.');
        }

        if (name === 'zip_code') {
            return value === '' ? 'ZIP Code is required.'
                : (ZIP.test(value) ? '' : 'ZIP Code must be exactly 4 digits.');
        }

        if (name === 'emergency_contact') {
            return value === '' ? 'Emergency Contact Number is required.'
                : (CONTACT.test(value) ? '' : 'Contact number must be 11 digits and start with 09.');
        }

        if (name === 'license_no') {
            return value === '' ? "Driver's License Number is required."
                : (LICENSE.test(value.toUpperCase()) ? '' : "Driver's License Number must follow the format Nxx-xx-xxxxxx.");
        }

        if (name === 'username') {
            if (value === '') { return 'Username is required.'; }
            if (!USERNAME.test(value)) { return 'Username must start with a letter and contain letters and numbers only.'; }
            return '';
        }

        if (input.classList.contains('name-field')) {
            var label = input.getAttribute('data-label') || 'Name';
            if (value === '' && input.required) { return label + ' is required.'; }
            if (/\d/.test(value)) { return 'Numbers are not allowed in ' + label + '.'; }
            if (/[^A-Za-z .'-]/.test(value)) { return 'Special characters are not allowed in ' + label + '.'; }
            if (value.indexOf('  ') !== -1) { return 'Double space is not allowed.'; }
            if (/(.)\1\1/i.test(value)) { return 'Three consecutive identical letters are not allowed.'; }
            if (value === value.toUpperCase() && value.length > 1) { return 'Do not use all capital letters.'; }
            return '';
        }

        return '';
    }

    function showError(input, text) {
        var holder = input.closest('.field');
        if (!holder) { return; }
        var slot = holder.querySelector('.error');

        if (text) {
            input.classList.add('is-bad');
            if (!slot) {
                slot = document.createElement('div');
                slot.className = 'error';
                holder.appendChild(slot);
            }
            slot.textContent = text;
        } else {
            input.classList.remove('is-bad');
            if (slot) { slot.remove(); }
        }
    }

    var watched = form.querySelectorAll('input[name], select[name]');

    Array.prototype.forEach.call(watched, function (input) {
        if (input.type === 'hidden' || input.type === 'checkbox') { return; }

        input.addEventListener('blur', function () {
            showError(input, message(input));
        });
    });

    /* ---------- stop a double submit ---------- */
    form.addEventListener('submit', function (event) {
        var bad = false;

        Array.prototype.forEach.call(watched, function (input) {
            if (input.readOnly) { return; }
            var text = message(input);
            if (text) { bad = true; showError(input, text); }
        });

        if (bad) {
            event.preventDefault();
            return;
        }

        var button = document.getElementById('submitBtn');
        if (button) {
            button.disabled = true;
            button.textContent = 'Creating your account…';
        }
    });
}());
