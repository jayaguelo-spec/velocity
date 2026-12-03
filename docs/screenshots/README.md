# Screenshots - Appendix E

These are the twelve pictures of **Appendix E** in the report. Every one of them was captured
on **3 December 2026** between 2:40 PM and 2:55 PM (Philippine time) from the running system,
not from a mock-up:

| File | What it shows |
|---|---|
| `02-login.png` | Login page with the server-side image CAPTCHA (E.1) |
| `10-otp-prompt.png` | Second step of the sign-in: the six-digit code prompt (E.2) |
| `04-register-errors.png` | Registration form after a wrong submission, showing the server messages (E.3) |
| `05-forgot-password.png` | Forgot Password page (E.4) |
| `12-customer-home.png` | Customer home page after a successful two-step sign-in (E.5) |
| `06-privacy-notice.png` | Privacy Notice page, RA 10173 (E.6) |
| `01-admin-dashboard.png` | Administrator dashboard (E.7) |
| `11-security-monitoring.png` | Security Monitoring dashboard (E.8) |
| `06-phpmyadmin-tables.png` | phpMyAdmin, `bikerental_db`, the nine tables (E.9) |
| `07-users-table.png` | `users` table, five test records (E.10) |
| `08-activity-log.png` | `activity_log`, the append-only audit trail (E.11) |
| `09-security-flags.png` | `security_flags`, written by `scripts/monitor.php` (E.12) |

## How the pictures were taken

* Browser at 1280 x 800, no zoom, no developer tools open.
* `http://localhost/Velocity%20rides%20(Bike%20Rental%20System)/` on the local XAMPP
  installation (Apache 2.4, PHP 8.0.30, MariaDB from XAMPP).
* The phpMyAdmin pages were opened through `http://localhost/phpmyadmin/`.
* No picture was edited afterwards; only the JPEG copies inside the report are downscaled to
  1100 px wide so the document stays around 1.2 MB.

`04-register-errors.png` contains a deliberately wrong submission (an ID number with the
wrong format, a name with digits, an age under 18, a broken e-mail, a weak password and three
unanswered security questions) so the validation messages of `php/validate.php` are visible.