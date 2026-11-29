# Civil Service reviewers implementation plan

> **For agentic workers:** Use parallel agents for the independent subject data, then integrate and verify in this session. Steps use checkbox syntax for tracking.

**Goal:** Expand REVIO with 600 explained practice questions and a sourced PDF archive covering 2020-2025.

**Architecture:** JSON source files feed a deterministic SQL expansion in seed.sql and an original printable reviewer. Existing PHP pages render metadata from the catalog and existing materials rows. Existing database tables and random selection stay in use.

**Tech Stack:** PHP 8.5, PostgreSQL/Supabase, JSON, Python ReportLab for the PDF.

## Global constraints

- Keep question authorship clear: REVIO practice questions are newly authored exercises, not recalled or official past papers.
- Record only dates evidenced by the source; undated reviewers stay undated.
- Do not change existing question IDs, user data, or exam configurations.

### Task 1: Question content and validation

Files: data/reviewers/{verbal,numerical,analytical,clerical,general}.json, tests/reviewers_test.php.

Interfaces: each JSON file is an array of 120 objects with category, topic, difficulty, stem, choices (A-D object), correct_choice, explanation, in_diagnostic (boolean). All strings are UTF-8. Topic names match seed.sql.

- [ ] Write a validation test that fails when the five files are absent; run `php tests/reviewers_test.php`.
- [ ] Independently author verbal, general-information, and analytical/clerical content with isolated agent file ownership. Implement numerical content in the main session.
- [ ] Validate exactly 600 unique questions, four distinct options, correct topic mappings, answer keys, explanations, and difficulty coverage. Independently recalculate generated exercises.

### Task 2: Research catalog and additive import

Files: data/reviewers/resources.json, src/reviewers.php, scripts/build-reviewer-seed.php, scripts/import-reviewers.php, supabase/seed.sql, docs/reviewer-sources.md.

Interfaces: reviewer_resources(): array; reviewer_metadata(string $fileUrl): ?array; reviewer_filter_materials(array $rows, string $format, string $year): array. Resource objects have title, file_url, source_url, publisher, year (integer or null), kind (practice/guide/archive), answer_status, summary, category (name or null).

- [ ] Write failing filter tests for dated, undated, official, and practice resources.
- [ ] Verify source PDFs and publisher dates; record retrieval date 2026-11-30 and evidence in the source document.
- [ ] Implement metadata lookup and filtering. Build SQL using quoted literals and category-qualified topic lookup. Use NOT EXISTS predicates for existing questions/materials.
- [ ] Run builder and CLI importer; verify a second import adds no duplicates. Keep credentials in existing .env only.

### Task 3: Library and randomized practice

Files: src/pages/materials.php, src/pages/material.php, src/pages/exams.php, src/pages/start.php, src/data.php, src/layout.php.

Interfaces: mixed practice uses the existing kind=practice and an omitted category; pick() still enforces level_column().

- [ ] Test selecting mixed practice without a category and level coverage.
- [ ] Add year/format selectors to materials and preserve query values. Show source, resource type, year, and answer availability. Clear filters and no-results states remain usable.
- [ ] Add a mixed-subject practice action and retain category-specific selection. Show real question counts.
- [ ] Verify material detail links, all filters, empty states, keyboard labels, and responsive widths.

### Task 4: Printable reviewer and final checks

Files: scripts/build-reviewer-pdf.py, assets/reviewers/revio-practice-600.pdf, README.md.

- [ ] Generate a branded PDF containing each original question once and a complete answer/explanation section. Cite the official coverage and factual references.
- [ ] Render cover, question pages, section transitions, and answer pages; inspect visual output and extracted text/counts.
- [ ] Run `php tests/reviewers_test.php`, `php tests/engine_test.php`, `php tests/sql_bind_test.php`, PHP lint, and `git diff --check`.
- [ ] Review the final diff for inaccurate historical claims, missing answers, duplicate imports, and exposed credentials. Report actual import and test results.
