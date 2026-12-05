# Test checklist

Run `php scripts/score_selftest.php` first. It does not need MySQL. Then import `schema.sql`, set `DB_PASS` for the `safe_space` account, and use a browser. `php -l` has been run on every PHP file in this folder.

## Accounts

- [ ] The sign-in page shows the heading “Safe Space AI-Driven Analysis”. The browser title contains “AI Safe Space Driven Analysis Production”.
- [ ] The footer reads “© 2026 Universal Ai University. All rights reserved.” The help line uses support@universalai.in. Consent names Universal Ai University and support@universalai.in.
- [ ] A new student form selects academic year 2025-2026 and batch 2025-2029.
- [ ] A student registration ID must look like UAI05BT12555. A bad format shows “Registration ID must look like UAI05BT12555.” Any email domain is accepted.
- [ ] Sign up a student with every student field. Sign in on the Student button. Sign out, then sign in again. A second sign-in in the same browser does not show “Something went wrong”.
- [ ] Sign up the same email a second time. The form shows “An account with this email or Reg ID already exists. Please log in.” A password shorter than 8 characters is rejected. A bad email is rejected. A real database failure still shows the generic error page.
- [ ] Empty login has its own message. An unknown email and a wrong password both show “The email or password is not correct.” The page does not show a SQL error.
- [ ] After five bad passwords for one email, the next attempt shows “Too many sign-in attempts. Please try again later.”
- [ ] Wrong role shows the role error and does not sign in. Admin is stored as `faculty`.
- [ ] Sign out is a POST. Opening `logout.php` in the address bar does not end the session.
- [ ] `php scripts/seed_sample_data.php` creates the sample accounts only when you run it. A second run skips existing emails and registration IDs. The admin address is admin@universalai.in. The shared sample password is SamplePass1.

## Student

- [ ] Dashboard shows name, registration id, course, batch, academic year, 96 questions, 4 sections, and 20–25 minutes.
- [ ] Start opens the consent form. Decline returns to the dashboard. Continue without the checkbox does not proceed.
- [ ] After agreeing, the next screen is the assessment instructions (details are loaded in between, with no extra form). Start stays disabled for 30 seconds and shows a countdown. Posting early is refused. After 30 seconds, Start opens Section 1 instructions.
- [ ] Section 1 instructions show the 0–3 DASS scale. Questions 1–21 use that wording. Question 1 has no Previous. Next is unavailable until an option is chosen. Question 21 opens Section 2 instructions. Question pages show progress only. They do not show a countdown.
- [ ] Section 2 is 44 BFI statements, questions 22–65, scale 1–5. Previous on question 22 returns to question 21. Question 65 opens Section 3 instructions.
- [ ] Section 3 is 16 EQ-SQ statements, questions 66–81. Previous on question 66 returns to question 65. Question 81 opens Section 4 instructions.
- [ ] Section 4 instructions show the 0–4, 5–9, and 10–15 home bands. Questions 82–96 are True / Not True. Question 96 goes to review.
- [ ] Review shows the eight profile fields and a count per section. Submit shows the same percent. Confirm opens the results page.
- [ ] Results show Completed or Not completed, and the four section names only: Emotional well-being, Personality assessment, Social and emotional skills, Family environment. They do not show subscale names, trait names, EQ, SQ, home bands, or any score.
- [ ] The dashboard then shows the assessment as completed, and opening a section URL returns to results.
- [ ] My Results in the sidebar opens the same page.
- [ ] A signed-in student who opens another student’s id on `student_report.php`, `export_times.php`, or `get_students.php` is refused.

## Admin (`faculty`)

- [ ] Dashboard lists students and the four counts. Search, course, batch, and status filters change the list and stay selected. Reset clears them.
- [ ] View shows profile and survey status and does not show a password.
- [ ] Edit changes name, email, registration number, course, department, and batch. A duplicate email or Reg ID is refused. A registration ID that is not the UAI pattern is refused. Course, department, and batch must be one of the sign-up values.
- [ ] Delete asks for confirmation, then removes the student, their survey, and their allocation.
- [ ] Allocate lists counsellors, not the admin address. The admin account is admin@universalai.in.
- [ ] Allocate replaces the counsellor and shows a success message. The four allocation counts update.
- [ ] Reports shows completion counts, filters, View Report, and Export Time. Mean scores are one row per school, course, and batch inside those filters, with a School column. Pending shows no mean rows. Export Time is unavailable until the survey is completed.
- [ ] Export to Excel downloads Q1–Q96 seconds, average, total minutes, and the summary block.

## Counsellor

- [ ] Dashboard shows only allocated students, the four counts, and at most five recent rows. Cohort means are limited to those allocated students, follow the course and batch filters, and show one row per school, course, and batch.
- [ ] My Students filters by name, course, batch, and status. The chosen filters stay selected. Export uses that filter.
- [ ] View Report opens the psychological report for an allocated student, including the integrated summary, the category scores, and the exact score of each of the 96 questions. The report does not show mean scores. Download PDF and Download Excel save that report and leave the on-screen view in place. Print prints the page. Another student's id in the URL is refused.
- [ ] Export Time for an allocated completed student downloads one row. Another student's id is refused.
- [ ] `get_students.php` returns a JSON list of that counsellor's students (`id`, `full_name`, `reg_number`, `email`) and does not return another counsellor's list.

## Report bands to spot-check

Use a completed test student and compare the report with `scoring/`.

- [ ] DASS: all zeros is Normal. A subscale raw sum of 7 (doubled score 14) is Moderate. Doubled score 28 or more is Extremely Severe.
- [ ] Home: total 4 is Healthy Adjustment, 5 and 9 are Mild Concerns, 10 is Significant Difficulties.
- [ ] EQ or SQ of 18 is Low, 19 is Moderate, 31 is High.
- [ ] BFI High / Moderate / Low follows a 1–5 mean of 3.5 / 2.5.
- [ ] The interpretation under each band is still the band-name sentence until a separate interpretation text is supplied.

## Failure behaviour

- [ ] Stop MySQL and sign in. The visitor sees "Something went wrong". `logs/app.log` contains the database exception. The page does not include the SQL text or a stack trace.
- [ ] A POST with no CSRF token returns the access-denied page, including sign-up and sign-out.
- [ ] Response headers include `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, and `Content-Security-Policy`. `Strict-Transport-Security` appears only on HTTPS.
- [ ] `config/config.example.php` has an empty password. `config/config.php` is not web-readable.
