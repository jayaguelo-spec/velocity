# Velocity Rides - Bike Rental and Reservation System

IT 107 Final Laboratory Project - Caraga State University, BS Information Technology.

| | |
|---|---|
| Student | **Jay C. Aguelo** |
| Student number | **2023-1492** |
| Section | **BSIT 1st Semester, A.Y. 2026-2027** |
| Instructor | **IT 107 - Information Assurance and Security** |

Velocity Rides is a bike rental and reservation system written in plain PHP 8 with MySQL.
Riders register, sign in with two steps, reserve a bicycle and keep their rental history.
An administrator manages the fleet, the bookings and a live security-monitoring dashboard.
The whole project was built around the **13 protections** required by the IT 107 handout:
the security work is the point of the system, not an afterthought.

---

## Quick start (XAMPP)

1. Put this folder inside the web root, for example
   `C:\xampp\htdocs\Velocity rides (Bike Rental System)`.
2. Import the database: open phpMyAdmin, create nothing, and import **`bikerental_db.sql`**.
   The dump creates `bikerental_db` with all nine tables and the test records.
3. Copy **`config.sample.php`** to **`C:\xampp\velocity_config\config.php`** - the folder
   *next to* `htdocs`, never inside it - and fill in the database password, the
   application key and (optionally) the SMTP account. The real `config.php` is listed in
   `.gitignore` and must never be committed.
4. Open `http://localhost/Velocity%20rides%20(Bike%20Rental%20System)/login.php`.
5. With SMTP disabled (the default in the sample file) every email is written to
   `C:\xampp\velocity_logs\mail.log`, so the one-time codes can still be read during a demo.

Optional, for the monitoring demonstration:

```
C:\xampp\php\php.exe scripts\monitor.php
```

The script runs from the command line only; it refuses to run in a browser and it writes
nothing except rows in `security_flags`.

---

## What the rider can do

* Register with the full RA 10173-aware form (13 personal fields, server-side validation,
  password strength meter and an explicit consent checkbox).
* Sign in with **password + image CAPTCHA + six-digit code sent by email**, then receive the
  progressive lockout (15 s, 30 s, 60 s) for repeated failures.
* Recover the account through three seeded security questions and an emailed code.
* Browse the fleet, watch the ride videos and book a bicycle.

## What the administrator can do

* Manage the fleet and the bookings (create, read, update, delete).
* Watch the **Security Monitoring** dashboard: successful and failed log-ins, locked
  accounts, blocked IP addresses, OTP failures, alert e-mails and the top offending
  addresses, all read from the append-only `activity_log`.

---

## Security features (summary)

| # | Protection | Where it lives |
|---|---|---|
| 1 | Password hashing with bcrypt | `php/auth.php`, `password_hash()` / `password_verify()` |
| 2 | Strong password policy | `php/validate.php`, `php/seed.php` |
| 3 | Hashed security answers | `php/crypto.php` |
| 4 | Two-step sign-in with OTP | `login.php`, `php/otp.php` |
| 5 | Image CAPTCHA drawn by PHP GD | `captcha_image.php`, `php/captcha.php` |
| 6 | Idle-session timeout | `php/bootstrap.php`, `js/idle.js` |
| 7 | Progressive lockout and IP blocking | `php/security.php` |
| 8 | Forgot Password only through the e-mail code | `forgot_password.php`, `change_password.php` |
| 9 | Append-only activity log | `php/log.php`, table `activity_log` |
| 10 | Errors are logged, never printed | `php/bootstrap.php`, `C:\xampp\velocity_logs` |
| 11 | Secrets outside the web root | `php/config_loader.php`, `config.sample.php` |
| 12 | Security headers and HTTPS rules | `php/bootstrap.php`, `.htaccess` |
| 13 | CSRF tokens on every form | `php/helpers.php` |

---

## Repository layout

| Path | Contents |
|---|---|
| `*.php` (root) | the pages: `login`, `register`, `forgot_password`, `change_password`, `dashboard`, `admin`, `privacy`, `logout`, `captcha_image`, `verify` |
| `php/` | the shared library: bootstrap, database, validation, crypto, OTP, logging, mailer, seed values |
| `css/`, `js/` | the styles and the browser code (including the idle timer) |
| `images/` | the pictures and the ride videos |
| `scripts/` | `monitor.php`, the command-line monitoring script |
| `docs/` | test accounts, test evidence, demo checklist and the screenshots of Appendix E |
| `bikerental_db.sql` | the complete database dump with test records |
| `IT107_Final_Project_ABC_Answered.docx` | the report: Appendices A-D, Privacy Note, Error Message Mapping and Appendix E |

---

## Documentation

| File | What is inside |
|---|---|
| `IT107_Final_Project_ABC_Answered.docx` | the submitted report (26 pages) |
| `DOCUMENTATION.md` | the technical notes: seed values, structure, setup and the CRUD walkthrough |
| `docs/test_accounts.md` | the four documented accounts and the security answers |
| `docs/test_evidence.md` | what was tested, how and what the system answered |
| `docs/demo_checklist.md` | the step-by-step plan for the live demonstration |
| `docs/screenshots/` | the twelve pictures of Appendix E |

---

## Notes

* There is no Composer and no build step: the project runs on a stock XAMPP install.
* `config.php` never appears in this repository, not even in the history.
* The sample configuration ships with SMTP disabled so the mail flow can be demonstrated offline.

Jay C. Aguelo - 2023-1492