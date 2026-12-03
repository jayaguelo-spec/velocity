# Release Notes - Velocity Rides 1.0

**Submitted:** 4 December 2026 - Jay C. Aguelo, 2023-1492 - IT 107 Final Laboratory Project.

This is the version that is handed in on Google Classroom. It is the result of four
checkpoints (1 November, the two weeks of 29-30 November and 3 December 2026).

---

## The system

* Registration with the thirteen personal fields of the handout, server-side validation and
  the exact message for every broken rule (`php/validate.php`).
* Two-step sign-in: password, image CAPTCHA drawn by PHP GD, then a six-digit code e-mailed
  to the account, hashed in `otp_codes` with a five-minute expiry.
* Progressive lockout at 15 s, 30 s and 60 s, plus a ten-minute block for an address with
  ten failures in ten minutes; every event lands in the append-only `activity_log`.
* Forgot Password through three seeded security questions and the e-mailed code, with the
  last five password hashes kept in `password_history` and refused on reuse.
* Riders browse the fleet, watch the ride videos and book a bicycle; the administrator
  manages the fleet and the bookings through a full CRUD panel.
* A Security Monitoring dashboard and `scripts/monitor.php`, the command-line script that
  turns the log into `security_flags`.
* The database ships as a real mysqldump (`bikerental_db.sql`) - nine tables, five test
  users and test records in every table.

## Security, as the handout numbers it

| # | Protection | State |
|---|---|---|
| 1 | bcrypt passwords | done |
| 2 | password policy and meter | done |
| 3 | hashed security answers | done |
| 4 | e-mailed one-time code | done |
| 5 | server-side image CAPTCHA | done |
| 6 | idle-session timeout | done |
| 7 | lockout tiers and IP blocks | done |
| 8 | recovery only through the code | done |
| 9 | append-only activity log | done |
| 10 | errors logged, never printed | done |
| 11 | secrets outside the web root | done |
| 12 | security headers and HTTPS rules | done |
| 13 | AES-256 for one sensitive field | done |

## Documentation in this release

* `IT107_Final_Project_ABC_Answered.docx` - 26 pages: Appendices A to D answered, the
  Privacy Note, the Error Message Mapping and **Appendix E**, the twelve screenshots of the
  running system.
* `README.md`, `DOCUMENTATION.md` and `SECURITY.md` at the top of the repository.
* `docs/test_accounts.md`, `docs/test_evidence.md`, `docs/demo_checklist.md` and
  `docs/screenshots/`.

## Tests and tools added on 3 December 2026

* `tests/validate_test.php` - 42 assertions over the rule functions and the AES round trip.
* `tests/http_smoke.php` - 27 checks against the running server.
* `tests/run.php` - the whole suite in one command (`--http` adds the smoke test).
* `scripts/verify_setup.php` - the ten-minute pre-demo check of PHP, extensions, the private
  config, the byte-order mark, the database and the log folder.
* `.github/workflows/php-lint.yml` - every push is linted.

## Fixed before submission

1. **The CAPTCHA showed as a broken picture.** The private `config.php` had been saved with
   a UTF-8 byte-order mark, so every response began `EF BB BF` before the PNG signature.
   The mark was stripped and `captcha_image.php` now clears the buffer before sending the
   picture, so the same mistake cannot come back silently.
2. **A rider was one year younger on their birthday**, because the birth date carried the
   current time while `today` was midnight. Both sides are compared at midnight now.
3. **`O'Brien` and `Cruz-Reyes` were refused** by the Title Case rule. A capital is now
   allowed after an apostrophe or a hyphen; `JoHn` is still refused.
4. **`X-Powered-By: PHP/8.0.30` was announced** on every response. It is removed in
   `php/bootstrap.php`, together with a new `Permissions-Policy` header.
5. **The repository carried scratch files** - design mock-ups, saved HTML snapshots, loose
   notes and an abandoned prototype. They are gone, and `.gitignore` keeps them out.

## Known limits

* The demonstration runs over HTTP on `localhost`; HTTPS termination is a deployment
  concern (see `SECURITY.md`).
* SMTP is switched off in the sample configuration, so codes are written to
  `C:\xampp\velocity_logs\mail.log` during the demo.
* The idle timeout is set to 10 seconds for the demonstration and reset to 900 seconds
  afterwards (see `docs/demo_checklist.md`).
