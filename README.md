# AI Safe Space Driven Analysis Production

PHP 8 and MySQL application for the psychological assessment. The public site is `htdocs/`. Configuration, shared code, scoring, scripts, and logs sit outside that folder. The database name is `safe_space`. The sign-in heading stays “Safe Space AI-Driven Analysis”.

## Download and run

1. Download this folder.
2. Set up MySQL with `scripts/create_db_user.sql` and `schema.sql` (see Setup below).
3. Create the sample accounts: `php scripts/seed_sample_data.php`
4. Start the site:

   ```bash
   chmod +x safe-space.sh
   ./safe-space.sh
   ```

5. Open http://127.0.0.1:8765 and sign in with an account from `LOGINS.md`.

## Requirements

- PHP 8.0 or newer, with `pdo_mysql`
- MySQL 8 or MariaDB 10.4+
- A web server whose document root is `htdocs/`

## Setup

1. As a MySQL administrator, create the limited account. In `scripts/create_db_user.sql`, replace `REPLACE_WITH_A_STRONG_PASSWORD` with a password you choose. That text is a placeholder, not a working password. Then set `DB_PASS` to the same value. The application does not use the MySQL root account.

   ```bash
   mysql -u administrator -p < scripts/create_db_user.sql
   ```

   That account may `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `safe_space` only.

2. Import the tables with an account that can create tables:

   ```bash
   mysql -u administrator -p safe_space < schema.sql
   ```

   Tables: `users`, `overall_survey_responses`, `allocations`. Passwords are `password_hash()` values. `users.email` and `users.reg_number` are unique. `overall_survey_responses.user_id` is unique. `allocations.student_id` is unique and `allocations.counsellor_id` is indexed. Survey and allocation rows are removed when the related user is deleted.

   On a database created before the registration-ID index, run:

   ```sql
   ALTER TABLE users ADD UNIQUE KEY uq_users_reg_number (reg_number);
   ```

3. Copy `config/config.example.php` to `config/config.php` if needed. Leave the password empty in both files. Set the environment first:

   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`

   When a variable is unset, the value in `config/config.php` is used. `config/config.php` is listed in `.gitignore`.

4. Set the document root to `htdocs/`. `config/`, `includes/`, `scoring/`, `scripts/`, and `logs/` are not public pages. Each has an `.htaccess` that denies access if the document root is the project folder by mistake. An nginx example is `deploy/nginx.conf.example`.

5. Open the site and create accounts from Sign Up, or load the optional sample accounts (this does not run by itself):

   ```bash
   php scripts/seed_sample_data.php
   ```

   The script adds 15 students (`UAI05BT10001` through `UAI05BT10015`, emails `student01@example.com` through `student15@example.com`), counsellors `counsellor1@universalai.in`, `counsellor2@universalai.in`, and `counsellor3@universalai.in`, and the admin `admin@universalai.in` (stored as `faculty`). It allocates five students to each counsellor. A second run skips existing emails and registration IDs. New rows use the password `SamplePass1`. If a faculty row is still `root@universalai.in`, the script renames it to `admin@universalai.in`.

6. Scoring check, no database required:

   ```bash
   php scripts/score_selftest.php
   ```

## Testing

- `php scripts/score_selftest.php` checks the scoring bands and does not need MySQL.
- `php scripts/smoke_test.php http://127.0.0.1:8765` walks the site like a browser. The site must already be running. Nothing in the pages loads this script.
- Manual checks are in `docs/TEST_CHECKLIST.md`. The application record is `docs/CHANGELOG.md`.

## Deployment checklist

- Serve the site with HTTPS. HSTS is sent only when the request is HTTPS.
- PHP 8: `display_errors=0`, `log_errors=1`, `expose_php=0`. The built-in server needs `php -d expose_php=0`.
- File permissions: `config/config.php` readable by the PHP user only, `logs/` writable by that user, `htdocs/` not writable by that user.
- Document root is `htdocs/`, not the project folder.
- Turn off directory listings and the server version banner in the main server config (`ServerTokens Prod` on Apache, `server_tokens off` on nginx). `.htaccess` sets `Options -Indexes` and `ServerSignature Off`.
- Daily backup cron, for example `10 2 * * *`, running `scripts/backup_db.sh` with `DB_USER` and `DB_PASS` set. Dumps are written under `logs/backups/`.

## What the site does

Students sign the consent form, pass a 30-second instruction wait, then answer 96 questions: DASS-21, BFI-44, EQ-SQ, and Home Adjustment. Counsellors see only allocated students. Admins allocate counsellors and open reports. Cohort means on the counsellor dashboard and the reports page are one row per school (`users.department`), course, and batch. A counsellor’s means use only that counsellor’s allocated students.

A student registration ID must match `UAI` + two digits + two letters + five digits, for example `UAI05BT12555`. New student accounts default to academic year 2025-2026 and batch 2025-2029. An email address does not have to be a university address.

## Layout

| Path | Role |
| --- | --- |
| `htdocs/` | Pages. Stylesheet `assets/css/app.css`, script `assets/js/app.js`, images in `assets/img/` (`college_logo.png`, `uai_logo.png`, `mascot.png`) |
| `config/config.php` | Database settings, overridden by environment variables |
| `includes/` | Bootstrap, database, session, CSRF, `login_throttle.php`, header, footer, survey runner |
| `docs/CHANGELOG.md` | Application record |
| `docs/TEST_CHECKLIST.md` | Manual checks |
| `scoring/` | DASS-21, BFI-44, EQ-SQ, Home Adjustment |
| `scripts/create_db_user.sql` | Limited database account |
| `scripts/seed_sample_data.php` | Optional sample accounts |
| `scripts/backup_db.sh` | `mysqldump` backup |
| `scripts/score_selftest.php` | Scoring checks |
| `scripts/smoke_test.php` | Browser-style checks. Run it yourself; the site does not load it |
| `deploy/nginx.conf.example` | nginx document root and denials |
| `logs/app.log` | Errors. Rotates to `app.log.1` after 1 MB. Not shown to visitors |
| `schema.sql` | The three tables |

A signed-in session ends after 60 minutes without a request.
