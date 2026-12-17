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
| Score | Percentage of potential issues passed | Every element a check evaluates (image, link, heading transition, frame, data table) is one opportunity. score = floor(100 × passed / opportunities). A true percentage, decided 2026-12-17. |
| Compliance classification | Score ≥ threshold AND (configurable) zero critical issues | Default threshold 90; default critical-blocks on, because Section 508 requires all Level A criteria to be met. Both are site settings. |
| Persistence | Every run stored (`runs` + `issues` tables) | The site report must show when each course was last checked and by whom; stored runs also enable future issue diffing (new / resolved between runs). |
| Check implementation | Pure HTML analyzers (DOMDocument + DOMXPath) | No database or global state inside `analyze()`; each content item is parsed once and the XPath shared by all checks. |
| Site-wide runs | Adhoc task per course | Large sites are checked by cron, not inside a web request. Deduplicated. |
| Notifications | Moodle message API, enrolled users only | Respects user notification preferences; recipients = active enrolment AND a selected role (direct or inherited). |
| DB portability | DML only, no vendor SQL, no CLOB comparisons | Moodle 4.5 supports MySQL, MariaDB, PostgreSQL, SQL Server, Oracle; 5.0+ dropped Oracle. |

## 3. Architecture

Repository root is the plugin root. Install into `local/a11y508/`
(Moodle ≤ 5.0) or `public/local/a11y508/` (Moodle ≥ 5.1).

```
version.php            Plugin metadata.
settings.php           Settings page + site report under Site admin > Reports.
lib.php                Course navigation entry (course "More" menu).
config.php             Code-level defaults (extensions, excluded file components, paging).
check.php              Course report page.
sitereport.php         Site report page (filter, sort, search, page, queue, notify).
notify.php             Notification form page.
db/access.php          Capabilities: view, run, adminreport, notify.
db/install.xml         Tables: runs, checkstats, issues, notices.
db/messages.php        Message provider: compliancenotice.
classes/
  checker.php          Engine: run, score, persist, queue, site summaries.
  content_collector.php Every rich-text item + manual-review inventory in a course.
  notifier.php         Recipients (enrolled + role), placeholders, sending, logging.
  task/run_course_check.php  Adhoc task.
  form/notify_form.php Notification form.
  privacy/provider.php Privacy API.
  checks/              One class per check (analyze(DOMXPath) → opportunities + issues).
templates/             check_report, site_report.
tests/checker_test.php Analyzer and scoring unit tests.
docs/checks-catalog.md Check catalog, opportunity definitions, remediation.
```

## 4. Data model

- `local_a11y508_runs` — one row per run: courseid, userid (0 = system),
  timemodified, score, status, itemcount, totalchecks (opportunities),
  failedchecks, critical/major/minor/manual counts.
- `local_a11y508_checkstats` — per run and check: opportunities, failures.
- `local_a11y508_issues` — one row per issue: runid, courseid, checkcode,
  severity, wcag, itemtype, itemid, itemname, itemurl (editor link),
  description, remediation.
- `local_a11y508_notices` — one row per course per send: courseid, runid,
  senderid, recipients, roleids, subject, timecreated.

Runs are never overwritten; reports read the latest run per course.

## 5. Checks

| Code | WCAG | Level | Severity | Automated | Detects |
|---|---|---|---|---|---|
| `img_alt` | 1.1.1 | A | critical | yes | `<img>` without an `alt` attribute |
| `heading_structure` | 1.3.1 | A | critical | yes | Heading levels that skip (h1 → h3) |
| `link_text` | 2.4.4 | A | critical | yes | Links with no accessible name; generic labels ("click here") |
| `iframe_title` | 2.4.1 | A | critical | yes | `<iframe>` without a `title` attribute |
| `table_headers` | 1.3.1 | A | critical | yes | `<table>` without any `<th>` cells |
| `media_captions` | 1.2.2 | A | manual | no | `<video>` / `<audio>` without `<track>`; media files in course content areas |
| `document_files` | 1.1.1 | A | manual | no | Document files in course content areas (tagging unverifiable) |
| `packaged_content` | 4.1.2 | A | manual | no | SCORM, H5P, IMS content, External tool (LTI) |

Full catalog with remediation guidance: `docs/checks-catalog.md`.

## 6. Content coverage

Checked: course summary, section summaries, every activity description
(intro, including Text and media areas), Page, Book chapters, Lesson pages,
Wiki pages (rendered content), Glossary entries, Forum posts, Assignment
activity instructions, Quiz questions used in the course's quizzes (text,
general feedback, answers, answer feedback; pinned or latest version; shared
5.x question banks included), Text blocks on the course page. Files: every
document / media file in the course context and below, except learner and
system areas. Plain-text content is skipped (it cannot contain markup).

Curriculum content only (decided 2026-12-17): learner-generated content is
excluded. Forum posts, glossary entries and wiki pages count only when a
staff member (manageactivities or grade:viewall in the course) wrote them;
individual and group wikis are skipped; learner file areas are skipped.

Not yet: random-question pools (questions not placed in a quiz), Database
activity templates and entries, Feedback / Survey items, Workshop
instructions beyond the description, blocks other than Text blocks, H5P
content inside the content bank.

