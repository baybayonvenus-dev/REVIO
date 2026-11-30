# Reviewer source register

Researched and checked on **30 November 2026**. The structured record is `data/reviewers/resources.json`; the database stores its titles, summaries, provenance, and attachment URLs in `materials`. Source year means the edition or issuance evidenced by a document, or an explicitly identified publisher-page update. It is separate from the year an examination was held.

## Practice content

- **REVIO, 2026:** 600 newly authored questions, 120 in each of the five subjects, with complete answer explanations. The six generated PDFs use the same JSON records as the SQL seed. They are original exercises, not recalled questions or official previous examination papers. General-information explanations name the applicable provisions. See `docs/general-bank-report.md` for primary factual references.
- **2020 Complete CSE Reviewer, Leonalyn Mutia-Tayone:** [publisher-hosted PDF](https://drive.google.com/file/d/1FyECnLe_xQYRUCHrC-XMPd1RBN8x5Jgh/view), discovered through [CSE.ph's 2 July 2023 compilation](https://cse.ph/civil-service-exam-reviewers-2023/). Downloaded for inspection: 30 pages, cover explicitly says 2020, and the text includes a CORRECT ANSWERS section. Link to the original; no questions or answer keys from it were copied into REVIO's bank.
- **ACE Tutorial Program, Teach Pinas:** [publisher page](https://www.teachpinas.com/download/cse-reviewer-ace-tutorial-program-pdf/). It lists creation on 6 April 2020 and update on 13 May 2025, and advertises answer keys. The current download button resolved to a different site page during research. Therefore REVIO provides the publisher page, marks the key as publisher-described rather than audited, and identifies 2025 as the page's update record rather than the PDF edition.

## Official historical records

| Source year | Record | Evidence and purpose |
| --- | --- | --- |
| 2020 | [CSC Reporter, issue 1, 2020](https://www.csc.gov.ph/phocadownload/userupload/paio/reporter-issues/2020/Reporter%201%202020.pdf) | Documents pandemic-related exam suspension/cancellations. Corroborated by [Examination Advisory No. 06, s. 2020](https://www.csc.gov.ph/examination-advisories/examination-advisory-no-06-s-2020), published 17 June. Large PDF, approximately 40 MB. Historical archive; no question key. |
| 2021 | [Announcement No. 01, s. 2021](https://www.csc.gov.ph/phocadownload/userupload/erpo/announcements/2021/Examination%20Announcement%20No.%2001,%20s.%202021.pdf) | Eleven-page PDF, heading identifies the 18 July 2021 exam. Scope and examination guidance; no question key. |
| 2022 | [Advisory No. 12, s. 2022](https://csc.gov.ph/downloads/category/348-examination-advisory-no-12-s-2022?download=2537%3Aexam-advisory-no12-2022) | Four-page PDF documents refunds and accommodations following the cancelled March 2020 exam. Historical archive; its deadline has passed. |
| 2023 | [Announcement No. 02, s. 2023](https://www.csc.gov.ph/phocadownload/userupload/erpo/announcements/2023/ExamAnnouncement02s2023_Conduct%20of%2020%20Aug%202023%20CSE-PPT.pdf) | Nine-page PDF linked from the [CSC announcement](https://www.csc.gov.ph/examination-advisories/exam-announcements-no02s2023), published 2 May 2023, for the August exam. Official scope/guidance; no question key. |
| 2024 | [Announcement No. 09, s. 2024](https://www.csc.gov.ph/phocadownload/userupload/erpo/announcements/2024/ExamAnnouncement09s2024_Conduct%20of%202025-0302%20CSE-PPT.pdf) | Nine-page 2024 issuance for the 2 March 2025 exam. Issuance year is explicit in the heading; the [2025 examination calendar](https://csc.gov.ph/examination-advisories/exam-announcement-08-2024) identifies the scheduled October 2024 announcement. Official scope/guidance; no question key. |
| 2025 | [Advisory No. 14, s. 2025](https://csc.gov.ph/phocadownload/userupload/erpo/announcements/2025/ExamAdvisory14s2025_School%20Assignment%20%20Impt%20Reminders%20for%2010%20Aug%202025%20CSE-PPT.pdf) | Six-page PDF linked by the [CSC advisory page](https://csc.gov.ph/examination-advisories/exam-advisory-no14s2025), published 31 July 2025, for the 10 August exam. Scope and examinee reminders; no question key. |

Official documents retain their historical instructions; they are not current application advice. The CSC does not publish/distribute examination reviewers, as stated in its [examinee guidance](https://onsa.csc5.online/dl/Guide.pdf). No verified official 2020–2025 past-paper answer bank was found.

## Checks and exclusions

- The PDF at `alapan1es.com/wp-content/uploads/2024/01/Phil-CSE-Complete-Reviewer.pdf` has **2019** on its cover. The 2024 upload path does not establish a 2024 edition, so it was excluded from this year range.
- The main Teach Pinas compilation is now headed 2026. Comments from earlier years do not establish PDF edition dates, so REVIO does not relabel it as six separate annual reviewers.
- Several CSC PDFs returned HTTP 403 to a direct Python client. The research browser verified the linked PDF response/page count or indexed document contents; source-page links are retained for navigation when a publisher blocks a direct client. The large 2020 reporter exceeded the research browser's full-content size limit; its indexed content and the separate official advisory corroborate the archive description.
- A publisher page's claim that a key exists is labeled separately from a file whose answer section was inspected. External answer keys were not independently checked item by item.
