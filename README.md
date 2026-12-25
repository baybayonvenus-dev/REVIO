# REVIO

An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform.

- **Examinee portal:** diagnostic test, review materials, category practice, timed mock exams, adaptive sets, abstract reasoning tests, a chart exam, an assumptions and conclusions exam, analytics, study plan, readiness score, bookmarks, mistake review, badges, and the Revi mascot.
- **Admin portal:** users and admin roles, a map of examinees per city, payments (off by default), categories, topics, question bank, materials, exam settings, smart rules, records, feedback, reports (CSV and PDF), achievements, mascot messages, audit logs, settings, and backup.

The full feature map is in [docs/PLAN.md](docs/PLAN.md).

## Stack

| Part | Choice |
|---|---|
| Language | PHP 8.5, no framework, no Composer packages |
| Database and file storage | Supabase (PostgreSQL and Storage) |
| Hosting | Vercel, with the community runtime `vercel-php@0.9.0` |

## Project layout

```
api/index.php        Front controller and route table (every request lands here)
src/app.php          Config, database, cookies, sign-in session, CSRF, settings, icons, assets
src/engine.php       Adaptive, readiness, study-plan, and streak rules (pure functions)
src/data.php         Shared queries: mastery, question selection, scoring, reports, uploads
src/layout.php       Page shells, UI helpers, CSS, and JavaScript
src/pages/           Examinee pages
src/pages/admin/     Admin pages (crud.php covers 7 content tables)
assets/              Logo, mascot images, font, Leaflet, and the list of Philippine cities (served with a 1-year cache)
supabase/            schema.sql and seed.sql
scripts/restore.php  Restores a backup into an empty database
scripts/build-places.py  Rebuilds assets/ph-places.json from GeoNames
tests/                PHP self-checks; tests/e2e/ drives the whole app
```

## Quick start on Windows

Double-click **`start.bat`**. It:

1. checks PHP and creates `.env` from `.env.example` if it is missing (fill it in, save, and run `start.bat` again)
2. installs PHPMailer with Composer if needed
3. checks the Supabase connection and explains any problem
4. on the first run, creates the tables and sample data and asks for an admin email and password
5. starts REVIO at http://localhost:8000 and opens your browser

Keep the window open while you use REVIO. Close it to stop.

**Networks that block database ports.** School and office Wi-Fi often block ports 5432 and 6543. `start.bat` notices this and switches to HTTPS mode: every query goes to Supabase over normal HTTPS through the `revio_sql` function. HTTPS mode needs `SUPABASE_URL` and `SUPABASE_SERVICE_KEY` in `.env`, plus a one-time step: open Supabase **SQL Editor**, paste `supabase/https-bridge.sql`, and click **Run**. Only the secret key can call that function. HTTPS mode sends one web request per query and runs each query in its own transaction. The Vercel deployment also uses it (`DB_MODE=https`); set `DB_MODE` to `postgres` there once `DATABASE_URL` has the current database password.

## 1. Set up Supabase

1. Create a project. Pick the **Southeast Asia (Singapore)** region, which matches `"regions": ["sin1"]` in `vercel.json`.
2. Open **Connect** and copy the **Transaction pooler** connection string (port 6543). Put it in `.env` as `DATABASE_URL`, with your database password in place of `[YOUR-PASSWORD]`.
3. Create the tables and starter data from the terminal, plus an admin account:
   ```bash
   php scripts/setup-db.php admin@example.com "YourStrongPassword"
   ```
   (Or run `supabase/schema.sql`, then `supabase/seed.sql`, in the Supabase **SQL Editor**.)
4. Open **Project Settings > API keys** and copy the project URL and the secret (service role) key. The app uses them only to upload review-material files to the `materials` bucket.

The schema turns on Row Level Security for every table with no policies. This blocks Supabase's public REST API. The PHP app connects as the table owner, so it keeps full access.

## 2. Run locally

