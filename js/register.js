/* ---------------------------------------------------------------
   js/register.js — the friendly first line of defence (section 4).
   The server repeats every rule; this file only saves a round trip.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    var form = document.getElementById('registerForm');
    if (!form) { return; }

    /* ---------- Name Extension: "Other" opens its own text box (section 4.5) ---------- */
    var extSelect = document.getElementById('name_ext');
    var extOther  = document.getElementById('nameExtOtherField');
    var extInput  = document.getElementById('name_ext_other');

    function syncNameExtension() {
        if (!extSelect || !extOther) { return; }

        var isOther = extSelect.value === 'Other';
        extOther.hidden = !isOther;

        if (extInput) {
            extInput.required = isOther;
            if (!isOther) { extInput.value = ''; }
        }

        /* The Roman numerals live only here, never in the dropdown. */
        if (!isOther && extSelect.parentNode) {
            var box = extSelect.closest('.field');
            if (box && !box.classList.contains('is-bad')) {
                var err = box.querySelector('.error');
                if (err) { err.remove(); }
            }
        }
    }

    if (extSelect) {
        extSelect.addEventListener('change', syncNameExtension);
        syncNameExtension();
    }

    /* ---------- Show / Hide password, both boxes (same eye as log-in) ---------- */
    Array.prototype.forEach.call(form.querySelectorAll('.pass-toggle'), function (button) {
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

    /* ---------- visible length limit on the name fields ----------
       The server already refuses more than the fixed maximum (§2.3 / §4.5);
       this only makes the limit visible while typing, so nobody types a long
       name and finds out at submit time. */
    Array.prototype.forEach.call(form.querySelectorAll('[data-counter]'), function (input) {
        var max = parseInt(input.getAttribute('maxlength') || '0', 10);
        var box = input.closest('.field');

        if (!max || !box) { return; }

        var out = document.createElement('span');
        out.className = 'char-count';
        out.setAttribute('aria-live', 'polite');
        box.appendChild(out);

        function paintCounter() {
            var used = input.value.length;

            out.textContent = used + ' / ' + max + ' characters';
            out.classList.toggle('is-near', used >= max - 5 && used < max);
            out.classList.toggle('is-full', used >= max);
        }

        input.addEventListener('input', paintCounter);
        paintCounter();
    });

    /* ---------- Security questions: a question already picked in one
       dropdown disappears from the other two (section 5 requires three
       DIFFERENT questions). Anything the user has chosen stays visible in
       its own dropdown, and comes back to the others when changed away. */
    var questionSelects = form.querySelectorAll('select[name^="question_"]');
    var questionBank    = [];

    if (questionSelects.length > 1) {
        /* Capture the complete list of questions once, before any pruning. */
        Array.prototype.forEach.call(questionSelects[0].options, function (opt) {
            if (opt.value !== '') {
                questionBank.push({ value: opt.value, text: opt.textContent });
            }
        });

        var syncQuestions = function () {
            /* Which question numbers are taken, and by which dropdown?
               The FIRST one wins, so a duplicate restored by a failed submit
               clears the later slot, never the earlier choice. */
            var takenBy = {};
            Array.prototype.forEach.call(questionSelects, function (sel) {
                if (sel.value !== '' && !takenBy[sel.value]) {
                    takenBy[sel.value] = sel;
                }
            });

            Array.prototype.forEach.call(questionSelects, function (sel) {
                var keep = sel.value;

                /* Rebuild from the master list, minus the ones the OTHER
                   dropdowns hold. The placeholder stays at index 0. */
                while (sel.options.length > 1) { sel.remove(1); }

                questionBank.forEach(function (item) {
                    var owner = takenBy[item.value];
                    if (owner && owner !== sel) { return; }   /* taken elsewhere */

                    var opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    sel.appendChild(opt);
                });

                sel.value = keep;
                if (sel.value !== keep) { sel.value = ''; }

                /* A fresh choice clears the old "choose three different" error. */
                var box = sel.closest('.field');
                if (box && sel.value !== '') {
                    box.classList.remove('is-bad');
                    var err = box.querySelector('.error');
                    if (err) { err.remove(); }
                }
            });
        };

        Array.prototype.forEach.call(questionSelects, function (sel) {
            sel.addEventListener('change', syncQuestions);
        });

        syncQuestions();   /* handles values restored after a failed submit */
    }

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

    /* ---------- captcha refresh lives in js/captcha.js ---------- */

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

        if (name === 'consent') {
            return input.checked ? '' : 'Please accept the Privacy Notice to continue.';
        }

        if (name.indexOf('question_') === 0) {
            return value === '' ? 'Please choose a security question.' : '';
        }

        if (input.classList.contains('name-field')) {
            var label = input.getAttribute('data-label') || 'Name';
            if (value === '' && input.required) { return label + ' is required.'; }
            if (/\d/.test(value)) { return 'Numbers are not allowed in ' + label + '.'; }
            if (/[^A-Za-z .'-]/.test(value)) { return 'Special characters are not allowed in ' + label + '.'; }
            if (value.indexOf('  ') !== -1) { return 'Double space is not allowed.'; }
            if (/(.)\1\1/i.test(value)) { return 'Three consecutive identical letters are not allowed.'; }

            /* A middle initial ("D.") is a single capital by nature, so the
               all-caps rule only starts at two letters — same as the server. */
            var letters = value.replace(/[^A-Za-z]/g, '');
            if (letters.length > 1 && value === value.toUpperCase()) {
                return 'Do not use all capital letters.';
            }

            /* title case per word — same rule the server applies */
            var words = value.split(' ');
            for (var i = 0; i < words.length; i += 1) {
                var word = words[i];
                if (word === '') { continue; }
                if (word !== word.charAt(0).toUpperCase() + word.slice(1).toLowerCase()) {
                    return 'First letter of your name must be capital.';
                }
            }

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

        refreshBadges();
    }

    /* ---------- the label text, for fields with no rule of their own ---------- */
    function labelOf(input) {
        var holder = input.closest('.field');
        var label  = holder ? holder.querySelector('label') : null;
        var text   = input.getAttribute('data-label') || (label ? label.textContent : '') || 'This field';
        return text.replace(/\*/g, '').replace(/optional/i, '').trim();
    }

    /** What is wrong with this field, if anything (empty-but-required included). */
    function problemOf(input) {
        if (input.value.trim() === '' && input.required) {
            return labelOf(input) + ' is required.';
        }
        return message(input);
    }

    var summaryBox  = document.getElementById('register-summary');
    var summaryText = document.getElementById('register-summary-text');

    /** "Please correct the highlighted fields" — same box the server prints. */
    function setSummary(count) {
        if (!summaryBox || !summaryText) { return; }

        if (count > 0) {
            summaryText.textContent = count === 1
                ? 'Please correct the highlighted field below.'
                : 'Please correct the highlighted fields below.';
            summaryBox.hidden = false;
        } else {
            summaryBox.hidden = true;
        }
    }

    var watched = form.querySelectorAll('input[name], select[name]');
    Array.prototype.forEach.call(watched, function (input) {
        if (input.type === 'hidden' || input.type === 'checkbox') { return; }

        input.addEventListener('blur', function () {
            showError(input, message(input));
        });
    });

    /* ---------- tabs: each tab opens only when the one before it is complete ---------- */
    var tabs   = form.querySelectorAll('.reg-tab');
    var panels = form.querySelectorAll('.reg-panel');

    /** Count the visible field errors inside one tab. */
    function panelErrorCount(panel) {
        return panel.querySelectorAll('.field .error').length;
    }

    /** Keep the small red badge on each tab in step with its errors. */
    function updateTabBadges() {
        Array.prototype.forEach.call(panels, function (panel) {
            var badge = document.querySelector('.reg-tab-count[data-tab-count="' + panel.id + '"]');
            if (!badge) { return; }

            var count = panelErrorCount(panel);
            badge.textContent = count;
            badge.hidden = count === 0;
        });
    }

    function totalErrorCount() {
        var total = 0;
        Array.prototype.forEach.call(panels, function (panel) {
            total += panelErrorCount(panel);
        });
        return total;
    }

    /** One call keeps both the summary box and the tab badges correct. */
    function refreshBadges() {
        updateTabBadges();
        setSummary(totalErrorCount());
    }

    refreshBadges();

    function openPanel(id) {
        Array.prototype.forEach.call(tabs, function (tab) {
            var on = tab.getAttribute('data-panel') === id;
            tab.classList.toggle('is-active', on);
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        Array.prototype.forEach.call(panels, function (panel) {
            var on = panel.id === id;
            panel.hidden = !on;
            panel.classList.toggle('is-active', on);
        });
    }

    /** The tab that is open right now. */
    function openPanelId() {
        var openPanelEl = form.querySelector('.reg-panel:not([hidden])');
        return openPanelEl ? openPanelEl.id : '';
    }

    /**
     * Check every unanswered field of one tab.
     * Returns the first field that still needs attention (or null).
     * Existing messages are never wiped here, so a server-side error
     * ("Username is already taken") survives the check.
     */
    function validatePanel(panel) {
        var firstBad = null;

        Array.prototype.forEach.call(panel.querySelectorAll('input[name], select[name], textarea[name]'), function (input) {
            if (input.type === 'hidden' || input.disabled || input.readOnly) { return; }
            if (input.closest('[hidden]')) { return; }   /* a field that is not on screen cannot block */

            var text = problemOf(input);
            if (text) {
                showError(input, text);
                if (!firstBad) { firstBad = input; }
            }
        });

        refreshBadges();
        return firstBad;
    }

    Array.prototype.forEach.call(tabs, function (tab, index) {
        tab.addEventListener('click', function () {
            var targetId = tab.getAttribute('data-panel');
            if (targetId === openPanelId()) { return; }

            /* Going FORWARD needs every earlier tab filled in; going back is
               always allowed. Without this, a visitor could jump to
               "Account & Security" (or submit) on an empty first tab. */
            var blocked = null;
            var blockedTab = null;

            for (var i = 0; i < index; i += 1) {
                var earlierPanel = document.getElementById(tabs[i].getAttribute('data-panel'));
                if (!earlierPanel) { continue; }

                var bad = validatePanel(earlierPanel);
                if (bad) {
                    blocked = bad;
                    blockedTab = tabs[i];
                    break;   /* stop at the first unfinished tab */
                }
            }

            if (blocked) {
                if (blockedTab) {
                    openPanel(blockedTab.getAttribute('data-panel'));
                }
                blocked.focus();
                blocked.scrollIntoView({ block: 'center' });
                return;
            }

            openPanel(targetId);
        });
    });

    /* ---------- Enter must not submit an unfinished form ----------
       The "Create account" button is at the bottom of BOTH tabs, and pressing
       Enter inside any text box used to submit the half-filled form — which is
       why every Account field came back red before anything was typed. Enter
       now just moves on to the next field (a textarea still gets its newline). */
    form.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') { return; }

        var el = event.target;
        if (!el || el.tagName !== 'INPUT') { return; }   /* selects keep their keyboard */
        if (el.type === 'submit' || el.type === 'button') { return; }

        event.preventDefault();
    });

    /* ---------- an error inside the closed tab would be invisible ---------- */
    function revealPanel(input) {
        var panel = input.closest('.reg-panel');
        if (panel && panel.hidden) { openPanel(panel.id); }
    }

    /* ---------- section 4.9: ask the server if the username is free ---------- */
    var usernameField = document.getElementById('username');
    var statusSlot    = null;
    var checkTimer    = null;
    var lastAsked     = '';

    function statusBox() {
        if (statusSlot) { return statusSlot; }
        var holder = usernameField.closest('.field');
        if (!holder) { return null; }
        statusSlot = document.createElement('div');
        statusSlot.id = 'usernameStatus';
        statusSlot.className = 'field-status';
        statusSlot.setAttribute('aria-live', 'polite');
        holder.appendChild(statusSlot);
        return statusSlot;
    }

    function showStatus(text, state) {
        /* stay silent until there is something to say — no empty box under the field */
        if (text === '' && !statusSlot) { return; }

        var box = statusBox();
        if (!box) { return; }
        box.textContent = text;
        if (state) {
            box.setAttribute('data-state', state);
        } else {
            box.removeAttribute('data-state');
        }
    }

    function askServer(value) {
        lastAsked = value;
        window.fetch('api/check_username.php?username=' + encodeURIComponent(value), {
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            /* the user may have typed on while the answer was travelling */
            if (usernameField.value.trim() !== value) { return; }
            showStatus(data.message, data.state);
        })['catch'](function () {
            /* the server repeats every rule at submit time anyway */
        });
    }

    if (usernameField && usernameField.getAttribute('data-check') === '1') {
        usernameField.addEventListener('input', function () {
            var value = usernameField.value.trim();
            window.clearTimeout(checkTimer);
            showStatus('', null);

            if (value === '' || value === lastAsked) { return; }
            if (message(usernameField) !== '') { return; }   /* local rule is already unhappy */

            checkTimer = window.setTimeout(function () { askServer(value); }, 400);
        });
    }

    /* ---------- stop a double submit ---------- */
    form.addEventListener('submit', function (event) {
        var firstBad = null;

        Array.prototype.forEach.call(watched, function (input) {
            if (input.readOnly) { return; }
            var text = problemOf(input);
            if (text) {
                showError(input, text);
                if (!firstBad) { firstBad = input; }
            }
        });

        /* the three security questions must be different from one another */
        var picks = ['question_1', 'question_2', 'question_3'].map(function (id) {
            return document.getElementById(id);
        }).filter(Boolean);

        for (var i = 0; i < picks.length; i += 1) {
            for (var j = i + 1; j < picks.length; j += 1) {
                if (picks[i].value !== '' && picks[i].value === picks[j].value) {
                    showError(picks[j], 'Choose three different questions.');
                    if (!firstBad) { firstBad = picks[j]; }
                }
            }
        }

        refreshBadges();

        if (firstBad) {
            event.preventDefault();
            revealPanel(firstBad);   // the error may sit in the closed tab
            firstBad.focus();        // and scrolls it into view
            return;
        }

        var button = document.getElementById('submitBtn');
        if (button) {
            button.disabled = true;
            button.textContent = 'Creating your account…';
        }
    });
}());
