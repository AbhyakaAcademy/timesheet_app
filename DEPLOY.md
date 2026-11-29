# Deploy to Hostinger — timesheet.abhyakaacademy.com

**Status: NOT deployed. Do not deploy without Abhi's separate launch approval,
after Tara's QA sign-off on the final build.**

## 1. Prepare (in hPanel, read-only until Abhi approves the launch)
1. hPanel → Databases → MySQL → create a database, e.g. `u668401370_timesheet`,
   and a user with full rights on it. Note the host (usually `localhost`),
   database name, username and password — keep the password in the Secure
   Vault, never in chat or in a committed file.
2. No new subdomain, domain or hosting plan is needed. The subdomain
   `timesheet.abhyakaacademy.com` already exists (created 2026-08-16) and
   points to `public_html/timesheet`. Using it costs nothing extra.
   Plan on record: Premium Web Hosting, 25 websites max (1 in use),
   no subdomain limit shown, no VPS included.

## 2. Upload
1. Upload the contents of this folder so that:
   - `public/index.php`, `public/assets/`, `public/.htaccess` go into
     `public_html/timesheet/` (the web root — this is what visitors see)
   - `inc/` goes **one level above** the web root if Hostinger allows it
     (e.g. `domains/abhyakaacademy.com/timesheet-inc/`), and update the
     `require_once` paths in `public/index.php` accordingly. If that is not
     possible, keep `inc/` inside `public_html/timesheet/` — it contains no
     credentials by itself (config.php does), and `.htaccess` blocks dotfiles,
     but keeping it above the web root is safer.
2. Copy `inc/config.sample.php` → `inc/config.php` on the server and fill in
   the real MySQL host/name/user/password. Never upload a config.php with
   real credentials to git or to chat.

## 3. Database
```bash
mysql -u <user> -p <database> < schema.sql
mysql -u <user> -p <database> < seed.sql   # roster only; placeholder hashes
```
Then, privately, set a real temporary password for each real account
(Sakshi, Pritam, Riba, Vikram, Rishika, Abhi) — e.g. via the Accounts tab
once Abhi can sign in, or with a one-off `password_hash()` update.
Every account starts with `must_change_password=1`, so each person sets
their own password on first sign-in. **Delete or disable the four test
accounts (`test`, `test-vikram`, `test-rishika`, `test-abhi`) before go-live,
or keep them only if Abhi explicitly approves a test-live period.**

## 4. Email (forgot password, live only)
- Set `mail_enabled=true` in `inc/config.php` and confirm Hostinger can send
  from `info@abhyakaacademy.com` (the Starter Business Email on the account).
- Until email is verified working, use the admin reset in the Accounts tab:
  Rishika/Abhi set a temporary password privately; the user is forced to
  set their own on next sign-in.
- Test the forgot-password flow end to end on the live subdomain before
  telling tutors about it.

## 5. Launch checklist (all must be true)
- [ ] Tara QA sign-off: all sections Pass on the final build
- [ ] Abhi's separate approval for this one launch
- [ ] Real temporary passwords set privately for all 6 real accounts
- [ ] Pritam and Riba pay rates confirmed (Rishika, 25 Nov) or left as
      "Rate to be added" — never invented
- [ ] Test accounts removed/disabled (unless Abhi approves test-live)
- [ ] Forgot-password email tested, or the Rishika/Abhi pass-on flow agreed
- [ ] First sign-in by each tutor checked; no entries/pay in production yet
- [ ] November pay on 5 Dec still uses the manual Rishika-verified list —
      this system captures December onward (backfill only if Rishika verifies
      each entry)
