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

The sidebar has 6 items. Related pages appear as tabs at the top of the page, so every feature is at most two clicks away.

| # | Feature | Where to find it | Page |
|---|---|---|---|
| 1 | Registration and login | Home page > Login / Create Account, then the 6-digit email code | `/register`, `/login`, `/verify`, `/forgot`, `/reset` |
| 2 | Dashboard | Sidebar > Dashboard | `/dashboard` |
| 3 | Profile management | Sidebar > My Account > Profile | `/profile` |
| 4 | Examination level selection | First sign-in, the level switch on the Dashboard, or My Account > Profile | `/level` |
| 5 | Diagnostic assessment | Practice & Exams > Diagnostic Test tile | `/exams` |
| 6 | Review materials | Sidebar > Review Materials | `/materials`, `/material?id=` |
| 7 | Category-based practice tests | Practice & Exams > Practice Tests | `/exams` |
| 8 | Timed mock examination | Practice & Exams > Mock Exam | `/mock`, `/exam?id=` |
| 9 | Adaptive learning | Dashboard > Adaptive Learning tile, or Practice & Exams > Adaptive Set | `pick_adaptive()` in `src/data.php` |
| 10 | Automated scoring | Runs when any test is submitted | `submit_attempt()` in `src/data.php` |
| 11 | Answer explanations | Result page after every test | `/result?id=` |
| 12 | Performance analytics | Sidebar > My Progress > Analytics | `/analytics` |
| 13 | Examination history | My Progress > History | `/history` |
| 14 | Personalized study plan | Sidebar > Study Plan | `/study-plan` |
| 15 | Exam readiness assessment | My Progress > Readiness, and the Dashboard ring | `/readiness` |
| 16 | Bookmark questions | Bookmark button on results; Practice & Exams > Saved | `/bookmarks` |
| 17 | Mistake review | Practice & Exams > Mistakes | `/mistakes` |
| 18 | Notifications and reminders | Bell in the top bar; My Account > Notifications | `/notifications` |
| 19 | Gamification and achievements | My Progress > Badges; streak on the Dashboard | `/achievements` |
| 20 | Feedback and question reporting | My Account > Feedback; Report button on results | `/feedback` |
| 21 | REVIO mascot assistant | Revi on the Dashboard, results, practice, materials, and mock pages | `mascot()` in `src/data.php` |
| 22 | Logout | Sidebar > Log out, or the account menu | `/logout` |

## Admin portal (25 features)

The admin sidebar has 7 items: Dashboard, Users, Reports, Question Bank, Content, Exams, and System.

| # | Feature | Where to find it | Page |
|---|---|---|---|
| 1 | Administrator login | Separate admin sign-in page | `/admin/login` |
| 2 | Admin dashboard | Sidebar > Dashboard | `/admin` |
| 3 | User management | Sidebar > Users | `/admin/users` |
| 4 | Examination level management | Exams > Exam settings, plus level coverage in Question Bank > Categories | `/admin/exam-settings` |
| 5 | Subject category management | Question Bank > Categories and Topics | `/admin/categories`, `/admin/topics` |
| 6 | Question bank management | Sidebar > Question Bank | `/admin/questions` |
| 7 | Difficulty level management | Difficulty field on each question | `/admin/questions` |
| 8 | Review material management | Sidebar > Content > Materials | `/admin/materials` |
| 9 | Answer and explanation management | Correct answer and explanation fields on each question | `/admin/questions` |
| 10 | Mock examination management | Exams > Exam settings | `/admin/exam-settings` |
| 11 | Diagnostic assessment management | Exams > Exam settings, plus the diagnostic flag on questions | `/admin/exam-settings` |
| 12 | Adaptive learning configuration | Exams > Smart rules | `/admin/rules` |
| 13 | Readiness assessment configuration | Exams > Smart rules | `/admin/rules` |
| 14 | Examinee performance monitoring | Users > chart button on a user | `/admin/user?id=` |
| 15 | Examination record management | Users > Exam records | `/admin/attempts` |
| 16 | Announcement management | Content > Announcements | `/admin/announcements` |
| 17 | Feedback management | Reports > Feedback (red count in the sidebar) | `/admin/feedback` |
| 18 | Reports and analytics | Sidebar > Reports | `/admin/reports` |
| 19 | Report export | Reports > CSV buttons and "Save as PDF" | `/admin/export` |
| 20 | Achievement management | Content > Badges | `/admin/achievements` |
| 21 | Mascot message management | Content > Mascot | `/admin/mascot` |
| 22 | Audit logs | Reports > Audit logs | `/admin/audit` |
| 23 | System settings | Sidebar > System > Settings | `/admin/settings` |
| 24 | Database backup and recovery | System > Backup; restore with `scripts/restore.php` | `/admin/backup` |
| 25 | Logout | Sidebar > Log out, or the account menu | `/logout` |

## Extra features added during the build

| Feature | Where |
|---|---|
| 6-digit email verification and password reset (PHPMailer) | `/verify`, `/forgot`, `/reset` |
| Admin sign-in with an emailed code | `/admin/code`; switch in System > Settings |
| Admin account: own name, password, last sign-ins | System > My account, `/admin/account` |
| Make or remove an admin (asks for your own password) | Users > shield button, `/admin/users?manage=` |
| User map: examinees per city, shared with consent | Users > Map, `/admin/map`; the examinee's form is `/location` |
| Payment by GCash or Maya, approved by an admin (off by default) | System > Payment setup, Users > Payments, `/payment` |
| Warnings before an exam resets | Exams > Exam settings, `/admin/exam-settings` |
| Public site pages | Home, Features, How It Works, About |
| HTTPS mode for networks that block database ports | `DB_MODE=https`, `supabase/https-bridge.sql` |
| One-click local start | `start.bat` |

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
- **Admin sign-in** has two steps: password, then an emailed code. The cookie between the steps is signed for that use only, so it does not open the portal.
- **Location** is a city the examinee picks, not GPS. It is asked once, saved only with consent, and can be removed. Only admins see it.
- **Payment** is checked by a person. A payment gateway needs a registered business and charges a fee; the GCash and Maya numbers do not. Approving and adding the days happen in one SQL statement, so a double click cannot add them twice.
- **3D logic test:** its category is in no exam level, because picture puzzles are not in the CSC exam scope we found. Turning a level on in Question Bank > Categories would add them to that level's exams.
- **Chart exam and assumptions exam:** their questions belong to Analytical Ability, so they also appear in Professional mock exams and count in readiness. A solid can be turned only after the test, because turning it during the test would give the answer away.
- **Answered questions** cannot be deleted, only turned off, because deleting one would change past results.
- **Recovery** runs only from the command line, so a stolen admin session cannot overwrite the database.
- **Mascot artwork** was generated with Codex from the REVIO logo and is stored in `assets/img/`.

## Not included (next phase)

- Email study reminders (the SMTP mailer is ready; a daily Vercel Cron job would send them)
- Sign in with Google
- Server-side PDF files for reports
- Bulk question import from CSV, and more filters in the question bank
- Automatic payment confirmation from GCash or Maya
- Time spent per question
- Deleting an old file from Storage when a material's file is replaced
