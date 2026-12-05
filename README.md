# AI Safe Space Driven Analysis Production

This is the psychological assessment site. The sign-in heading is “Safe Space AI-Driven Analysis”. The database name is `safe_space`.

Downloading this repository gives you the program only. It does not copy anyone else’s database. Each computer creates its own empty database, then people sign up on that computer, or you load the sample accounts below.

## What you need

- PHP 8.0 or newer, with the `pdo_mysql` extension
- MySQL 8 or MariaDB 10.4 or newer
- The `mysql` command available in the terminal

Check both:

```bash
php -v
php -m | grep pdo_mysql
mysql --version
```

## 1. Download

Download the zip from GitHub and unzip it, or clone the repository:

```bash
git clone https://github.com/aymishra-core/SafeSpace.git
cd SafeSpace
```

These files are at the top of the folder:

| File | What it is |
| --- | --- |
| `safe-space.sh` | Starts the website |
| `LOGINS.md` | Sample account emails and the sample password |
| `README.md` | This guide |
| `htdocs/` | The website pages |
| `schema.sql` | The empty tables |
| `scripts/create_db_user.sql` | Creates the database and the database user |
| `scripts/seed_sample_data.php` | Optional sample accounts. It does not run by itself |

## 2. Choose the database password

The application password and the sample-account password are different.

| Password | Where it is set | Who uses it |
| --- | --- | --- |
| Database password | You type it into `scripts/create_db_user.sql`, then put the same value in `DB_PASS` | MySQL. You choose it. It is not stored in this repository |
| Sample account password | Already set by the seed script | The website. It is `SamplePass1` for every sample account |
| A person’s own password | Typed on the Sign Up page | That person’s website login. 8 to 72 characters |

Open `scripts/create_db_user.sql` and replace both copies of `REPLACE_WITH_A_STRONG_PASSWORD` with the database password you choose. That placeholder is not a working password.

## 3. Create the empty database

`administrator` below means your MySQL admin account, often `root`. The application does not log in as that admin. It uses a limited user named `safe_space`.

From the project folder:

```bash
mysql -u administrator -p < scripts/create_db_user.sql
mysql -u administrator -p safe_space < schema.sql
```

The first command creates the database `safe_space` and the user `safe_space`. That user may only `SELECT`, `INSERT`, `UPDATE`, and `DELETE`. The second command creates three empty tables: `users`, `overall_survey_responses`, and `allocations`. No students, counsellors, surveys, or passwords are imported from any other computer.

If MySQL says the user already exists, the database was created on this computer before. Importing `schema.sql` again is only for a new empty database.

## 4. Tell the app the database password

Leave the password in `config/config.example.php` empty. Set it in the terminal for this session:

```bash
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME=safe_space
export DB_USER=safe_space
export DB_PASS='the-password-you-chose'
```

Use the same password you wrote into `scripts/create_db_user.sql`. A new terminal needs these `export` lines again before the seed script or `safe-space.sh`.

If you want a config file as well, copy the example and still leave its password empty:

```bash
cp config/config.example.php config/config.php
```

`config/config.php` is ignored by git. Do not put a real password in it if you commit the project.

## 5. Load the sample accounts, or skip this

This step is optional. The website never runs it for you.

```bash
php scripts/seed_sample_data.php
```

Every new sample account gets the password `SamplePass1`. Running the script again skips emails and registration IDs that already exist.

| Role button on the sign-in page | Email | Registration ID |
| --- | --- | --- |
| Admin | admin@universalai.in | UAI00AD00001 |
| Counsellor | counsellor1@universalai.in | UAI00CR00001 |
| Counsellor | counsellor2@universalai.in | UAI00CR00002 |
| Counsellor | counsellor3@universalai.in | UAI00CR00003 |
| Student | student01@example.com | UAI05BT10001 |
| Student | student02@example.com through student15@example.com | UAI05BT10002 through UAI05BT10015 |

Students 1–5 are allocated to counsellor 1, students 6–10 to counsellor 2, and students 11–15 to counsellor 3. The same list is in `LOGINS.md`.

Skip this step if you only want accounts created from the Sign Up page.

## 6. Start the website

From the project folder:

```bash
chmod +x safe-space.sh
./safe-space.sh
```

Leave that terminal open. Open http://127.0.0.1:8765 in a browser. Stop the site with Control-C in that terminal.

`safe-space.sh` must stay next to the `htdocs/` folder. The page files are served from `htdocs/`.

