<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English language strings for the 508 Compliance Check plugin.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin name and general strings.
$string['pluginname'] = '508 Compliance Check';
$string['sitereport'] = '508 compliance: all courses';

// Settings.
$string['scoring_header'] = 'Scoring';
$string['scoring_header_desc'] = 'How course compliance is scored and classified. Section 508 incorporates the WCAG 2.0 success criteria at levels A and AA by reference.';
$string['threshold'] = 'Compliance score threshold';
$string['threshold_desc'] = 'The minimum compliance score (0-100) a course must reach to be classified as compliant. The score is the percentage of automated checks that passed.';
$string['criticalblocks'] = 'Critical issues block compliance';
$string['criticalblocks_desc'] = 'When enabled, a course is classified as non-compliant if it has any critical (WCAG Level A) issue, regardless of its score. This matches the Section 508 requirement that all Level A success criteria are met.';

// Engine / status.
$string['sectionfallback'] = 'Section {$a}';
$string['checkran'] = 'The 508 compliance check has been run. The report below reflects the current course content.';
$string['runalldone'] = 'The 508 compliance check has been run on all {$a} courses.';
$string['runallpartial'] = 'The 508 compliance check was run on {$a->processed} of {$a->total} courses within the time budget. Run the check again to continue where it stopped.';

// Course report page.
$string['score'] = 'Compliance score';
$string['status'] = 'Status';
$string['compliant'] = 'Compliant';
$string['noncompliant'] = 'Not compliant';
$string['lastrun'] = 'Last run';
$string['lastrunby'] = 'Run by';
$string['neverrun'] = 'Never run';
$string['totalchecks'] = 'Checks performed';
$string['criticalcount'] = 'Critical issues';
$string['majorcount'] = 'Major issues';
$string['minorcount'] = 'Minor issues';
$string['manualcount'] = 'Items for manual review';
$string['runcheck'] = 'Run 508 check';
$string['reruncheck'] = 'Re-run 508 check';
$string['runall'] = 'Run check on all courses';
$string['runallnote'] = 'Running the check on every course can take a while. Each pass checks as many courses as it can within the time budget; run it again to continue. Results are stored so this page can show when each course was last checked.';
$string['nocoursereport'] = 'No 508 compliance report has been run for this course yet. Run the check to generate one.';
$string['noissues'] = 'No accessibility issues were found by the automated checks. Items listed under manual review still need a human look.';
$string['issues'] = 'Issues found';
$string['wcag'] = 'WCAG';
$string['severity'] = 'Severity';
$string['action'] = 'Action needed';
$string['check'] = 'Check';
$string['backtocourse'] = 'Back to course';
$string['severity_critical'] = 'Critical';
$string['severity_major'] = 'Major';
$string['severity_minor'] = 'Minor';
$string['severity_manual'] = 'Manual review';

// Site report page.
$string['course'] = 'Course';
$string['totalcourses'] = 'Total courses';
$string['compliantcount'] = 'Compliant courses';
$string['noncompliantcount'] = 'Not compliant courses';
$string['noreportcount'] = 'Courses without a report';
$string['avgscore'] = 'Average score';
$string['viewreport'] = 'View report';
$string['legend'] = 'Issue counts are shown as: C = critical, M = major, m = minor, R = manual review.';

// Content item types.
$string['itemtype_section'] = 'Course section';
$string['itemtype_page'] = 'Page resource';
$string['itemtype_file'] = 'File resource';

// Check names.
$string['check_img_alt'] = 'Image alternative text';
$string['check_heading_structure'] = 'Heading structure';
$string['check_link_text'] = 'Descriptive link text';
$string['check_iframe_title'] = 'Embedded frame title';
$string['check_table_headers'] = 'Table headers';
$string['check_media_captions'] = 'Media captions';
$string['check_document_files'] = 'Document accessibility';

// Issue descriptions ({$a->detail} is filled in by the engine).
$string['issue_img_alt'] = 'An image is missing its alternative text (alt) attribute: {$a->detail}';
$string['issue_heading_structure'] = 'Heading levels skip a level: {$a->detail}';
$string['issue_link_text'] = 'Link text is missing or not descriptive: {$a->detail}';
$string['issue_iframe_title'] = 'An embedded frame (iframe) has no title attribute: {$a->detail}';
$string['issue_table_headers'] = 'A table has no header cells (th): {$a->detail}';
$string['issue_media_captions'] = 'Media may be missing captions; this cannot be verified automatically: {$a->detail}';
$string['issue_document_files'] = 'A document may not be accessible (untagged); this cannot be verified automatically: {$a->detail}';

// Remediation guidance (the action the user needs to take).
$string['remediation_img_alt'] = 'Edit the image and add alternative text (alt) that describes the content or purpose of the image. If the image is purely decorative, give it an empty alt attribute (alt="") instead of leaving the attribute off.';
$string['remediation_heading_structure'] = 'Restructure the headings so that levels increase by one at a time (for example h1, then h2, then h3). Do not skip heading levels to get a particular font size; use CSS for styling instead.';
$string['remediation_link_text'] = 'Replace the link text with a short, descriptive label that makes sense out of context (for example "View the course syllabus" instead of "click here").';
$string['remediation_iframe_title'] = 'Add a title attribute to the embedded frame that briefly describes its content (for example title="Course introduction video").';
$string['remediation_table_headers'] = 'Add header cells (th) with appropriate scope attributes to the table so screen readers can associate each data cell with its headers. If the table is only for layout, consider rebuilding it with divs instead.';
$string['remediation_media_captions'] = 'Review this media manually: make sure captions are available for pre-recorded video (and audio description where needed), and provide a transcript for audio-only content.';
$string['remediation_document_files'] = 'Review this document manually: make sure it is tagged for accessibility (for example an accessibility-checked PDF) or provide an accessible alternative such as HTML content.';
