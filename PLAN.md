# 508 Compliance Check (local_a11y508) — Development Plan

This document is the build plan for the plugin. It records the design
decisions, the architecture, the delivery phases, and the known risks, so
the work can continue across sessions without re-deriving anything.

## 1. Goal and scope

A Moodle plugin that performs a Section 508 / WCAG accessibility compliance
check on a course and on course content, and reports the results back to the
user who runs it:

- **Course-level report** — run inside a course by a Teacher, Course Creator,
  Manager, or Site Administrator. Shows a 508 compliance score plus a list of
  the content items (sections, activities, resources, blocks) that need
  fixing, each with a link to the item and the action needed to correct it.
- **Site-level report** — run by the Site Administrator. Shows a compliance
  score for every course in the instance, when each course's report was last
  run, and totals for how many courses are compliant and how many are not.

Target compatibility: **Moodle 4.5.x through 5.3.x**.

## 2. Key design decisions

| Decision | Choice | Rationale |
|---|---|---|
| Plugin type | `local` (`local_a11y508`) | The plugin needs both a course-scoped page and a site-admin page. A `local` plugin hosts both cleanly; a `report` plugin would put the site page under Site administration > Reports but does not naturally host the course-scoped check page. Mirrors the house pattern of `local_aiagentblock`. |
| Machine name | `local_a11y508` | Moodle validates plugin folder names with `core_component::is_valid_plugin_name()` (`/^[a-z](?:[a-z0-9_](?!__))*[a-z0-9]+$/`): the name **must start with a lowercase letter**, so `508check` would be silently ignored. `a11y` (the accessibility numeronym) + `508` keeps the meaning. The friendly name shown in the UI is "508 Compliance Check". Renaming before first deployment is a one-line change in `version.php`, `db/access.php`, `settings.php`, the lang file, and the namespaces. |
| Compliance standard | WCAG 2.x success criteria | Revised Section 508 (Jan 2017) incorporates WCAG 2.0 levels A and AA by reference. Checks cite WCAG success criteria; severity is derived from the WCAG level (A = critical, AA = major, AAA = minor). |
| Manual-review class | `manual` severity | Captions and document tagging cannot be verified from markup, so those items are flagged for human review. They are listed in the report but excluded from the score (they are a review backlog, not verdicts). |
| Score | Percentage of automated checks passed | Every (content item × automated check) pair is one check. Simple, explainable to users, and stable across releases. |
| Compliance classification | Score ≥ threshold AND (configurable) zero critical issues | Default threshold 90; default critical-blocks on, because Section 508 requires all Level A criteria to be met. Both are site settings. |
| Persistence | Every run stored (`runs` + `issues` tables) | The site report must show when each course was last checked and by whom; stored runs also enable future issue diffing (new / resolved between runs). |
| Check implementation | Pure HTML analyzers (DOMDocument + DOMXPath) | No database or global state inside `analyze_html()`, so checks are unit-testable in isolation and the engine stays thin. |

## 3. Architecture

Repository root is the plugin root (house convention). Install by copying
(or cloning) the tree into the Moodle plugin directory (see §14).

```
version.php            Plugin metadata (component, version, requires, supported).
settings.php           Admin settings page + site report admin-tree registration.
lib.php                Reserved for future lib.php callbacks (currently empty).
config.php             Code-level defaults (thresholds, budgets, file extensions).
check.php              Course report page: /local/a11y508/check.php?id=<courseid>.
sitereport.php         Site report page: /local/a11y508/sitereport.php.
styles.css             Report styling.
db/
  access.php           Capabilities (view, run, adminreport).
  install.xml          Tables: local_a11y508_runs, local_a11y508_issues.
lang/en/
  local_a11y508.php    All user-facing strings (check names, descriptions,
                       remediation guidance, report UI).
classes/
  checker.php          Engine: collect content, run checks, score, persist,
                       site summaries, run-all with time budget.
  checks/
    check_interface.php   Contract every check implements.
    abstract_check.php    Shared DOM loading + language accessors.
    image_alt.php          WCAG 1.1.1 — img without alt.
    heading_structure.php WCAG 1.3.1 — skipped heading levels.
    link_text.php          WCAG 2.4.4 — empty / generic link text.
    iframe_title.php       WCAG 2.4.1 — iframe without title.
    table_headers.php      WCAG 1.3.1 — table without th.
    media_captions.php     WCAG 1.2.2 — media without track (manual).
templates/
  check_report.mustache    Course report rendering.
  site_report.mustache     Site report rendering.
amd/src/sitereport.js      Not-yet-wired enhancement (button state on run-all).
pix/icon.svg               Plugin icon.
tests/checker_test.php     Unit tests for the pure analyzers.
docs/checks-catalog.md     Full check catalog with remediation guidance.
```

