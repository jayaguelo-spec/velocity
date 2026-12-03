# Demo Checklist - 4 December 2026

Everything below is done **before** the panel arrives. The demonstration itself takes about
eight minutes and follows the script underneath.

---

## Twenty minutes before

| # | Do this | Look for |
|---|---|---|
| 1 | Start **Apache** and **MySQL** in the XAMPP Control Panel | both buttons turn green |
| 2 | Import `bikerental_db.sql` in phpMyAdmin if the server was reset | 9 tables, `users` with 5 rows |
| 3 | Check `C:\xampp\velocity_config\config.php` exists and opens with `<?php` on the very first line | no byte-order mark before `<?php` |
| 4 | Open `http://localhost/Velocity%20rides%20(Bike%20Rental%20System)/login.php` | the CAPTCHA picture is visible, not a broken icon |
| 5 | Sign in once as the admin and sign out | the whole flow works and the dashboard opens |
| 6 | Open `C:\xampp\velocity_logs\mail.log` in a text editor | the last OTP is readable there (SMTP is off for the demo) |
| 7 | Run `C:\xampp\php\php.exe scripts\monitor.php` | it prints its summary and adds rows to `security_flags` |
| 8 | Reset the browser zoom to 100% and close the developer tools | the pages fit a 1280 x 800 window |

**Demo account:** `0000-0001` / `Admin#Velocity2026` - the rider accounts are in
`docs/test_accounts.md`.

---

## The demonstration, in order

| Step | Page | What to say |
|---|---|---|
| 1 | `login.php` | *Two steps: the password, the picture, and a code sent to the registered e-mail.* Point at the CAPTCHA - *drawn by PHP on the server, the answer is never sent to the browser.* |
| 2 | `register.php` | Submit the deliberately wrong form. *Every message comes from the server, not from the browser.* Mention the privacy consent box and the 13 personal fields. |
| 3 | `login.php` | Sign in with the correct password and CAPTCHA, then read the code from `mail.log` and finish the sign-in. |
| 4 | `dashboard.php` | *The rider account is refused here; this page is for the administrator.* |
| 5 | `admin.php` | Show the fleet and the bookings, then edit one record and save it. |
| 6 | `login.php` | Three wrong passwords in front of the panel: the 15-second lock appears. *15, then 30, then 60 seconds - and ten failures from one address blocks the address for ten minutes.* |
| 7 | `forgot_password.php` | Answer the three seeded questions, read the code from the log, change the password. *The old password cannot be reused.* |
| 8 | `dashboard.php` | Open **Security Monitoring**: sign-ins, failures, locks, blocked addresses, OTP failures, top offending addresses, all read from `activity_log`. |
| 9 | phpMyAdmin | Show `users` (5 rows), `activity_log` (the trail grew in front of the panel), `security_flags` and `ip_blocks`. |
| 10 | Terminal | Run `scripts/monitor.php` again. *It only runs from the command line and it only ever writes flags.* |
| 11 | Report | Turn to Appendix B (threat model) and Appendix E (the screenshots of everything just shown). |

---

## If something goes wrong

| Problem | Quick fix |
|---|---|
| CAPTCHA shows as a broken picture | the private `config.php` was saved with a byte-order mark. Re-save it as **UTF-8 without BOM** (`captcha_image.php` also clears the buffer, so a restart of Apache is usually enough). |
| The sign-in says *Too many attempts* during the demo | use one of the other documented accounts, or wait out the 60 seconds while explaining the tier - it is part of the demonstration anyway. |
| The code never arrives | SMTP is off on purpose: read `C:\xampp\velocity_logs\mail.log`. |
| The session ends by itself | the idle timer is set to **10 seconds** for the demo (protection 6). It is in `config.php` as `idle_timeout_seconds`. |
| phpMyAdmin cannot connect | confirm MySQL is green in the XAMPP panel and that `bikerental_db` is selected on the left. |

---

## After the demonstration

1. Set `idle_timeout_seconds` back to `900` (15 minutes) in `C:\xampp\velocity_config\config.php`.
2. Restore SMTP to `enabled` if the real mailbox should send the codes again.
3. Confirm the repository is pushed: `git status` clean and `git log origin/main -1` equal to `git log -1`.
4. The docx and the repository link go to Google Classroom, repository link inside **Private comments**.