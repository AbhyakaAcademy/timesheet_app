# Abhyaka Academy Timesheet — Hostinger shared-hosting version

**No extra cost. No VPS. No new domain/link.** Rebuilt to fit Abhi's existing
**Premium Web Hosting** (PHP + MySQL) and to run on the subdomain he already
owns: **timesheet.abhyakaacademy.com** (`public_html/timesheet`).

Approved by Abhi 2026-11-22 18:50 PST: rebuild for the existing hosting,
do not pay anything extra.

## What this is

A plain PHP + MySQL app (no framework, no Node, no Django, no Postgres).
Same V1 spec as the preview app (`timesheet-app-2`, v12), verified against
its behaviour:

- Login-only landing page: light background, wide horizontal Abhyaka logo in
  the header, header + footer (+91-9441169690 / info@abhyakaacademy.com /
  abhyakaacademy.com), only Username / Password / Login, plus
  "Forgot password?" and "No account? Contact Rishika or Abhi".
- Accounts: Sakshi (₹200/hr, Kriyansh/Nitya Class 6 CBSE Maths Mon/Wed/Fri
  7:15 PM IST), Pritam (rate to be added, no class), **Riba** (R-I-B-A,
  Advika/Anika Grade 1 USA Basic Maths, rate to be added), Vikram (Finance),
  Rishika (Managing Director), Abhi (Owner). Test-only accounts:
  `test`, `test-vikram`, `test-rishika`, `test-abhi` — test data only.
- Tutor submit: date, student, class/board/subject, start/end time, topic,
  homework/test, attendance, note. Weekly missing check, month-end
  completeness check, own entries only.
- Approval in order Vikram → Rishika → Abhi, pay on the 5th. No step labels
  shown. Separate Approvals dashboard per approver (only their stage).
  Tutors see only an overall status: Submitted / Approved for pay on the 5th /
  Changes requested (comment only, no approver names).
- Finance totals hours × rate. Monthly pay summary at the top of Abhi's and
  Rishika's dashboards: total, per-tutor breakdown, Approved vs Still pending,
  pay date 5th, month selector. Pritam/Riba pay shows "Rate to be added".
- Pay rates changeable only by Rishika/Abhi, logged. Accounts creatable only
  by Rishika/Abhi, logged. Password change (current + new, min 8 chars).
  Forgot password: one-time code, single-use, 30 minutes, sent to the
  registered email when `mail_enabled` is on; when email is off, Rishika/Abhi
  give a temporary password from the Accounts tab instead (codes are stored
  hashed and cannot be read back by anyone).
  Admin reset by Rishika/Abhi, logged, forced change on next sign-in.
- No demo users, no fake stats, no SaaS marketing, no multi-tenancy,
  no GST invoices. Theme reused from the GitHub code review only
  (slate→blue→indigo, white cards, indigo focus); the GitHub app itself
  (Next.js + Django + Postgres) was NOT deployed.

## Files

```
timesheet-hostinger-build/
  README.md            this file
  DEPLOY.md            step-by-step Hostinger deploy (no live deploy done here)
  VERIFICATION.md      what was tested, and what is still missing for live
  schema.sql           MySQL schema (production)
  schema_sqlite.sql    SQLite schema (local testing only)
  seed.sql             roster seed — PLACEHOLDER passwords, replace privately
  seed.php             local seeding script (SQLite)
  inc/config.sample.php  copy to inc/config.php, fill in real DB credentials
  inc/db.php           PDO connection (MySQL prod / SQLite local)
  inc/auth.php         login, session, CSRF, forced password change
  inc/functions.php    totals, approvals, weekly/month completeness, roles
  public/index.php     the whole app (login, tutor, approvals, finance, accounts)
  public/assets/style.css
  public/assets/logo.png   real Abhyaka horizontal logo
  public/.htaccess
  tests/verify.php     automated checks run locally (see VERIFICATION.md)
```

## Quick local test (no Hostinger, no MySQL needed)

```bash
cd timesheet-hostinger-build
cp inc/config.sample.php inc/config.php
# edit inc/config.php: db_driver=sqlite, db_sqlite_path=data/timesheet.sqlite
php seed.php
php -S localhost:8000 -t public
# open http://localhost:8000 — sign in as test / ChangeMe123 (placeholder)
```

**Do NOT deploy live.** See DEPLOY.md for the launch checklist and
VERIFICATION.md for what is still missing (real passwords, Pritam/Riba rates,
email sending, QA sign-off, Abhi's final launch approval).