```bash
composer install          # PHPMailer
cp .env.example .env      # then fill in DATABASE_URL, APP_SECRET, and SMTP_*
php -S localhost:8000 api/index.php
```

Open http://localhost:8000 and register an account.

## 3. Create the first administrator

Register a normal account, then run this in the Supabase SQL Editor:

```sql
update users set role = 'admin' where email = 'you@example.com';
```

Administrators sign in at `/admin/login`. After the first one, an admin can make other admins in **Users** (the shield button). It asks for the admin's own password again.

**Emailed code.** After the right password, REVIO emails a 6-digit code, and `/admin/code` opens the portal. The admin account therefore needs a real email address and working `SMTP_*` settings. The switch is in **System > Settings > Security**. If you are locked out because email does not work, run this in the Supabase SQL Editor and wait up to 5 minutes:

```sql
insert into settings (key, value) values ('admin_email_code', '0') on conflict (key) do update set value = '0';
```

## Updating an existing database

`supabase/schema.sql` only adds what is missing, so it is safe to run again. Run it in the Supabase SQL Editor **before** you deploy a version that changes it. `start.bat` does this by itself when it finds the tables from before December 2026. The version with the user map, payments, and admin codes needs it: without the update, admins cannot sign in.

## Email codes

New examinees get a 6-digit code by email and must enter it at `/verify` before they can use the app. "Forgot password?" sends a reset code the same way. Codes expire in 10 minutes, allow 5 tries, and can be re-sent once a minute, up to 5 an hour per account. One network (IP address) can create 100 accounts and send 100 code emails a day; the numbers are in `send_code()` (`src/data.php`) and `src/pages/register.php`. Only a hash of each code is stored.

Email is sent with PHPMailer over SMTP. Set the `SMTP_*` values from `.env.example`. For Gmail or Google Workspace, use an App Password. Run `composer install` once after cloning to get PHPMailer.

## Google sign-in

"Continue with Google" is on the sign-in and registration pages. It appears only when `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` are set.

