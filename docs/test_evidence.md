# Test Evidence - what was checked, and what the system answered

Every check below was run against the local XAMPP installation on **3 December 2026**.
The pictures that go with these checks are in `docs/screenshots/` and in Appendix E of the
report. Nothing here is an imagined result: where a number is quoted, it is the number the
database returned on that day.

---

## 1. Sign-in - the two steps work, and so do the guards

| # | Check | How it was done | Result |
|---|---|---|---|
| 1.1 | Wrong password is refused | `user017` with `WrongPass#1` | stays on `login.php`, message *"Incorrect username or password."*, no session created |
| 1.2 | CAPTCHA is really drawn by the server | `GET /captcha_image.php` with `curl` | body starts with the PNG signature `89 50 4E 47`, 6.5-7.8 KB, answer only in `$_SESSION` |
| 1.3 | Wrong CAPTCHA is refused before the password is looked up | correct password + wrong code | message *"The characters did not match. Please try again."*, IP attempt counter increases by one |
| 1.4 | Correct password alone is not enough | correct password + correct CAPTCHA | redirect to the six-digit code prompt, **no** session role assigned yet |
| 1.5 | Correct code completes the sign-in | code read from the mail log, submitted on the prompt | session role set, redirect to `dashboard.php` (admin) or `index.php` (rider) |
| 1.6 | An expired code is rejected | waited past the 5-minute expiry, then submitted | *"That code has expired. Please sign in again."* |
| 1.7 | A used code cannot be replayed | submitted the same code twice | second submission refused |
| 1.8 | Resend issues a fresh code | `?action=otp&resend=1` | new row in `otp_codes`, new message in `mail.log`, 60-second cooldown enforced |
| 1.9 | Rider cannot reach the admin pages | `user017` opened `admin.php` and `dashboard.php` directly by URL | *"Access denied."*, nothing of the admin data rendered |
| 1.10 | Sign-out destroys the session | `logout.php` then browser back | session gone, protected page redirects to `login.php` |

## 2. Registration - every rule reports itself

| # | Check | Input used | Message returned |
|---|---|---|---|
| 2.1 | ID number format | `not-an-id` | *"Use the format YYYY-NNNN, for example 2023-1492."* |
| 2.2 | A name cannot contain digits | `J4y` | *"Use letters, spaces, apostrophes and hyphens only."* |
| 2.3 | Age floor | birth date making the rider 17 | *"You must be at least 18 years old."* |
| 2.4 | E-mail shape | `not-an-email` | *"Please enter a valid e-mail address."* |
| 2.5 | Weak password | `password` | strength meter reports **Weak**, *"Password must be at least 8 characters and include upper-case, lower-case, a number and a symbol."* |
| 2.6 | Passwords must match | two different values | *"Passwords do not match."* |
| 2.7 | Duplicate username and e-mail | registered e-mail again | *"That username or e-mail address is already registered."* |
| 2.8 | Three different security questions | same question twice | *"Please choose three different questions."* |
| 2.9 | Privacy consent is mandatory | checkbox left unticked | *"Please tick the privacy notice to continue."* |
| 2.10 | Everything at once | the deliberately wrong form of `04-register-errors.png` | every message above appears on one screen, nothing was written to `users` |

The messages in column four are the exact strings returned by `php/validate.php`; the
mapping of every field to its message is in Appendix D of the report.

## 3. Lockout, blocking and recovery

| # | Check | Result |
|---|---|---|
| 3.1 | Two failures | the *"Forgot Password?"* link appears on the third page load |
| 3.2 | Three consecutive failures | 15-second lock, counted down on the page |
| 3.3 | Three more | 30 seconds |
| 3.4 | Three more | 60 seconds |
| 3.5 | Failures above the top tier | the account stays locked at 60 seconds, it does not escalate further |
| 3.6 | 10 failures from one address in 10 minutes | the address is written to `ip_blocks` and every request from it is refused for 10 minutes |
| 3.7 | Successful sign-in | the failure counter is reset, so the next lockout starts again at 15 seconds |
| 3.8 | Forgot Password | three seeded questions answered, code sent, password changed |
| 3.9 | The new password cannot repeat an old one | *"That password was used before. Please choose a new one."*, `password_history` untouched |
| 3.10 | After a change | every old password is refused, the new one works, `password_history` gains a row |

## 4. Sessions, headers and the log

| # | Check | Result |
|---|---|---|
| 4.1 | Idle timeout | timer counts down in `js/idle.js`; when it reaches zero the page is replaced by the sign-out overlay and the session is destroyed server-side |
| 4.2 | Response headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store` on every page |
| 4.3 | CSRF | every form carries a token; a form submitted with a missing or stale token is refused |
| 4.4 | Error display | `display_errors` is off; a real PHP error lands in `C:\xampp\velocity_logs\php_errors.log`, the browser only sees the friendly page |
| 4.5 | Secrets | `config.php` is outside `htdocs`, loads through `php/config_loader.php`, and is listed in `.gitignore` |
| 4.6 | The log is append-only | `grep` for `UPDATE activity_log` and `DELETE FROM activity_log` in the whole project returns nothing |
| 4.7 | Log rows | `activity_log` held **341 rows** at the end of the tests, all written by `php/log.php` |

## 5. Database and monitoring

Row counts taken with `SELECT COUNT(*)` on 3 December 2026:

| Table | Rows | Purpose |
|---|---|---|
| `users` | 5 | the four documented accounts plus the lockout test account |
| `security_answers` | 12 | 3 seeded questions per account, hashed |
| `otp_codes` | 23 | one row per issued code, hashed, with expiry |
| `activity_log` | 341 | every sign-in, failure, lock, block, OTP and password event |
| `password_history` | 5 | previous passwords, hashed, to refuse reuse |
| `security_flags` | 6 | written by `scripts/monitor.php` |
| `ip_blocks` | 6 | addresses that crossed the 10-in-10 threshold |
| `bikes` | 4 | the visible fleet |
| `rentals` | 1 | one booking record |

| # | Check | Result |
|---|---|---|
| 5.1 | The dump is a real mysqldump | `bikerental_db.sql` contains 9 `CREATE TABLE` statements and `INSERT` data for every table |
| 5.2 | Fresh import | importing the dump into an empty server rebuilds all nine tables and the records |
| 5.3 | Monitoring script | `php scripts/monitor.php` runs from the command line, inserts its flags into `security_flags`, and refuses to run in a browser |
| 5.4 | Monitoring dashboard | *Security Monitoring* shows live counts for sign-ins, failures, locks, blocks, OTP failures and the top offending addresses |

## 6. Bug found and fixed during the tests

The CAPTCHA picture was showing as a broken image in the browser. The cause was not the
CAPTCHA code: the private `config.php` had been saved with a **UTF-8 byte-order mark**, so
every response started with `EF BB BF` before the PNG signature. Browsers forgive that in
HTML but refuse it in an image. Two fixes went in:

1. the byte-order mark was stripped from the private `config.php` (a file that is not in the
   repository), and
2. `captcha_image.php` now clears any output buffer before it sends the picture, so a saved
   byte-order mark in a future configuration cannot break the puzzle again.

After both fixes the endpoint answers with a clean `89 50 4E 47` header even when a
byte-order mark is deliberately put back, which is how the fix was verified.