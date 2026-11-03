/* ---------------------------------------------------------------
   js/captcha.js — the refresh button shared by every form (section 7.1).
   The picture is only a picture; the check that counts happens on the server.
   --------------------------------------------------------------- */

(function () {
    'use strict';

    var image = document.getElementById('captchaImage');
    var button = document.getElementById('captchaRefresh');

    if (!image || !button) { return; }

    button.addEventListener('click', function () {
        image.src = 'captcha_image.php?t=' + Date.now();

        var box = document.getElementById('captcha');
        if (box) {
            box.value = '';
            box.focus();
        }
    });
}());
