# Staged reviewer expansion review

**Verdict.** The content and normal learner workflows meet the approved design. Fix the two important integration issues before merging. No critical finding.

## Important

- **Concurrent imports can duplicate the bank.** In `scripts/build-reviewer-seed.php:25` and `scripts/build-reviewer-seed.php:37`, two sessions can both observe a missing stem or file URL. Neither target table enforces uniqueness on the tested key. Serialize the expansion before its first insert, in the same database transaction. Exercise two simultaneous imports into an isolated fixture and verify exactly 600 and 14 new rows.
- **Unpublishing the featured reviewer leaves its download promoted.** In `src/pages/materials.php:44`, the featured card reads static catalog metadata independently of publication state. Deleting or unpublishing the material removes its library row while the card still offers it. Check the eligible published row before rendering the feature. Test unpublishing with the catalog entry present.

## Minor

- `src/pages/materials.php:42` applies the 500-row limit before format and year filters. A qualifying resource sorted later can be missing from its filtered results. Apply the filters before limiting or paginate the complete eligible set.
- `.gitattributes:1` drops the existing text normalization, batch-file EOL, and image/font binary rules. Preserve those entries and append the PDF rule.
- `src/pages/start.php:25` accepts a negative category ID as a mixed selection but passes it through to the attempt foreign key at line 41. Reject an invalid category before selection or normalize the mixed category to null consistently.
- `src/app.php:377` sends a one-year immutable cache header, while the new PDF links at `src/pages/materials.php:54` and `src/pages/material.php:42` use stable, unversioned URLs. Version learner-facing local PDF URLs when their bytes change, or use a revalidation policy for unversioned PDFs.

## Spec and evidence

The staged bank, six local PDFs, source register, mixed practice selector and source filters implement the requested formats and level coverage. Historical years describe documented sources. The original practice edition is dated 2026. The importer inserts into existing tables and leaves existing question IDs, user records, answers, attempts, and exam settings intact. The supplied validation, content audits, rendered PDFs, browser checks and sequential import evidence cover the normal release path. This review inspected the implementation independently and did not repeat those checks. The two-session and unpublish cases above are outside that evidence.

