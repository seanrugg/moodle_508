# Changelog

All notable changes to this project are documented in this file.

## 0.2.1-alpha (2026-12-17)

### Changed
- **Curriculum content only.** Learner-generated content is no longer
  checked: forum posts, glossary entries and wiki pages count only when
  written by course staff; individual and group wikis are skipped; files in
  learner areas (database entries, workshop submissions, lesson essays, quiz
  responses) and learner-uploaded forum / glossary / wiki files are skipped.
  Staff = `moodle/course:manageactivities` or `moodle/grade:viewall` in the
  course (configurable in `config.php`).
- Course report states that only curriculum content is checked.

## 0.2.0-alpha (2026-12-17)

Fixes the installation failure and implements the full requirements.

### Fixed
- `install.xml`: `KEY TYPE="float"` is not a valid XMLDB key type and stopped
  installation with `ddlxmlfileerror`. Course ids are now foreign keys to
  `{course}`. Validated against Moodle's `xmldb.xsd`.
- `check.php` / `sitereport.php` exited with a blank page: the
  `MOODLE_INTERNAL` guard ran before `config.php` was loaded.
- SQL used `course_modules.courseid` (the column is `course`), looked for a
  `file` module (it is `mod_resource`), used a raw `LIMIT` (not portable to
  SQL Server), and keyed the site report's runs by run id instead of course id.
- Site report used toggle attributes deprecated since Moodle 4.5.

### Changed
- **Score is a true percentage** of potential issues passed: every image,
  link, heading transition, frame and data table evaluated is one
  opportunity. Rounded down, so any failure keeps a course below 100%.
- WCAG 2.4.4 (link purpose) is Level A: link-text failures are now critical.
- Course report groups results by check in collapsible sections (native
  `details`/`summary`, no JavaScript) with pass rate, the action needed, and
  a table of every item to fix with a link to its editor.
- Background checks: "Run check" on the site report queues one adhoc task per
  course (deduplicated) instead of a time-budgeted web request.

### Added
- Full course coverage: course summary, sections, every activity description,
  Page, Book, Lesson, Wiki, Glossary, Forum posts, Assignment instructions,
  Quiz questions (including shared question banks in 5.x), Text blocks, all
  document and media files in course content areas, and SCORM / H5P / IMS /
  LTI flagged for manual review.
- Site report under Site administration > Reports: courses with issues,
  compliant / not compliant / not checked, average score, per-course score,
  status, issue counts, last run, run by, last notified; filter, sort,
  search, paging, select all.
- Notifications: select courses, choose roles (any role assignable in a
  course, including custom roles), edit subject and message with
  placeholders, send through the Moodle message API to enrolled users only.
  Defaults are site settings. Every send is logged.
- Capability `local/a11y508:notify`; message provider `compliancenotice`.
- Course navigation entry (course "More" menu).
- Privacy API provider (anonymises user references; keeps course history).
- Tables `local_a11y508_checkstats` and `local_a11y508_notices`.
- Unit tests for opportunity counting and scoring.

### Removed
- Unwired `amd/src/sitereport.js`.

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