## 7. Roles and capabilities

| Capability | Context | Default roles | Purpose |
|---|---|---|---|
| `local/a11y508:view` | course | teacher, editingteacher, coursecreator, manager | View the course 508 report |
| `local/a11y508:run` | course | teacher, editingteacher, coursecreator, manager | Run / re-run the course check |
| `local/a11y508:adminreport` | system | none (site admin holds all) | Site-wide report + queue checks |
| `local/a11y508:notify` | system | none (site admin holds all); RISK_SPAM | Send compliance notices to course staff |

The site capability is deliberately granted to no archetype; grant it to
managers or other roles as required (Roles > define roles > capabilities).

## 8. Pages and navigation

- **Course report** — `/local/a11y508/check.php?id=<courseid>`, linked from
  the course "More" menu for users with `view`, and from the site report.
- **Site report** — `/local/a11y508/sitereport.php`, under Site
  administration > Reports > *508 compliance: all courses*. Registered
  outside `$hassiteconfig` so roles granted `adminreport` can reach it.
- **Notify** — `/local/a11y508/notify.php`, from the site report.
- **Settings** — Site administration > Plugins > Local plugins > *508
  Compliance Check*.

## 9. Settings

| Setting | Default | Purpose |
|---|---|---|
| `local_a11y508/threshold` | 90 | Minimum score for a course to be classified compliant |
| `local_a11y508/criticalblocks` | on | Any critical issue ⇒ non-compliant regardless of score |
| `local_a11y508/notifyroles` | editingteacher, teacher, manager | Roles pre-selected on the notify form |
| `local_a11y508/notifysubject` | "508 compliance issues in {coursename}" | Default subject |
| `local_a11y508/notifymessage` | Message with links to course and report | Default message (HTML) |

Code-level defaults (file extension lists, excluded file components, site
report page size) live in `config.php`.

## 10. Scoring and compliance formula

```
opportunities = elements evaluated by automated checks
failures      = elements that failed (manual items excluded)
score         = floor(100 × (opportunities − failures) / opportunities)
                (100 when there is nothing to evaluate)

compliant  ⟺  score ≥ threshold  AND  (criticalblocks ⇒ criticalcount = 0)
```

Example: 200 images, links, headings, frames and tables evaluated; 6 fail ⇒
score = floor(97.0) = 97. With critical-blocks on and any Level A failure,
the course is **not compliant** despite the 97.

## 11. Delivery phases

- **v0.1** — Scaffolding (failed to install: invalid XMLDB key type).
- **v0.2 (this release)** — Install fix; true-percentage scoring; full course
  coverage; collapsible course report; site report under Reports; background
  checks; staff notifications; privacy provider. Tested on Moodle 4.5.17+
  (MariaDB 10.11) and 5.3.2+ (PostgreSQL 16).
- **v0.3** — Issue diffing between runs (new / resolved); scheduled task to
  re-check courses changed since their last run; CSV export; events for
  check runs and notices; Behat tests.
- **v0.4** — Coverage of remaining areas (section 6 "Not yet"); more checks
  (colour contrast in inline styles, form labels, language of parts).
- **v1.0** — Plugins directory submission.

## 12. Testing strategy

- **Unit** — `tests/checker_test.php` covers the pure analyzers (no DB, no
  course). Run with the Moodle PHPUnit harness.
- **Manual staging** — install on Moodle 4.5 and a 5.x instance; seed a
  course with known-bad content; verify score, links, remediation text, and
  the site report totals.
- **PHPCS** — Moodle coding standard via the moodle `phpcs` tooling (v0.2).
- **Behat** — course report + site report flows (v0.4).

## 13. Known limitations and risks

1. **Automated checks find only markup problems.** Captions, document
   tagging, reading order, colour contrast in images and packaged content
   need a person. The report says so and lists those items separately.
2. **Wiki pages** are checked from their rendered cache, which Moodle
   refreshes on view; a page edited and never viewed may be stale.
3. **Authorship decides curriculum vs learner content.** Content written by
   a teacher who has since left the course (no staff role) is treated as
   learner content and skipped. Collaborative wiki pages last edited by a
   student are skipped even if a teacher wrote them first.
4. **Quiz question links** open the question editor in the quiz's context;
   the user needs edit rights on the question's bank.
5. **Moodle 5.3 on MariaDB 11.4 / PostgreSQL 17** was not available in the
   test container; 5.3 was tested on PostgreSQL 16 with the version gate
   lowered in a throwaway copy. SQL Server and Oracle were not tested.

## 14. Installation

Moodle ≤ 5.0 — copy the tree to `<moodle>/local/a11y508/`.
Moodle ≥ 5.1 — copy the tree to `<moodle>/public/local/a11y508/`.
Then Site administration > Notifications (or Plugins > Overview) and upgrade.
The destination folder **must** be named `a11y508` (Moodle silently ignores
plugins whose folder name is invalid).

## 15. Open items

- Confirm on the CDET test instance (Moodle 5.3.1, MariaDB).
- Confirm the staff definition (manageactivities or grade:viewall) fits
  CDET's role setup.

