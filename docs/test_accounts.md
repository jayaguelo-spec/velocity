# Test Accounts

Handout §16.2 requires "one admin and two users, with known passwords and inboxes you can open on demo day".
All four accounts below are verified (`is_verified = 1`), unlocked, and deliver their OTP and alert emails to the
same Gmail inbox through plus-address aliases.

## Accounts

| Role | Username | ID Number | Password | Email (OTP + alerts) |
|---|---|---|---|---|
| Admin | `admin` | `0000-0001` | `Admin#Velocity2026` | jay.aguelo@csucc.edu.ph |
| User 1 | `user017` | `0000-0017` | `Rider#Velocity26` | jay.aguelo+user1@csucc.edu.ph |
| User 2 | `user018` | `0000-0018` | `Rider#Velocity27` | jay.aguelo+user2@csucc.edu.ph |
| User 3 | `user019` | `0000-0019` | `Rider#Velocity28` | jay.aguelo+user3@csucc.edu.ph |

All passwords are bcrypt-hashed in the database and pass the fixed minimum of 8 characters with a **Strong**
rating (12+ characters, four character classes).

## Security answers (Forgot Password flow)

Each account picks its own three questions at registration; these demo accounts use Q3, Q6 and Q8:

* Q3 — Who was your favorite teacher in high school?
* Q6 — What was the first song you learned by heart?
* Q8 — What dish did you cook for the first time?

| Account | Q3 | Q6 | Q8 |
|---|---|---|---|
| `user017` | Mrs Santos | Bahay Kubo | Adobo |
| `user018` | Mr Reyes | Twinkle Twinkle | Sinigang |
| `user019` | Mrs Lim | Bahay Kubo | Pancit |

Answers are stored as bcrypt hashes of the lowercase value, exactly like registration does.

## Where these records live

`bikerental_db.sql` in the repository root is a real `mysqldump` of the running system, so importing it
re-creates these accounts and the rest of the demo data in one step:

| Table | Rows |
|---|---|
| `users` | 5 (admin + the four riders above) |
| `security_answers` | 12 (three per rider) |
| `otp_codes` | 19 |
| `activity_log` | 328 |
| `password_history` | 5 |
| `security_flags` | 6 |
| `ip_blocks` | 6 (all already expired) |
| `bikes` | 4 |
| `rentals` | 1 |

## Notes for demo day

* The admin account is created in the database (`scripts/create_admin.php`), never through the registration form, as §13.1 requires. It has no security answers, so use `user017` for the Forgot Password demonstration.
* The admin logs in through the same two-step log-in as everybody else: password, then the OTP emailed to the address above.
* `jay.aguelo+user1@csucc.edu.ph` and `jay.aguelo+user2@csucc.edu.ph` land in the same inbox as `jay.aguelo@csucc.edu.ph`; the `To:` line still shows which account the code belongs to.
* If an alias ever fails to arrive, edit that account's email to another inbox you can open — the address only has to be unique inside the system.
* These are throw-away demo credentials. Rotate them before submission if the repository is ever made public.
