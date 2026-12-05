# Application record

This folder is AI Safe Space Driven Analysis Production. It is a PHP 8 and MySQL application. Public pages live in `htdocs/`. Configuration, shared code, scoring, scripts, and logs sit outside that folder. The database name is `safe_space`. The sign-in heading is “Safe Space AI-Driven Analysis”.

Roles are student, counsellor, and admin. The Admin sign-up option is stored as `faculty`. A stored `admin` value is also accepted on admin pages.

## Student path

consent → details → instructions → Section 1 DASS-21 → Section 2 BFI-44 → Section 3 EQ-SQ → Section 4 Home Adjustment → review → submit → results.

Each Next writes the answer into `overall_survey_responses`. One row per student. The stored value is the exact answer for each of the 96 questions. `submit_survey.php` sets `completed = 1` and opens `survey_success.php`. `student_results.php` redirects there.

The instruction page keeps Start disabled for 30 seconds. The server refuses an early POST. Question pages show progress only. A question time is stored only when it is between 1 and 299 seconds.

Student results show Completed or Not completed, the submission date, and the four section names: Emotional well-being, Personality assessment, Social and emotional skills, and Family environment. They do not show subscale, trait, EQ, SQ, or home scores.

## Scoring

`scoring/` holds the bands. DASS-21 items are questions 1–21. Each subscale sum is multiplied by 2. Bands are 0–9 Normal, 10–13 Mild, 14–20 Moderate, 21–27 Severe, and 28 or more Extremely Severe. BFI-44 is questions 22–65. EQ is 66–73 and SQ is 74–81. Home Adjustment is the sum of questions 82–96.

## Reports and means

`student_report.php` is the counsellor and admin psychological report. It checks the allocation for a counsellor. It keeps the on-screen view, Download PDF, Download Excel, and Print. The question list is the stored score for each of the 96 questions, not a mean.

The sentences under each band state the band name. A separate interpretation text for each band was not included with this project, so those sentences were not replaced.

The counsellor dashboard and `admin_reports.php` show cohort means with a School column. Each row is one school (`users.department`), course, and batch. Filters stay selected. Pending status produces no mean rows. A counsellor’s means and course/batch lists use only allocated students.

## Accounts

Sign-up is open for student, counsellor, and admin. Passwords are 8–72 characters and are stored with `password_hash()`. A student registration ID must match `^UAI[0-9]{2}[A-Z]{2}[0-9]{5}$`. A bad ID shows “Registration ID must look like UAI05BT12555.” A duplicate email or registration ID shows “An account with this email or Reg ID already exists. Please log in.” An email address does not have to belong to the university.

New student forms default to academic year 2025-2026 and batch 2025-2029. Batch choices are 2021-2025, 2022-2026, 2023-2027, 2024-2028, and 2025-2029.

Unknown email and a wrong password share the message “The email or password is not correct.” Five failures for the same email or the same IP within 15 minutes lock that key for 15 minutes. Counts are in `logs/login_attempts.json`.

`scripts/seed_sample_data.php` can create 15 students, 3 counsellors, and 1 admin (`admin@universalai.in`). It does not run unless someone starts it. It skips existing emails and registration IDs and renames a faculty address `root@universalai.in` to `admin@universalai.in`.

## Production controls

- Database host, port, name, user, and password come from the environment, then from `config/config.php`. The example file has an empty password. The application user is `safe_space`, created by `scripts/create_db_user.sql` with `SELECT`, `INSERT`, `UPDATE`, and `DELETE` only.
- `display_errors` is off and `log_errors` is on. Visitors see `error.php` with no stack trace and no SQL. `logs/app.log` rotates at 1 MB.
- Sessions use HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, a new id on sign-in, a 60-minute idle timeout, and a full destroy on sign-out. Sign-out is a POST with the CSRF token.
- Every POST checks the CSRF token, including sign-in, sign-up, and sign-out.
- A student cannot open another student’s report, export, or `get_students.php` payload. Those pages require counsellor or admin, and a counsellor must be allocated to that student.
- Answers are checked against the scale on the server. Queries use prepared statements. Page output is escaped. There is no file upload.
- Response headers: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: same-origin`, and a Content-Security-Policy that allows the current fonts and icons. HSTS is sent only on HTTPS.
- `scripts/backup_db.sh` writes a `mysqldump` under `logs/backups/`.

## Pages

| File | Role |
| --- | --- |
| `htdocs/index.php` | Sign-in |
| `htdocs/auth.php` | Sign-in controller |
| `htdocs/signup.php` | Registration |
| `htdocs/logout.php` | Sign-out |
| `htdocs/consent.php` | Consent |
| `htdocs/details.php` | Profile hand-off |
| `htdocs/instruction.php` | Timed instructions |
| `htdocs/section1_dass.php` through `htdocs/section4_home.php` | The 96 questions |
| `htdocs/section1_instruction.php` through `htdocs/section4_instruction.php` | Section instructions |
| `htdocs/review.php`, `htdocs/submit_survey.php` | Review and confirm |
| `htdocs/survey_success.php` | Student results |
| `htdocs/student_dashboard.php` | Student home |
| `htdocs/admin_dashboard.php`, `htdocs/admin_allocate.php`, `htdocs/admin_reports.php` | Admin |
| `htdocs/counsellor_dashboard.php` | Counsellor |
| `htdocs/student_report.php` | Psychological report |
| `htdocs/export_times.php` | Question-time workbook |
| `htdocs/get_students.php` | Allocated-student JSON |
| `htdocs/error.php` | 403, 404, and 500 |
| `htdocs/assets/img/college_logo.png`, `htdocs/assets/img/uai_logo.png`, `htdocs/assets/img/mascot.png` | Images |
| `htdocs/assets/css/app.css`, `htdocs/assets/js/app.js` | Stylesheet and page script |
| `includes/login_throttle.php` | Sign-in lockout |
| `docs/TEST_CHECKLIST.md` | Manual checks |
