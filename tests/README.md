# Tests

Two files, no framework, no Composer. Both run from the project folder with the PHP
binary that ships with XAMPP.

| File | What it proves | Needs Apache? |
|---|---|---|
| `validate_test.php` | the rule functions in `php/validate.php` and the AES-256 round trip in `php/crypto.php` - 42 assertions | no |
| `http_smoke.php` | the running server: public pages answer, the CAPTCHA is a real PNG, the security headers are sent, protected pages stay closed, `config.php` is never served - 27 checks | **yes** |
| `run.php` | the two files above, one command; `--http` includes the smoke test | only with `--http` |

## Run them

```
C:\xampp\php\php.exe tests\validate_test.php
C:\xampp\php\php.exe tests\http_smoke.php

C:\xampp\php\php.exe tests\run.php
C:\xampp\php\php.exe tests\run.php --http
```

Every file prints `[PASS]` or `[FAIL]` per case and ends with a count; the exit code is 0
only when nothing failed. `http_smoke.php` and `run.php` read `base_url` from the private
`config.php`, so they talk to whatever address the system is really served from.

## What the tests found

The suite was written on 3 December 2026 and it did its job immediately - three real bugs
came out of it:

1. **Birthday off by one year.** `age_from_birthdate()` built the birth date with the
   current time on it and compared it with midnight, so a rider was one year younger for
   the whole of their birthday and an 18th birthday was still refused. Both sides are now
   compared at midnight.
2. **Compound names were refused.** The Title Case rule demanded lower case after the first
   letter, so `O'Brien` and `Cruz-Reyes` were rejected while `Dela Cruz` passed. A capital
   is now allowed after an apostrophe or a hyphen, and `JoHn` is still refused.
3. **`X-Powered-By: PHP/8.0.30`** was still being announced on every response because
   `expose_php` is on in a stock XAMPP. The header is removed in `php/bootstrap.php`.

## Notes

* `_` files such as `docs/_handout_ref.txt` are scratch and are listed in `.gitignore`.
* The smoke test never signs in, so it needs no account: it only proves the public side and
  that the protected side is closed to an anonymous visitor. The full sign-in, lockout and
  recovery flows are demonstrated live (see `docs/demo_checklist.md` and
  `docs/test_evidence.md`).
* `change_password.php` answers an anonymous visitor with a redirect to
  `forgot_password.php`, not `login.php`: that is the documented flow (Appendix D), and the
  smoke test checks for it on purpose.
