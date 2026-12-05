# Logins

These accounts are created only when you run `php scripts/seed_sample_data.php`. They are not created when the site starts.

Every sample account uses the password `SamplePass1`.

Sign in at http://127.0.0.1:8765 after `./safe-space.sh`. Choose the matching role button.

| Role button | Email | Reg ID |
| --- | --- | --- |
| Admin | admin@universalai.in | UAI00AD00001 |
| Counsellor | counsellor1@universalai.in | UAI00CR00001 |
| Counsellor | counsellor2@universalai.in | UAI00CR00002 |
| Counsellor | counsellor3@universalai.in | UAI00CR00003 |
| Student | student01@example.com | UAI05BT10001 |
| Student | student02@example.com through student15@example.com | UAI05BT10002 through UAI05BT10015 |

Students 1–5 are allocated to counsellor 1, students 6–10 to counsellor 2, and students 11–15 to counsellor 3.

The database name is `safe_space`. The database user is `safe_space`. Set `DB_PASS` yourself. `scripts/create_db_user.sql` contains the placeholder `REPLACE_WITH_A_STRONG_PASSWORD`, which is not a working password.
