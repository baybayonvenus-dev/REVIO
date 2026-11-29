# REVIO feature plan and build map

This document maps each of the 47 planned features to the page or file that implements it. It also describes how the five intelligent features work, so they can be explained during a defense.

## Examination categories

| Category | Professional | Subprofessional |
|---|---|---|
| Verbal Ability | Yes | Yes |
| Numerical Ability | Yes | Yes |
| Analytical Ability | Yes | No |
| Clerical Ability | No | Yes |
| General Information | Yes | Yes |

General Information has four topics: Philippine Constitution, RA 6713, Peace and Human Rights, and Environmental Management. Admins change coverage per category in Admin > Categories, using the "Included in Professional" and "Included in Subprofessional" switches.

## Examinee portal (22 features)

| # | Feature | Where |
|---|---|---|
| 1 | Registration and login | `/register`, `/login`, 6-digit email verification at `/verify`, password reset at `/forgot` and `/reset` |
| 2 | Dashboard | `/dashboard` |
| 3 | Profile management | `/profile` (details, level, exam date, password) |
| 4 | Examination level selection | `/level` (first sign-in) and the switch on the dashboard |
| 5 | Diagnostic assessment | Diagnostic tile on `/exams`; uses questions marked "Use in diagnostic test" first |
| 6 | Review materials | `/materials`, `/material?id=` |
| 7 | Category-based practice tests | `/exams`: category cards with difficulty and item count |
| 8 | Timed mock examination | `/mock` and `/exam?id=`, with a countdown that submits at zero |
| 9 | Adaptive learning | Adaptive tile; `pick_adaptive()` in `src/data.php` |
| 10 | Automated scoring | `submit_attempt()` in `src/data.php` |
| 11 | Answer explanations | `/result?id=` |
| 12 | Performance analytics | `/analytics` |
| 13 | Examination history | `/history` |
| 14 | Personalized study plan | `/study-plan`; `study_plan()` in `src/engine.php` |
| 15 | Exam readiness assessment | `/readiness`; `readiness()` in `src/engine.php` |
| 16 | Bookmark questions | Bookmark button on results; `/bookmarks` |
| 17 | Mistake review | `/mistakes` and the "Fix my mistakes" set |
| 18 | Notifications and reminders | `/notifications` and the dashboard panel |
| 19 | Gamification and achievements | `/achievements`; streak and badges update after every set |
| 20 | Feedback and question reporting | `/feedback`, plus the Report button on results |
| 21 | REVIO mascot assistant | Revi cards on dashboard, results, practice, materials, and mock pages |
| 22 | Logout | Sidebar and account menu (asks to confirm) |

## Admin portal (25 features)

| # | Feature | Where |
|---|---|---|
| 1 | Administrator login | `/admin/login` (separate page; examinees are sent to `/login`) |
| 2 | Admin dashboard | `/admin` |
| 3 | User management | `/admin/users`: search, filter, activate, deactivate |
| 4 | Examination level management | `/admin/exam-settings` and category coverage |
| 5 | Subject category management | `/admin/categories`, `/admin/topics` |
| 6 | Question bank management | `/admin/questions` |
| 7 | Difficulty level management | Difficulty field on each question (easy, moderate, difficult) |
| 8 | Review material management | `/admin/materials`, with PDF or image upload to Supabase Storage |
| 9 | Answer and explanation management | Correct answer and explanation fields on each question |
| 10 | Mock examination management | `/admin/exam-settings`: items, time limit, passing score |
| 11 | Diagnostic assessment management | `/admin/exam-settings` and the diagnostic flag on questions |
| 12 | Adaptive learning configuration | `/admin/rules` |
| 13 | Readiness assessment configuration | `/admin/rules` |
| 14 | Examinee performance monitoring | `/admin/user?id=` |
| 15 | Examination record management | `/admin/attempts` |
| 16 | Announcement management | `/admin/announcements` |
| 17 | Feedback management | `/admin/feedback` |
| 18 | Reports and analytics | `/admin/reports` |
| 19 | Report export | CSV from `/admin/export`; PDF through the browser's "Save as PDF" |
| 20 | Achievement management | `/admin/achievements` |
| 21 | Mascot message management | `/admin/mascot` |
| 22 | Audit logs | `/admin/audit`; every admin change is written by `audit()` |
| 23 | System settings | `/admin/settings` |
| 24 | Database backup and recovery | `/admin/backup` and `scripts/restore.php` |
| 25 | Logout | Sidebar and account menu |