## 7. Sign in

On the home page, choose Student, Counsellor, or Admin, then enter the email and password.

- Sample accounts use `SamplePass1` and the role button in the table above.
- An account you created uses the password from Sign Up and the role you picked there.
- Admin on the sign-in page is stored in the database as `faculty`.
- Unknown email and wrong password show the same message: “The email or password is not correct.”
- Five failed attempts for the same email or the same computer lock sign-in for 15 minutes.
- There is no password-reset email. Forgot Password on the page does not send a message.

## 8. Sign up a real account

Open Sign Up. The email does not have to be a university address. The password must be 8 to 72 characters.

A student registration ID must look like `UAI05BT12555`: `UAI`, two digits, two letters, five digits. A bad ID shows “Registration ID must look like UAI05BT12555.” A duplicate email or registration ID shows “An account with this email or Reg ID already exists. Please log in.”

A new student form starts with academic year 2025-2026 and batch 2025-2029. You can change both before submitting.

## 9. What each person does on the site

**Student**

1. Sign the consent form.
2. Fill in the details page.
3. Read the instructions. Start stays off for 30 seconds, and the server refuses an early submit.
4. Answer the 96 questions in four parts: emotional well-being, personality, social and emotional skills, and family environment.
5. Review, then submit. A finished survey cannot be edited.
6. The results page shows whether the survey is completed, the date, and the four section names. It does not show scores.

**Counsellor**

Sign in with the Counsellor button. The dashboard lists only students allocated to that counsellor. Reports, the mean-score table, and a single-student export follow the same limit. The mean-score table has one row per school, course, and batch. School is the student’s department.

**Admin**

Sign in with the Admin button. The admin allocates each student to one counsellor and can open any student report. Cohort means are grouped by school, course, and batch.

**Reports**

A counsellor or admin report shows the stored answer for each of the 96 questions. Download PDF, Download Excel, and Print are on that report. A student cannot open another student’s report, export, or student list.

## 10. Each computer has its own data

The zip does not contain survey answers, users, or the database password from the computer that published this repository. After setup, this computer’s `safe_space` database holds only what was signed up or seeded here. Another download on another computer starts empty again.

Backups made by `scripts/backup_db.sh` stay on the computer that ran the script, under `logs/backups/`.

## Folder map

| Path | Role |
| --- | --- |
| `htdocs/` | Pages. Stylesheet `assets/css/app.css`, script `assets/js/app.js`, images in `assets/img/` (`college_logo.png`, `uai_logo.png`, `mascot.png`) |
| `config/config.example.php` | Database settings with an empty password. Environment variables override it |
| `config/config.php` | Optional local copy. Not committed |
| `includes/` | Shared application code, including sessions, CSRF, and sign-in lockout |
| `scoring/` | Score calculations for the four instruments |
| `schema.sql` | The three empty tables |
| `scripts/create_db_user.sql` | Database and limited user |
| `scripts/seed_sample_data.php` | Optional sample accounts |
| `scripts/backup_db.sh` | Database backup. Requires `DB_USER` and `DB_PASS` |
| `scripts/score_selftest.php` | Scoring check. No database required |
| `scripts/smoke_test.php` | Walks a site that is already running. The pages do not load it |
| `docs/TEST_CHECKLIST.md` | Manual checks |
| `docs/CHANGELOG.md` | Application record |
| `deploy/nginx.conf.example` | Example nginx site |
| `logs/app.log` | Errors on this computer. Not shown to visitors |

A signed-in session ends after 60 minutes without a request.

## Checks

```bash
php scripts/score_selftest.php
php scripts/smoke_test.php http://127.0.0.1:8765
```

The smoke test needs the site to be running already. Manual checks are in `docs/TEST_CHECKLIST.md`.

## Putting it on a server

- Serve the site with HTTPS. The strict transport header is sent only on HTTPS.
- PHP settings: `display_errors=0`, `log_errors=1`, `expose_php=0`.
- The document root is `htdocs/`, not the project folder. `config/`, `includes/`, `scoring/`, `scripts/`, and `logs/` are not public pages.
- `config/config.php` is readable by the PHP user only. `logs/` is writable by that user. `htdocs/` is not writable by that user.
- Turn off directory listings and the server version banner in the main server config (`ServerTokens Prod` on Apache, `server_tokens off` on nginx).
- A daily backup can run `scripts/backup_db.sh` with `DB_USER` and `DB_PASS` set. One example time is 02:10.
