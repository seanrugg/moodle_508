# 508 Compliance Check for Moodle

A Moodle plugin that runs a **Section 508 / WCAG accessibility check** on a
whole course and reports the result: a compliance score, every item that
needs fixing with a link straight to its editor, and the action needed.
Site administrators get a site-wide report and can notify course staff.

**Compatibility:** Moodle 4.5.x – 5.3.x · **Databases:** every database Moodle
supports natively · **Component:** `local_a11y508` · **Maturity:** alpha (0.2.0)

## Features

### Course report

`/local/a11y508/check.php?id=<courseid>`, also in the course's **More** menu.

- **Compliance score**: the percentage of potential issues that passed. Every
  image, link, heading transition, frame and data table the checks evaluate
  is one potential issue. The score is rounded down, so any failure keeps a
  course below 100%.
- **Compliant / not compliant** status from a configurable threshold, with
  any critical (WCAG Level A) issue blocking compliance by default.
- **Results by check**: one collapsible section per check with its WCAG
  reference, severity, pass rate and the action needed, plus a table of every
  item to fix. Each item links straight to the place where it is edited
  (section, activity settings, book chapter, lesson page, wiki page, glossary
  entry, forum post, quiz question, and so on).
- **Manual review**: documents, media, SCORM, H5P, IMS packages and external
  tools are listed for a person to check. They never change the score.
- Available to teachers, non-editing teachers, managers, course creators and
  site administrators.

### What is checked

**Curriculum content only.** Content written by course staff is checked;
learner-generated content (student forum posts, glossary entries and wiki
pages, submissions, database entries, quiz responses) is not.

Every rich-text area of the course's instructional content: course summary, section summaries, every
activity and resource description (including Text and media areas), Page
content, Book chapters, Lesson pages, Wiki pages, Glossary entries, Forum
posts (staff-written), Assignment instructions, Quiz questions (text, feedback and answers,
including questions in shared question banks), and Text blocks. Documents and
media files are found anywhere in the course's content areas.

Checks: image alt text (WCAG 1.1.1), heading structure (1.3.1), link text
(2.4.4), frame titles (2.4.1), table headers (1.3.1), plus manual review of
media captions (1.2.2), documents (1.1.1) and packaged content (4.1.2).
See [docs/checks-catalog.md](docs/checks-catalog.md).

### Site report

Site administration > Reports > **508 compliance: all courses**.

- Totals: courses, courses with compliance issues, compliant, not compliant,
  not checked yet, average score.
- Per course: score, status, issue counts, last run, who ran it, when staff
  were last notified. Filter, sort, search and page through courses.
- **Run check** on selected or all courses (runs in the background on cron).
- **Notify staff** of selected courses: choose the roles (any role assignable
  in a course, including custom roles), edit the subject and message, and
  send. Only users **enrolled** in the course who hold a selected role are
  notified. The default message links to the course and its 508 report.

## Requirements

- Moodle 4.5 or later, up to 5.3.
- Cron running (for site-wide checks and message delivery).
- No external services or dependencies.

## Installation

1. Put the plugin in a folder named **`a11y508`**:
   - Moodle 4.5 – 5.0: `<moodle>/local/a11y508/`
   - Moodle 5.1+: `<moodle>/public/local/a11y508/`

   ```bash
   git clone https://github.com/seanrugg/moodle_508.git /path/to/moodle/public/local/a11y508
   ```
2. Site administration > Notifications to install.
3. Review the settings: Site administration > Plugins > Local plugins >
   **508 Compliance Check** (threshold, critical-blocks, default notification
   roles, subject and message).
4. To let managers or other roles use the site report or send notices, grant
   `local/a11y508:adminreport` and `local/a11y508:notify` (system context).

## Capabilities

| Capability | Context | Default |
|---|---|---|
| `local/a11y508:view` | course | editingteacher, teacher, coursecreator, manager |
| `local/a11y508:run` | course | editingteacher, teacher, coursecreator, manager |
| `local/a11y508:adminreport` | system | site administrators only |
| `local/a11y508:notify` | system | site administrators only |

## Notification placeholders

`{coursename}` `{courseshortname}` `{courseurl}` `{reporturl}` `{score}`
`{status}` `{critical}` `{major}` `{minor}` `{manual}` `{lastrun}` `{sitename}`

Notices go through the Moodle message API, so each user's notification
preferences (web, email, mobile) apply.

## Privacy

The plugin stores who ran each check and who sent each notice. A privacy
deletion request anonymises those references and keeps the course's
compliance history.

## Testing

`tests/checker_test.php` covers the analyzers and scoring:

```bash
vendor/bin/phpunit --filter local_a11y508
```

## License

GNU GPL v3 or later.