## How the intelligent features work

All five features read one table: `answers`. Every answered question is stored once, with the examinee, question, chosen letter, and whether it was correct. All thresholds below are settings that admins change in Admin > Smart rules.

**Mastery.** For each topic, mastery is the examinee's accuracy on their newest 20 answers in that topic (`mastery_window`). Recent answers matter, so old mistakes stop counting once the examinee improves. A topic is Weak below 60%, Developing from 60% to 79%, and Strong from 80% (`weak_threshold`, `strong_threshold`). Category mastery is the topic accuracies weighted by the number of answers.

**Diagnostic assessment.** The diagnostic spreads its items evenly across the level's categories. It uses questions flagged for the diagnostic first. Its answers set each topic's starting mastery.

**Adaptive learning.** An adaptive set has 20 items (`adaptive_size`), built in three steps:

1. Up to 20% are past mistakes: questions whose latest answer was wrong (`adaptive_mistake_share`).
2. 70% of the rest go to Weak and New topics, weakest first. The remainder goes to the other topics (`adaptive_weak_share`).
3. Each topic gets questions at a matching difficulty: easy while Weak, moderate while Developing, and difficult once Strong.

If a topic runs out of questions, the set tops up from the whole level.

**Personalized study plan.** The plan covers the next 14 days, or fewer when the exam is sooner. Topics are ordered from weakest to strongest. Strong topics are used only when no weaker topic is left. Each study day gets two topics. Every 7th day, and the day before the exam, is a mock exam day.

**Exam readiness.** Readiness uses the last 3 mock exams and category mastery. An examinee is **Ready** when all of these hold:

- at least 2 mock exams taken (`min_mocks`)
- a mock average of 80% or more (`ready_mock_avg`), the Civil Service passing rate
- a score spread (standard deviation) of 10 points or less (`max_score_sd`)
- every category at 70% or more (`min_category`)

The examinee is **Almost Ready** when the average reaches 70% (`almost_mock_avg`), and **Not Ready** otherwise. The page lists each unmet criterion as a next step. The readiness index shown as a percentage is 60% score level, 25% weakest category, and 15% consistency.

This is a rule-based method. It needs no training data, admins can tune every number, and each result can be explained step by step. `tests/engine_test.php` checks these rules.

## Decisions made while building

- **Sign-in sessions** use a signed cookie, not PHP file sessions, because Vercel functions do not keep files between requests. Changing a password signs out every other device.
- **Database access** goes straight to Postgres through the Supabase transaction pooler (PDO). Supabase Auth and the REST API are not used.
- **Security:** CSRF tokens on every form, password hashing, a 15-minute lock after 5 failed sign-ins, a Content Security Policy, Row Level Security that blocks the public API, and an audit log of admin actions.
- **HTTPS mode** (`DB_MODE=https`): on networks that block Postgres ports, queries go through the `revio_sql` function over Supabase's REST API. Only the secret key can call it. `start.bat` picks the mode automatically.
- **Recovery** runs only from the command line, so a stolen admin session cannot overwrite the database.
- **Mascot artwork** was generated with Codex from the REVIO logo and is stored in `assets/img/`.

## Not included (next phase)

- Email study reminders (the SMTP mailer is ready; a daily Vercel Cron job would send them)
- Sign in with Google
- Server-side PDF files for reports
- Bulk question import from CSV
- Time spent per question
- Deleting an old file from Storage when a material's file is replaced
