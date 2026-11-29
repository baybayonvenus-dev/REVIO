# Civil Service reviewer expansion

Approved in chat on 2026-11-30: add a 600-question bank with answers, explanations, random tests, and a PDF library with verified 2020-2025 source records.

## Content

- Add 120 original practice questions for each of the five existing examination categories. Each has four distinct choices, one answer, an explanation, a topic, and a difficulty.
- Keep question authorship clear: REVIO practice questions are newly authored exercises, not recalled or official past papers.
- Record official CSC documents for every year from 2020 through 2025. Mark cancellations, guidance, and announcements separately from third-party reviewers. Record only dates evidenced by the source; undated reviewers stay undated.
- Include a downloadable REVIO practice PDF with all 600 questions and answer explanations, plus verified external PDF links. Preserve publisher links and attribution instead of copying third-party question banks.

## Architecture

Use the existing questions, topics, and materials tables without a database schema change. Store editable question data and source provenance in data/reviewers/*.json. A repeatable PHP builder appends an additive, idempotent expansion to supabase/seed.sql. A CLI importer applies only that expansion to the configured database. Do not change existing question IDs, user data, or exam configurations.

The materials screen uses a small reviewer catalog helper to associate source metadata with file URLs. Add format and year filters, explicit source and answer labels, and keep the current category/search filters. Existing materials remain supported. Use the existing random test selector, with a mixed-subject practice action added to the practice hub.

## Visual direction

Keep REVIO's orange accent, Nunito type, fox artwork, compact lesson rows, and mobile layout. Organize around filtering and opening material. Use readable resource rows, short provenance text, and clear PDF actions. Reuse existing hover/focus and entrance behavior and honor reduced motion.

## Verification

Validate all 600 entries for unique stems, valid topics/difficulties, four distinct choices, answer letters, nonempty explanations, and even answer distribution. Independently check generated arithmetic, patterns, and clerical exercises. Test library filters and mixed practice. Run PHP lint and existing engine/SQL-binding tests. Apply the expansion twice when the configured database is reachable and verify unchanged counts on the second run. Render and inspect the PDF and exercise the materials screen at desktop/mobile widths.