1. In [Google Cloud Console](https://console.cloud.google.com/auth/clients), create a project and set up **Google Auth Platform** with the audience **External**.
2. Create a client of type **Web application**. Add `https://YOUR-DOMAIN/google/callback` and `http://localhost:8000/google/callback` as authorized redirect URIs.
3. Put the client ID and secret in `.env`, and in Vercel's environment variables.
4. In **Branding**, add the home page, `https://YOUR-DOMAIN/privacy`, and `https://YOUR-DOMAIN/terms`. Then publish the app in **Audience**.

The texts are in `src/pages/site/privacy.php` and `terms.php`. Update them when REVIO collects or shares something new.

A Google account opens the REVIO account with the same email, or creates one that needs no emailed code. If that email was registered but never confirmed, the old password stops working, because its owner was never proven. Only Gmail and Google Workspace addresses are accepted, and admins always use `/admin/login`. Someone who signed up with Google can set a password through "Forgot password?". The code is in `src/pages/google.php`.

## User map

REVIO asks each examinee once for a province and city. They can choose "Don't share", and they can change or remove the city later in My Account. Nothing is saved without a ticked consent box, and only admins see the result (Data Privacy Act, RA 10173). Exact addresses and GPS positions are never collected.

**Users > Map** shows one pin per city with the number of examinees; a tap lists their names. The map uses [Leaflet](https://leafletjs.com) (BSD-2-Clause, in `assets/leaflet/`). Map pictures come from [OpenStreetMap](https://www.openstreetmap.org/copyright), so the admin's browser contacts its servers; no user data is sent there. The city list comes from [GeoNames](https://www.geonames.org) (CC BY 4.0).

## Payment

Payment is **off**, and REVIO is free, until an admin turns it on in **System > Payment setup**. There the admin sets the price, the days per payment, the free days after sign-up, and the GCash or Maya number or QR code.

While payment is on, an examinee without access cannot start a new set or open a lesson. An exam that already started can be finished, and progress stays visible. The examinee sends the money by GCash or Maya and types the reference number at `/payment`. An admin compares it with the GCash or Maya history and approves or rejects it in **Users > Payments**. REVIO does not talk to GCash or Maya, so this check is the only proof that the money arrived.

## Revi chatbot

A chat button with Revi the fox sits on the public pages and in the examinee portal (not on exam pages). Guests can ask about REVIO and the exam. Signed-in examinees can also ask how they are doing and what to improve.

- **Model:** Google Gemini, `gemini-3.5-flash-lite` by default. Set `GEMINI_API_KEY` (and optionally `GEMINI_MODEL`).
- **RAG:** each question is matched against published lessons and the question bank with PostgreSQL full-text search; the best passages go into the prompt, with REVIO's FAQ and, for examinees, their mastery, readiness, recent scores and study plan.
- **Limits:** 15 messages an hour per IP for guests, 40 an hour per examinee.
- **Speed:** run `supabase/chat-search.sql` once in the Supabase SQL Editor to index the search.

Code: `src/chat.php` (retrieval, prompt, Gemini call), `src/pages/chat.php` (the `/chat` endpoint), `chat_widget()` in `src/layout.php`, and the chat section of `assets/app.js`.

## 4. Deploy to Vercel

1. Push the project to GitHub and import it in Vercel. The framework preset is **Other**, with no build command.
2. Add the environment variables from `.env.example` (including the `SMTP_*` ones) in **Project Settings > Environment Variables**. Vercel installs PHPMailer from `composer.json` during the build.
3. Deploy. `vercel.json` sends every request to `api/index.php`.

## Tests

```bash
php tests/engine_test.php      # adaptive allocation, mastery, readiness, study plan, streak, badges
php tests/sql_bind_test.php    # HTTPS mode and date checks
php tests/logic_bank_test.php  # solves every abstract reasoning question again
php tests/chart_bank_test.php  # works out every chart answer again
cd tests/e2e
npm install                    # first time only; needs Node.js 20.11+
npm test
```

The end-to-end test takes about 20 seconds. It starts the app against a temporary in-memory Postgres and checks sign-up, sign-in, every page, exams, scoring, admin saves, password reset, admin codes and roles, the user map, payments, and the rate limits. It never touches Supabase, email, or Gemini, so it is safe to run at any time. The other files in `tests/` check the question bank, reviewers, lessons, and chatbot. Only `tests/reviewer_db_test.php` reads the database set in `.env`; it changes nothing.

## Reviewer bank and PDF library

The seed includes **600 original REVIO practice questions**, with 120 per category and complete answer explanations. Existing demonstration questions remain. Both examination levels have a **Random mixed practice** action in Practice & Exams; subject practice, diagnostics, adaptive sets, and mock exams also use the expanded bank.

Review Materials includes six downloadable REVIO PDFs (the full bank and five subject reviewers), a verified third-party 2020 reviewer, a publisher download page, and official CSC records for **2020–2025**. Filter by subject, format, or source year. New REVIO PDFs are explicitly dated **2026**; the historical documents retain their own dates. The [source register](docs/reviewer-sources.md) distinguishes reviewers with answers from official guidance and archive notices.

For an **existing database**, import only the additive reviewer expansion:

```powershell
php scripts/import-reviewers.php
```

On a network using the existing HTTPS bridge:

```powershell
$env:DB_MODE = 'https'
php scripts/import-reviewers.php
```

The importer preserves existing questions, attempts, answers, and users. Re-running it inserts only missing questions and material URLs. Fresh installations receive the expansion through the normal `schema.sql` then `seed.sql` setup.

Question source data and attribution live in `data/reviewers/`. After editing the JSON, validate and rebuild the seed and PDFs:

```powershell
php tests/reviewers_test.php
php tests/reviewer_library_test.php
python scripts/build-numerical-bank.py   # only when changing the numerical generator
php scripts/build-reviewer-seed.php
python scripts/build-reviewer-pdf.py     # requires reportlab and Pillow
```

The PDF builder writes delivery copies to `output/pdf/` and web copies to `assets/reviewers/`. External PDFs stay on their publishers' hosts; some CSC downloads block automated clients, so each resource also includes its source page.

### Generated question bank

`data/bank/` holds 10,003 additional original practice questions for the exams (not the PDFs): computed math, series, data, chart, filing, and record-checking items, assumptions and conclusions, curated vocabulary, grammar, and notice-reading items, and fact-based General Information items. `scripts/setup-db.php` imports them on a fresh install. For an existing database:

```powershell
python scripts/build-question-bank.py   # deterministic; only after editing scripts/bank/
php tests/question_bank_test.php
php scripts/import-bank.php             # safe to re-run; set $env:DB_MODE = 'https' if needed
```

Practice sets, mocks, and adaptive sets draw random questions and put the ones the examinee has not answered recently first.

### Special exams

Practice & Exams > **Special exams** has three cards. Each exam draws random questions and uses the ones the examinee has not answered yet first.

| Exam | Questions | Level | Counts in mocks and readiness |
| --- | --- | --- | --- |
| Abstract Reasoning Test | 3,000 | Both | No |
| Chart Exam (bar, line and pie charts, tables) | 240 | Professional | Yes, as Data Interpretation |
| Assumptions and Conclusions | 100 | Professional | Yes, as Analytical Ability |

The **Abstract Reasoning** tab starts a test of 20, 50 or 100 items, for all 10 types or for one: figure series, moving shapes, shape groups, set A and set B, odd one out, 3 × 3 matrix patterns, figure analogy, turns and mirrors, figure overlay, and pattern completion. Every type has 20 easy, 20 moderate and 20 difficult questions. A test starts with easy items and ends with difficult ones: easy items change one thing, moderate items two, and difficult items three, or their rule itself changes.

This test is extra practice. Review sites say the CSC lists "symbolic logic or abstract reasoning" for the Professional level, but we did not find that in a CSC document, so the "Abstract Reasoning" category belongs to no exam level. Its questions stay out of mock exams, mastery, and readiness. To include them, turn a level on in Question Bank > Categories.

`scripts/bank/abstract.py` and `charts.py` make the questions and compute the answers; the texts in `assumptions.py` were written for REVIO. `src/figures.php` draws the pictures as SVG from the JSON in `questions.figure`, so there are no image files.

```powershell
python scripts/build-question-bank.py logic charts assumptions   # only after editing these files
php tests/logic_bank_test.php                 # solves every question again with separate code
php tests/chart_bank_test.php
php scripts/import-bank.php logic             # existing database; run supabase/schema.sql first
php scripts/import-bank.php charts
php scripts/import-bank.php assumptions
```

`start.bat` does the import by itself the first time it finds an older database.

## Known limits

- `vercel-php` is a community runtime. Its repository was archived on October 29, 2026, so it gets no new fixes. If it stops working, the app runs unchanged on any PHP 8.3+ host, such as Render or Railway with Docker.
- Vercel limits a request or response body to 4.5 MB. Material uploads are capped at 4 MB. A backup larger than 4.5 MB must be made with `pg_dump` instead.
- Free Supabase projects pause after about a week with too few database queries. To prevent this, Vercel calls `/ping` four times a day (`crons` in `vercel.json`), and each call runs one query. It works only after a production deploy with working database settings, and Supabase does not guarantee it; only a paid plan can never pause. A paused project can be resumed from the Supabase dashboard for a limited time (the dashboard shows the date).
- Free projects have no downloadable daily backups. Use Admin > Backup regularly.
- While payment is on, the PDF reviewers in `assets/reviewers/` can still be downloaded by anyone who has the link.
- Warnings for leaving an exam are counted in the examinee's browser, so a determined person can clear them.
- Reports export PDF through the browser's "Save as PDF". There is no server-side PDF library.
- Study reminders appear in the app only. Email is used for verification, password-reset, and admin sign-in codes.
