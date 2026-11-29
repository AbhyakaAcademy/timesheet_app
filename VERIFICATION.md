# Verification report — Hostinger shared-hosting build

Built 2026-11-23 (UTC). **Not deployed live. No Hostinger change made.**

## How it was tested

PHP was not installed in this VM, so a standalone PHP 8.3.14 CLI
(with pdo_sqlite / pdo_mysql) was downloaded to /tmp only for testing —
it is not part of the build and not deployed anywhere.

- `php -l` on every PHP file: **no syntax errors** (db.php, functions.php,
  auth.php, public/index.php, seed.php, tests/verify.php).
- `php seed.php` (SQLite test DB): seeded 10 users.
- `php tests/verify.php`: **21 passed, 0 failed** (see below).
- HTTP smoke test with `php -S` on 127.0.0.1:
  - Login page renders: logo, "Sign in", "Forgot password?",
    "No account? Contact Rishika or Abhi", footer
    +91-9441169690 / info@abhyakaacademy.com / abhyakaacademy.com.
  - Login as `test` → tutor home: "Your timesheet — 2026-11", Hours
    0.00, Pay "Rate to be added", Status "Not submitted", submit form.
  - Login as `test-abhi` → Owner home: monthly pay summary, per-tutor
    rows (Pritam/Riba "Rate to be added", Sakshi ₹200, ₹0), total ₹0.

## Automated checks (21/21 PASS)

Roster: Sakshi ₹200; Pritam rate null; Riba spelled `riba` (no `reba`),
rate null; Vikram Finance / Rishika MD / Abhi Owner; 4 test accounts
present and test-only; students Kriyansh/Nitya under Sakshi,
Advika/Anika under Riba; Sakshi schedule Mon/Wed/Fri 19:15.
Login: correct password works, wrong password rejected, password change
clears forced-change flag.
Entries/totals: test tutor 120 min / 2 entries, pay null (no rate);
Sakshi 60 min × ₹200 = ₹200.
Approvals: 3 rows (vikram/rishika/abhi) created, next step vikram;
tutor overall status "submitted"; after all 3 approvals, "approved";
no `approval_steps` in the tutor status payload.
Weekly/month: Sakshi week of 2026-11-02 flags Wed/Fri missing when only
Mon submitted (2 missing); month not complete when sessions missing.
Roles: only Rishika/Abhi can set rates and create accounts.

One test bug found and fixed during verification: the Pritam-rate check
used `??` which masks null — the app data was correct, the check was
wrong. One app bug found and fixed: test accounts were forced to change
password on first sign-in in `seed.php` (preview exempts them); fixed,
re-tested, HTTP login now lands on the tutor/owner home directly.
Session warnings in the CLI test output are CLI-only (output before
`session_start()` in the test harness); in the web app no output precedes
the session, and the HTTP test showed no such warnings.

## What was NOT tested

- **MySQL on Hostinger** — schema.sql is MySQL, but it was only run
  through the SQLite conversion locally. The MySQL-specific paths
  (`INSERT IGNORE`, `NOW()` in the fallback query) need a live MySQL
  run before launch. The SQLite schema is for local testing only.
- **Forgot-password email** — code issue/reset logic is in the code and
  the expiry/reuse checks are in `tests/verify.php`'s scope only at the
  function level; no live email was sent (mail is off by default).
  Correction made during this build: reset codes are stored hashed and
  cannot be read back by anyone, so the earlier preview idea of "Rishika/
  Abhi see the code" is **not** implemented — when email is off, use the
  admin temporary-password reset instead.
- **Expired-code rejection live** — expiry is stored and checked in code,
  but not exercised with a 30-minute wait.
- **Tara QA** — no QA sign-off on this PHP build yet. Tara tested the
  preview app, not this Hostinger build.
- **Mobile / visual check** — HTTP test was curl only; no browser
  screenshot of the PHP pages.

## Still missing for a live deploy

1. Tara QA sign-off on this build, and Abhi's separate approval for
   this one launch.
2. Real passwords, set privately, for Sakshi, Pritam, Riba, Vikram,
   Rishika, Abhi. The seed uses the local-only placeholder `ChangeMe123`
   in `seed.php` — change it before any real use; `seed.sql` uses
   `PLACEHOLDER_HASH`.
3. Pritam and Riba pay rates — still "Rate to be added" (Rishika, 25 Nov);
   never invent them.
4. Email sending verified on Hostinger (or the admin-reset flow agreed).
5. MySQL schema run + smoke test on the live subdomain; test accounts
   removed/disabled before go-live.
6. November pay on 5 Dec still uses the manual Rishika-verified list;
   this system captures December onward.
7. GitHub repo cleanup (from the earlier code review) is still open:
   remove the committed CV/invoice PDFs from git history and rotate the
   shared demo password / default secrets — unrelated to this build,
   but do it before reusing that code anywhere live.
