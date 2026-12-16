# 508 Compliance Check for Moodle

A Moodle plugin that runs a **Section 508 / WCAG accessibility compliance
check** on a course and reports the results to the user who runs it: a
compliance score, the content items that need fixing (with links straight to
them), and the action needed to correct each issue. Site administrators get a
site-wide report covering every course in the instance.

**Compatibility:** Moodle 4.5.x – 5.3.x · **Component:** `local_a11y508` ·
**Maturity:** alpha (0.1.0)

## Features

- **Course report** (`/local/a11y508/check.php?id=<courseid>`)
  - Compliance score (0–100) and compliant / not-compliant status.
  - Every issue listed with its WCAG reference, severity, a link to the exact
    content item that needs fixing (section, page, or file resource), and the
    action needed to correct it.
  - Manual-review items (media captions, document tagging) listed separately —
    they cannot be verified automatically and do not affect the score.
  - Run or re-run the check at any time; results are stored so the report
    always shows when it was last run and by whom.
- **Site report** (Site administration > Plugins > Local plugins > *508
  compliance: all courses*)
  - Compliance score and last-run time for every course in the instance.
  - Totals: compliant courses, not-compliant courses, courses without a
    report, and the average score.
  - "Run check on all courses" with a time budget; run it again to continue.
- **Checks (v0.1):** image alt text (WCAG 1.1.1), heading structure (1.3.1),
  descriptive link text (2.4.4), iframe titles (2.4.1), table headers (1.3.1),
  media captions (1.2.2, manual), document accessibility (1.1.1, manual).
  See [docs/checks-catalog.md](docs/checks-catalog.md).
- **Configurable scoring:** compliance threshold and whether critical issues
  block compliance (Site administration > Plugins > Local plugins > *508
  Compliance Check*).

## Requirements

- Moodle 4.5 or higher (tested range: 4.5 – 5.3).
- No external dependencies; uses PHP's built-in DOMDocument.

## Installation

1. Copy this repository's contents into your Moodle plugin directory, making
   sure the destination folder is named **`a11y508`**:
   - Moodle 4.5 – 5.0: `<moodle>/local/a11y508/`
   - Moodle 5.1+: `<moodle>/public/local/a11y508/`

   ```bash
   git clone https://github.com/seanrugg/moodle_508.git /path/to/moodle/local/a11y508
   ```

   Moodle silently ignores plugins whose folder name is invalid, and plugin
   names must start with a lowercase letter — that is why the component is
   `local_a11y508` ("a11y" is the accessibility numeronym) rather than
   `local_508check`.
2. Log in as Site Administrator and complete the upgrade
   (Site administration > Notifications, or Plugins > Overview).
3. Optionally adjust the scoring settings under Site administration > Plugins
   > Local plugins > *508 Compliance Check*.

## Usage

### Course report

Teachers, course creators, managers, and site administrators can run the
check inside a course at:

```
https://your-moodle/local/a11y508/check.php?id=<courseid>
```

(The course id is the `id` parameter in the course URL.) The page shows the
latest stored report, with a button to run or re-run the check.

### Site report

Site administrators find it under:

```
Site administration > Plugins > Local plugins > 508 compliance: all courses
```

It lists every course with its score, status, last-run time, and issue
counts, plus site totals. Each row links to that course's report.

## Scoring

- Every (content item × automated check) pair is one check. The score is the
  percentage of checks that found nothing wrong.
- Manual-review items (captions, document tagging) are listed but excluded
  from the score — they are a review backlog, not verdicts.
- A course is **compliant** when its score is at or above the configured
  threshold (default 90) and — with the default settings — it has no critical
  (WCAG Level A) issues, because Section 508 requires all Level A success
  criteria to be met.

Both values are configurable; see `config.php` for code-level defaults.

## Capabilities

| Capability | Context | Default roles |
|---|---|---|
| `local/a11y508:view` | course | teacher, editingteacher, coursecreator, manager |
| `local/a11y508:run` | course | teacher, editingteacher, coursecreator, manager |
| `local/a11y508:adminreport` | system | none (site administrators hold all capabilities) |

## Development

- The repository root is the plugin root. See `PLAN.md` for the full design
  and delivery plan, and `CLAUDE.md` for the project specification.
- Unit tests for the check analyzers live in `tests/checker_test.php`
  (they are pure — no database needed).
- Check analyzers implement `local_a11y508\checks\check_interface` and must
  stay pure (no database or global state inside `analyze_html()`).

## License

Copyright 2026 Sean Rugge and contributors. Released under the GNU General
Public License, version 3 or later (see `LICENSE`).