Engine flow (`classes/checker.php`):

1. Collect HTML content items — section summaries (labels) and page
   resources stored in HTML format — each with its edit URL.
2. Run every registered check over each item; each finding becomes an issue
   with check code, WCAG reference, severity, item link, description and
   remediation text.
3. Build the manual-review inventory (document and media file resources).
4. Compute the score and compliance status from the configured threshold and
   critical-blocks setting.
5. Persist the run and its issues; return the run id.

## 4. Data model

- `local_a11y508_runs` — one row per check run: courseid, userid (who ran
  it), timemodified, score (0–100), status (`compliant` / `noncompliant`),
  totalchecks, critical/major/minor/manual counts. Indexed on courseid.
- `local_a11y508_issues` — one row per issue: runid (FK), courseid,
  checkcode, severity, wcag, itemtype (`section` / `page` / `file`), itemid,
  itemname, itemurl (link to the item that needs fixing), description,
  remediation. Indexed on runid and courseid.

Runs are never overwritten: the site report reads the latest run per course,
and history is preserved for future diffing.

## 5. Checks (v0.1 catalog)

| Code | WCAG | Level | Severity | Automated | Detects |
|---|---|---|---|---|---|
| `img_alt` | 1.1.1 | A | critical | yes | `<img>` without an `alt` attribute |
| `heading_structure` | 1.3.1 | A | critical | yes | Heading levels that skip (h1 → h3) |
| `link_text` | 2.4.4 | AA | major | yes | Links with no accessible name; generic labels ("click here") |
| `iframe_title` | 2.4.1 | A | critical | yes | `<iframe>` without a `title` attribute |
| `table_headers` | 1.3.1 | A | critical | yes | `<table>` without any `<th>` cells |
| `media_captions` | 1.2.2 | A | manual | no | `<video>` / `<audio>` without `<track>`; media file resources |
| `document_files` | 1.1.1 | A | manual | no | Document file resources (tagging unverifiable) |

Full catalog with remediation guidance: `docs/checks-catalog.md`.

## 6. Content coverage

Checked in v0.1:

- Section summaries (labels), HTML format only.
- Page resources, HTML format only.
- File resources: document / media inventory (manual review).

Planned (see §11): forum posts and introductions, assignment / quiz
introductions, book chapters, H5P and embedded media (flag-only), block
content, quiz question content, plain-text / Markdown sections and pages.

## 7. Roles and capabilities

| Capability | Context | Default roles | Purpose |
|---|---|---|---|
| `local/a11y508:view` | course | teacher, editingteacher, coursecreator, manager | View the course 508 report |
| `local/a11y508:run` | course | teacher, editingteacher, coursecreator, manager | Run / re-run the course check |
| `local/a11y508:adminreport` | system | none (site admin holds all) | Site-wide report + run checks on all courses |

The site capability is deliberately granted to no archetype; grant it to
managers or other roles as required (Roles > define roles > capabilities).

## 8. Pages and navigation

- **Course report** — `/local/a11y508/check.php?id=<courseid>`. Reached by
  URL for now; the site report links to it per course. Discoverability for
  teachers (block or admin-tool entry point) is a v0.4 item.
- **Site report** — `/local/a11y508/sitereport.php`, registered in the admin
  tree under Site administration > Plugins > Local plugins > *508 compliance:
  all courses*.
- **Settings** — Site administration > Plugins > Local plugins > *508
  Compliance Check*.

## 9. Settings

| Setting | Default | Purpose |
|---|---|---|
| `local_a11y508/threshold` | 90 | Minimum score for a course to be classified compliant |
| `local_a11y508/criticalblocks` | on | Any critical issue ⇒ non-compliant regardless of score |

