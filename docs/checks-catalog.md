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

## Checks

### img_alt — Image alternative text

- **WCAG:** 1.1.1 Non-text Content (Level A) · **Severity:** critical · **Automated**
- **Detects:** `<img>` elements with no `alt` attribute. An empty `alt=""` is
  accepted as a decorative image.
- **Where it runs:** section summaries, page resources.
- **Remediation:** add `alt` text describing the content or purpose of the
  image; use `alt=""` for purely decorative images.

### heading_structure — Heading structure

- **WCAG:** 1.3.1 Info and Relationships (Level A) · **Severity:** critical · **Automated**
- **Detects:** heading levels that skip (for example `h1` followed by `h3`).
  A content fragment that starts partway through a document is not penalised
  for its first heading.
- **Where it runs:** section summaries, page resources.
- **Remediation:** make heading levels increase by one at a time; use CSS for
  font size / weight, never skipped heading levels.

### link_text — Descriptive link text

- **WCAG:** 2.4.4 Link Purpose (In Context) (Level AA) · **Severity:** major · **Automated**
- **Detects:** links with no accessible name (no text, `aria-label`, `title`,
  or image with `alt`), and generic labels such as "click here", "here",
  "read more", "more", "details", "link", "go".
- **Where it runs:** section summaries, page resources.
- **Remediation:** use short, descriptive link text that makes sense out of
  context ("View the course syllabus", not "click here").

### iframe_title — Embedded frame title

- **WCAG:** 2.4.1 Bypass Blocks (Level A) · **Severity:** critical · **Automated**
- **Detects:** `<iframe>` elements with no `title` attribute.
- **Where it runs:** section summaries, page resources.
- **Remediation:** add a `title` attribute describing the frame's content.

### table_headers — Table headers

- **WCAG:** 1.3.1 Info and Relationships (Level A) · **Severity:** critical · **Automated**
- **Detects:** `<table>` elements containing no `<th>` header cells.
- **Known limitation:** a table used purely for layout is also reported; the
  remediation text covers rebuilding it with divs.
- **Where it runs:** section summaries, page resources.
- **Remediation:** add header cells (`th`) with appropriate `scope`
  attributes, or a caption; rebuild layout tables with divs.

### media_captions — Media captions (manual review)

- **WCAG:** 1.2.2 Captions (Level A) · **Severity:** manual · **Not automated**
- **Flags:** `<video>` / `<audio>` elements without a `<track>` element, and
  media file resources (mp4, mov, avi, mkv, webm, mp3, m4a, wav, ogg, oga).
  Whether captions actually exist cannot be decided from markup, so these are
  review items, not failures.
- **Remediation:** ensure captions for pre-recorded video (and audio
  description where needed); provide transcripts for audio-only content.

### document_files — Document accessibility (manual review)

- **WCAG:** 1.1.1 Non-text Content (Level A) · **Severity:** manual · **Not automated**
- **Flags:** document file resources (pdf, doc, docx, ppt, pptx, xls, xlsx,
  odt, odp, ods). Tagged / accessibility-checked status cannot be verified
  from the file name, so these are review items.
- **Remediation:** ensure the document is tagged for accessibility (for
  example an accessibility-checked PDF) or provide an accessible alternative
  such as HTML content.

## Extending

New checks implement `local_a11y508\checks\check_interface` (usually by
extending `abstract_check`), declare their code / WCAG reference / severity /
automation status, and are added to `checker::CHECK_CLASSES`. Add matching
`check_<code>`, `issue_<code>` and `remediation_<code>` strings to
`lang/en/local_a11y508.php`. Keep `analyze_html()` pure so the check stays
unit-testable.
