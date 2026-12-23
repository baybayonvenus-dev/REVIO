# REVIO

An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform.

- **Examinee portal:** diagnostic test, review materials, category practice, timed mock exams, adaptive sets, analytics, study plan, readiness score, bookmarks, mistake review, badges, and the Revi mascot.
- **Admin portal:** users, categories, topics, question bank, materials, exam settings, smart rules, records, feedback, reports (CSV and PDF), achievements, mascot messages, audit logs, settings, and backup.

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
assets/              Logo, mascot images, and font (served with a 1-year cache)
supabase/            schema.sql and seed.sql
scripts/restore.php  Restores a backup into an empty database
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

Administrators sign in at `/admin/login`.

## Email codes

New examinees get a 6-digit code by email and must enter it at `/verify` before they can use the app. "Forgot password?" sends a reset code the same way. Codes expire in 10 minutes, allow 5 tries, and can be re-sent once a minute, up to 5 an hour per account. One network (IP address) can create 100 accounts and send 100 code emails a day; the numbers are in `send_code()` (`src/data.php`) and `src/pages/register.php`. Only a hash of each code is stored.

Email is sent with PHPMailer over SMTP. Set the `SMTP_*` values from `.env.example`. For Gmail or Google Workspace, use an App Password. Run `composer install` once after cloning to get PHPMailer.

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
cd tests/e2e
npm install                    # first time only; needs Node.js 20.11+
npm test
```

The end-to-end test takes about 20 seconds. It starts the app against a temporary in-memory Postgres and checks sign-up, sign-in, every page, exams, scoring, admin saves, password reset, and the rate limits. It never touches Supabase, email, or Gemini, so it is safe to run at any time. The other files in `tests/` check the question bank, reviewers, lessons, and chatbot.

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

`data/bank/` holds 9,663 additional original practice questions for the exams (not the PDFs): computed math, series, data, filing, and record-checking items, curated vocabulary, grammar, and notice-reading items, and fact-based General Information items. `scripts/setup-db.php` imports them on a fresh install. For an existing database:

```powershell
python scripts/build-question-bank.py   # deterministic; only after editing scripts/bank/
php tests/question_bank_test.php
php scripts/import-bank.php             # safe to re-run; set $env:DB_MODE = 'https' if needed
```

Practice sets, mocks, and adaptive sets draw random questions and put the ones the examinee has not answered recently first.

## Known limits

- `vercel-php` is a community runtime. Its repository was archived on October 29, 2026, so it gets no new fixes. If it stops working, the app runs unchanged on any PHP 8.3+ host, such as Render or Railway with Docker.
- Vercel limits a request or response body to 4.5 MB. Material uploads are capped at 4 MB. A backup larger than 4.5 MB must be made with `pg_dump` instead.
- Free Supabase projects pause after 7 days without activity and have no downloadable daily backups. Use Admin > Backup regularly.
- Reports export PDF through the browser's "Save as PDF". There is no server-side PDF library.
- Study reminders appear in the app only. Email is used for verification and password-reset codes.
- "Continue with Google" is not included. It needs a Google OAuth client.