Code-level defaults (budget, file extension lists) live in `config.php`.

## 10. Scoring and compliance formula

```
totalchecks = (#HTML content items) × (#automated checks)
failed      = issues found by automated checks (manual items excluded)
score       = round(100 × (totalchecks − failed) / totalchecks)   [0–100]
              (100 when a course has no checkable content)

compliant   ⟺  score ≥ threshold  AND  (criticalblocks ⇒ criticalcount = 0)
```

Example: a course with 40 HTML items × 6 automated checks = 240 checks; 12
critical + 6 major findings ⇒ failed = 18 ⇒ score = 93. With critical-blocks
on, the course is **non-compliant** despite the 93 score.

## 11. Delivery phases

- **v0.1 (this commit)** — Scaffolding: engine, six HTML checks, manual
  inventory, two report pages, persistence, settings, capabilities, unit
  tests, docs. Installable; alpha maturity.
- **v0.2** — Verification on a real Moodle: install on a 4.5 instance, run
  unit tests, PHPCS (Moodle coding standard), verify the `mod/file` storage
  assumption and the 5.1+ `public/` layout, tune false positives (layout
  tables), fix whatever staging reveals.
- **v0.3** — Coverage expansion: forum / assignment / book content, H5P and
  embedded-media flags, block content; issue diffing between runs (new vs
  resolved); privacy API provider + data retention policy.
- **v0.4** — Site-admin polish: adhoc task for large sites (replace the
  time-budgeted synchronous pass), CSV export, per-category reports, behat
  tests, teacher-facing entry point (block or admin tool).
- **v1.0** — Documentation polish, screenshots, consider Moodle plugins
  directory submission.

## 12. Testing strategy

- **Unit** — `tests/checker_test.php` covers the pure analyzers (no DB, no
  course). Run with the Moodle PHPUnit harness.
- **Manual staging** — install on Moodle 4.5 and a 5.x instance; seed a
  course with known-bad content; verify score, links, remediation text, and
  the site report totals.
- **PHPCS** — Moodle coding standard via the moodle `phpcs` tooling (v0.2).
- **Behat** — course report + site report flows (v0.4).

## 13. Known limitations and risks (v0.1)

1. **Moodle 5.1+ layout** — 5.1 moved plugin trees under `public/`. Both
   report pages detect the layout and require the correct `config.php` path;
   this must be verified on a live 5.x instance (v0.2).
2. **`mod/file` storage assumption** — the manual inventory assumes file
   resources keep their files under the course-module context in `{files}`.
   If storage differs the inventory degrades to "no items" (no crash); adjust
   the query after staging verification.
3. **Layout tables** — a table used purely for layout is reported as
   missing headers. Remediation text already suggests rebuilding with divs;
   a class-based opt-out is a possible v0.3 refinement.
4. **HTML-only content** — plain-text and Markdown sections / pages are not
   scanned in v0.1 (they cannot contain the markup issues being checked, but
   file / media inventory still applies).
5. **No caption / document-tagging verification** — manual items by design;
   true automation would need media inspection and PDF tag parsing.
6. **Run-all is synchronous** with a 120 s budget on a web request; large
   sites should move to an adhoc task (v0.4). A single very large course
   could still exceed the budget within one course.
7. **No issue diffing yet** — every run is stored; comparing runs to show
   newly-introduced vs resolved issues is v0.3.
8. **No privacy provider yet** — runs store the userid of whoever ran the
   check; a privacy API provider and retention policy land in v0.3.

## 14. Installation

Moodle ≤ 5.0 — copy the tree to `<moodle>/local/a11y508/`.
Moodle ≥ 5.1 — copy the tree to `<moodle>/public/local/a11y508/`.
Then Site administration > Notifications (or Plugins > Overview) and upgrade.
The destination folder **must** be named `a11y508` (Moodle silently ignores
plugins whose folder name is invalid).

## 15. Open items

- None blocking. The machine name (`local_a11y508`) was chosen because the
  literal `508check` is invalid per Moodle's validator; it can be renamed
  before first deployment if a different name is preferred.
