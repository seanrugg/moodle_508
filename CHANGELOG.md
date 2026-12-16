# Changelog

All notable changes to this project are documented in this file.

## 0.1.0-alpha (2026-12-16)

Initial scaffolding.

- Plugin skeleton for `local_a11y508` (508 Compliance Check), targeting
  Moodle 4.5 – 5.3 (`requires` 2024100700, `supported` [450, 530]).
- Check engine (`classes/checker.php`): collects section summaries and page
  resources, runs registered checks, scores the course, persists runs and
  issues, and provides site-wide summaries.
- Six HTML checks: image alt text (WCAG 1.1.1), heading structure (1.3.1),
  descriptive link text (2.4.4), iframe titles (2.4.1), table headers
  (1.3.1), media captions (1.2.2, manual review); plus a manual document /
  media file inventory.
- Course report page (`check.php`) with score, status, issue list, links to
  the content items, and remediation guidance.
- Site report page (`sitereport.php`) with per-course scores, last-run times,
  and compliant / non-compliant totals; "run check on all courses" with a
  time budget.
- Database: `local_a11y508_runs` and `local_a11y508_issues` tables.
- Capabilities: `local/a11y508:view`, `local/a11y508:run`,
  `local/a11y508:adminreport`.
- Settings: compliance threshold and critical-issues-block-compliance.
- Unit tests for the pure analyzers; dual-layout `config.php` require for the
  Moodle 5.1+ `public/` directory change; documentation (PLAN.md,
  CLAUDE.md, docs/checks-catalog.md).
