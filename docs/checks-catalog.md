# 508 Compliance Check — Checks Catalog

This catalog describes every check in the plugin, the WCAG success criterion
it relates to, its severity, and the remediation guidance shown to users.

## Severity model

Section 508 (Revised 2017) incorporates the WCAG 2.0 success criteria at
levels A and AA by reference. The plugin maps WCAG levels to severities:

| WCAG level | Severity | Meaning |
|---|---|---|
| A | **critical** | Required by Section 508; a failure means the content is not conformant |
| AA | **major** | Required by Section 508; a failure means the content is not conformant |
| AAA | **minor** | Not required by Section 508; best practice |
| (unverifiable) | **manual** | Cannot be decided from markup; flagged for human review, excluded from the score |

## Scoring: opportunities and failures

Every automated check counts its **opportunities**: the elements it evaluated,
each of which could have failed. The score is a true percentage:

```
score = floor(100 × (opportunities − failures) / opportunities)
```

Rounding down means a course with any failure never shows 100%. A course with
nothing to evaluate scores 100%. Manual-review items never enter the score.

| Check | One opportunity is |
|---|---|
| img_alt | each `<img>` |
| heading_structure | each heading after the first in a content item (each level transition) |
| link_text | each `<a href>` |
| iframe_title | each `<iframe>` |
| table_headers | each data table (`<table>` not marked `role="presentation"` / `role="none"`) |

## Where checks run

Every check runs over every rich-text item in the course: course summary,
section summaries, every activity's description (including Text and media
areas), Page content, Book chapters, Lesson pages, Wiki pages, Glossary
entries and Forum posts (staff-written), Assignment activity instructions, Quiz questions
(question text, general feedback, answers and answer feedback, including
questions held in shared question banks), and Text blocks on the course page.

## Curriculum content only

Only content written by course staff is checked: users who hold
`moodle/course:manageactivities` or `moodle/grade:viewall` in the course
(editing and non-editing teachers, managers, admins; configurable as
`staff_capabilities` in `config.php`). Learner-generated content is excluded:

- forum posts, glossary entries and wiki pages not written by staff;
- individual and group wikis (learner workspaces);
- assignment submissions and feedback, database entries, workshop
  submissions, lesson essay answers, quiz responses;
- files in learner-only areas (`learner_file_areas`), and files in forum,
  glossary and wiki areas not uploaded by staff.

Content written by someone who no longer holds a staff role in the course is
treated as learner content and is not checked.

## Checks

### img_alt — Image alternative text

- **WCAG:** 1.1.1 Non-text Content (Level A) · **Severity:** critical · **Automated**
- **Detects:** `<img>` elements with no `alt` attribute. An empty `alt=""` is
  accepted as a decorative image.
- **Remediation:** add `alt` text describing the content or purpose of the
  image; use `alt=""` for purely decorative images.

### heading_structure — Heading structure

- **WCAG:** 1.3.1 Info and Relationships (Level A) · **Severity:** critical · **Automated**
- **Detects:** heading levels that skip (for example `h1` followed by `h3`).
  A content fragment that starts partway through a document is not penalised
  for its first heading.
- **Remediation:** make heading levels increase by one at a time; use CSS for
  font size / weight, never skipped heading levels.

### link_text — Descriptive link text

- **WCAG:** 2.4.4 Link Purpose (In Context) (Level A) · **Severity:** critical · **Automated**
- **Detects:** links (`<a href>`) with no accessible name (no text,
  `aria-label`, `title`, or image with `alt`), and generic labels such as
  "click here", "here", "read more", "more", "details", "link", "go"
  (trailing punctuation ignored). A generic label is accepted when the link
  has a descriptive `aria-label`. Anchors without `href` are not links.
- **Remediation:** use short, descriptive link text that makes sense out of
  context ("View the course syllabus", not "click here").

### iframe_title — Embedded frame title

- **WCAG:** 2.4.1 Bypass Blocks (Level A) · **Severity:** critical · **Automated**
- **Detects:** `<iframe>` elements with no `title` attribute, or a blank one.
- **Remediation:** add a `title` attribute describing the frame's content.

### table_headers — Table headers

- **WCAG:** 1.3.1 Info and Relationships (Level A) · **Severity:** critical · **Automated**
- **Detects:** data tables containing no `<th>` header cells. Tables marked
  `role="presentation"` or `role="none"` are declared layout tables and are
  skipped.
- **Remediation:** add header cells (`th`) with appropriate `scope`
  attributes, or a caption; rebuild layout tables with divs.

### media_captions — Media captions (manual review)

- **WCAG:** 1.2.2 Captions (Level A) · **Severity:** manual · **Not automated**
- **Flags:** `<video>` / `<audio>` elements without a `<track>` element, and
  media files anywhere in the course's content areas (mp4, mov, avi, mkv,
  webm, mp3, m4a, wav, ogg, oga).
  Whether captions actually exist cannot be decided from markup, so these are
  review items, not failures.
- **Remediation:** ensure captions for pre-recorded video (and audio
  description where needed); provide transcripts for audio-only content.

### document_files — Document accessibility (manual review)

- **WCAG:** 1.1.1 Non-text Content (Level A) · **Severity:** manual · **Not automated**
- **Flags:** document files anywhere in the course's content areas (pdf, doc,
  docx, ppt, pptx, xls, xlsx, odt, odp, ods): File and Folder resources, and
  files embedded in descriptions, pages, books, questions and so on. Learner
  submissions, feedback files, user files and backups are excluded
  (`excluded_file_components` in `config.php`). Tagged / accessibility-checked status cannot be verified
  from the file name, so these are review items.
- **Remediation:** ensure the document is tagged for accessibility (for
  example an accessibility-checked PDF) or provide an accessible alternative
  such as HTML content.

### packaged_content — Packaged and external content (manual review)

- **WCAG:** 4.1.2 Name, Role, Value (Level A) · **Severity:** manual · **Not automated**
- **Flags:** SCORM packages, H5P activities, IMS content packages and External
  tools (LTI). Their content cannot be inspected from Moodle.
- **Remediation:** review with a screen reader and keyboard only; ask the
  vendor for an accessibility conformance report (VPAT / ACR).

## Extending

New checks implement `local_a11y508\checks\check_interface` (usually by
extending `abstract_check`), declare their code / WCAG reference / severity /
automation status, and are added to `checker::CHECK_CLASSES`. `analyze(\DOMXPath $xpath)` returns
`['opportunities' => int, 'issues' => [...]]`; the engine parses each content
item once and passes the same XPath to every check. Add matching
`check_<code>`, `issue_<code>` and `remediation_<code>` strings to
`lang/en/local_a11y508.php`. Keep `analyze()` pure so the check stays
unit-testable.
