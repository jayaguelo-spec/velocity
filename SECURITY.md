# Security Policy - Velocity Rides

This is a school project for IT 107 (Information Assurance and Security, Caraga State
University). It implements the thirteen protections required by the handout. This file
says what is covered, what is on purpose, and what is knowingly outside the scope.

## Reporting a problem

Open an issue in this repository, or tell **Jay C. Aguelo (2023-1492)** directly during
class. Please include the page, the steps and the account used. There is no bug bounty and
no deadline for a fix: it is a graded academic project, not a running service.

## What the system protects

| Area | How |
|---|---|
| Passwords | bcrypt through `password_hash()` / `password_verify()`, never stored or logged in clear |
| Password reuse | the last five hashes are kept in `password_history` and refused |
| Security answers | hashed like passwords; three different questions per account |
| Sign-in | password, then server-side image CAPTCHA, then a six-digit code e-mailed to the account |
| Brute force | 15 s / 30 s / 60 s lockout tiers, plus a ten-minute block for an address with ten failures in ten minutes |
| Recovery | Forgot Password only through the three seeded answers and the e-mailed code |
| Sessions | idle timeout enforced on the server, session identifier regenerated at sign-in, sign-out destroys the session |
| Forms | a CSRF token on every POST, verified before anything is written |
| Database | every query is a prepared statement, so input cannot become SQL |
| One sensitive field | the driver's licence number is AES-256 encrypted at rest with a key from the private config |
| Logging | append-only `activity_log`; the code contains no `UPDATE` and no `DELETE` against it |
| Secrets | `config.php` lives outside the web root, is listed in `.gitignore`, and no secret appears in the history |
| Errors | written to `C:\xampp\velocity_logs\php_errors.log`; the browser only sees a friendly page |
| Headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store` |

## What is deliberately out of scope

* **HTTPS termination** - the demonstration runs on `localhost` over HTTP. The handout's
  HTTPS rule is applied by the deployment, not by this code (see `DOCUMENTATION.md`).
* **Multi-factor beyond e-mail** - the second step is an e-mailed code, as the handout
  requires. There is no SMS, no authenticator app and no hardware token.
* **Rate limiting at the network edge** - blocking happens inside PHP, in `ip_blocks`,
  because there is no reverse proxy on a XAMPP laptop.
* **Payment data** - the system never collects card numbers, so there is nothing to reach
  for PCI DSS. The privacy note in the report explains the same boundary.
* **Real e-mail delivery in the demonstration** - SMTP is switched off in the sample
  configuration, so codes are written to `C:\xampp\velocity_logs\mail.log` instead of being
  sent. The real `config.php` is never committed.

## Known limits of a student project

* The encryption key and the database password live in one file on one laptop. A real
  deployment would keep them in a secrets manager.
* The monitoring script (`scripts/monitor.php`) is run by hand, from the command line. It
  is a demonstration of the detection logic, not a scheduled production job.
* The test records and the demonstration accounts are seeded data. They are documented in
  `docs/test_accounts.md` and they are meant to be visible to the panel.
