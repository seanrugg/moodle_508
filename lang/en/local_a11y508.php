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
$string['threshold_desc'] = 'The minimum compliance score (0-100) a course must reach to be classified as compliant. The score is the percentage of potential issues that passed: every image, link, heading, frame and data table the automated checks evaluate is one potential issue.';
$string['criticalblocks'] = 'Critical issues block compliance';
$string['criticalblocks_desc'] = 'When enabled, a course is classified as non-compliant if it has any critical (WCAG Level A) issue, regardless of its score. This matches the Section 508 requirement that all Level A success criteria are met.';

// Engine / status.
$string['sectionfallback'] = 'Section {$a}';
$string['checkran'] = 'The 508 compliance check has been run. The report below reflects the current course content.';

// Course report page.
$string['score'] = 'Compliance score';
$string['status'] = 'Status';
$string['compliant'] = 'Compliant';
$string['noncompliant'] = 'Not compliant';
$string['lastrun'] = 'Last run';
$string['lastrunby'] = 'Run by';
$string['criticalcount'] = 'Critical issues';
$string['majorcount'] = 'Major issues';
$string['minorcount'] = 'Minor issues';
$string['manualcount'] = 'Items for manual review';
$string['runcheck'] = 'Run 508 check';
$string['reruncheck'] = 'Re-run 508 check';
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

// Content item types.
$string['itemtype_section'] = 'Course section';
$string['itemtype_page'] = 'Page';
$string['itemtype_file'] = 'File';
$string['itemtype_course'] = 'Course summary';
$string['itemtype_module'] = 'Activity or resource description';
$string['itemtype_bookchapter'] = 'Book chapter';
$string['itemtype_lessonpage'] = 'Lesson page';
$string['itemtype_wikipage'] = 'Wiki page';
$string['itemtype_glossaryentry'] = 'Glossary entry';
$string['itemtype_forumpost'] = 'Forum post';
$string['itemtype_question'] = 'Quiz question';
$string['itemtype_block'] = 'Text block';

// Check names.
$string['check_img_alt'] = 'Image alternative text';
$string['check_heading_structure'] = 'Heading structure';
$string['check_link_text'] = 'Descriptive link text';
$string['check_iframe_title'] = 'Embedded frame title';
$string['check_table_headers'] = 'Table headers';
$string['check_media_captions'] = 'Media captions';
$string['check_document_files'] = 'Document accessibility';
$string['check_packaged_content'] = 'Packaged and external content';

// Issue descriptions ({$a->detail} is filled in by the engine).
$string['issue_img_alt'] = 'An image is missing its alternative text (alt) attribute: {$a->detail}';
$string['issue_heading_structure'] = 'Heading levels skip a level: {$a->detail}';
$string['issue_link_text'] = 'Link text is missing or not descriptive: {$a->detail}';
$string['issue_iframe_title'] = 'An embedded frame (iframe) has no title attribute: {$a->detail}';
$string['issue_table_headers'] = 'A table has no header cells (th): {$a->detail}';
$string['issue_media_captions'] = 'Media may be missing captions; this cannot be verified automatically: {$a->detail}';
$string['issue_packaged_content'] = 'Packaged or external content cannot be inspected automatically: {$a->detail}';
$string['issue_document_files'] = 'A document may not be accessible (untagged); this cannot be verified automatically: {$a->detail}';

// Remediation guidance (the action the user needs to take).
$string['remediation_img_alt'] = 'Edit the image and add alternative text (alt) that describes the content or purpose of the image. If the image is purely decorative, give it an empty alt attribute (alt="") instead of leaving the attribute off.';
$string['remediation_heading_structure'] = 'Restructure the headings so that levels increase by one at a time (for example h1, then h2, then h3). Do not skip heading levels to get a particular font size; use CSS for styling instead.';
$string['remediation_link_text'] = 'Replace the link text with a short, descriptive label that makes sense out of context (for example "View the course syllabus" instead of "click here").';
$string['remediation_iframe_title'] = 'Add a title attribute to the embedded frame that briefly describes its content (for example title="Course introduction video").';
$string['remediation_table_headers'] = 'Add header cells (th) with appropriate scope attributes to the table so screen readers can associate each data cell with its headers. If the table is only for layout, rebuild it with divs, or mark it role="presentation" so it is not treated as a data table.';
$string['remediation_media_captions'] = 'Review this media manually: make sure captions are available for pre-recorded video (and audio description where needed), and provide a transcript for audio-only content.';
$string['remediation_packaged_content'] = 'Review this activity manually with a screen reader and keyboard only: check the package or external tool has an accessibility conformance report (VPAT/ACR), that every control is reachable by keyboard, and that media inside it is captioned.';
$string['remediation_document_files'] = 'Review this document manually: make sure it is tagged for accessibility (for example an accessibility-checked PDF) or provide an accessible alternative such as HTML content.';

// Capabilities, messages, tasks.
$string['a11y508:view'] = 'View the course 508 compliance report';
$string['a11y508:run'] = 'Run the course 508 compliance check';
$string['a11y508:adminreport'] = 'View the site-wide 508 compliance report and queue checks';
$string['a11y508:notify'] = 'Send 508 compliance notifications to course staff';
$string['messageprovider:compliancenotice'] = '508 compliance notices about your courses';
$string['taskruncheck'] = 'Run 508 compliance check on a course';

// Course report additions.
$string['coursereport'] = '508 compliance report';
$string['checkbreakdown'] = 'Results by check';
$string['scoreexplain'] = '{$a->passed} of {$a->total} potential issues passed across {$a->items} content items.';
$string['resultauto'] = '{$a->failed} of {$a->total} failed ({$a->pct}% passed)';
$string['resultnone'] = 'Nothing to evaluate';
$string['resultmanual'] = '{$a} to review';
$string['curriculumonly'] = 'Curriculum content only: content written by course staff is checked. Learner-generated content (forum posts, glossary entries and wiki pages written by students, submissions, database entries and quiz responses) is not checked.';
$string['checkpassed'] = 'Every element evaluated by this check passed.';
$string['item'] = 'Item to fix';
$string['itemtype'] = 'Type';
$string['finding'] = 'Finding';
$string['assigninstructions'] = 'Activity instructions';
$string['notrun'] = 'Not run';
$string['system'] = 'System';

// Site report additions.
$string['withissuescount'] = 'Courses with compliance issues';
$string['lastnotified'] = 'Last notified';
$string['notifiedsummary'] = '{$a->date} ({$a->count} users)';
$string['issuessummary'] = '{$a->criticalcount} critical, {$a->majorcount} major, {$a->minorcount} minor, {$a->manualcount} to review';
$string['show'] = 'Show';
$string['sortby'] = 'Sort by';
$string['searchcourses'] = 'Course name';
$string['apply'] = 'Apply';
$string['opt_all'] = 'All courses';
$string['opt_issues'] = 'Courses with issues';
$string['opt_noncompliant'] = 'Not compliant';
$string['opt_compliant'] = 'Compliant';
$string['opt_notrun'] = 'Not checked yet';
$string['opt_name'] = 'Course name';
$string['opt_score'] = 'Score (lowest first)';
$string['opt_lastrun'] = 'Last run (oldest first)';
$string['tablecaption'] = 'Showing {$a->shown} of {$a->total} courses';
$string['nocourses'] = 'No courses match.';
$string['selectcourse'] = 'Select {$a}';
$string['notifyselected'] = 'Notify staff of selected courses';
$string['queueselected'] = 'Run check on selected courses';
$string['queueall'] = 'Run check on all courses';
$string['queuenote'] = 'Checks run in the background on the next cron run. Refresh this page later to see the new results.';
$string['queued'] = '{$a} course check(s) queued. Results appear after the next cron run.';

// Notifications.
$string['notify_header'] = 'Notifications';
$string['notify_header_desc'] = 'Defaults for compliance notices sent from the site report. Notices go only to users enrolled in the course who hold one of the selected roles. Every default can be changed when a notice is sent.';
$string['notifytitle'] = 'Notify course staff';
$string['notifycourses'] = 'Courses';
$string['notifyrecipients'] = 'Recipients';
$string['notifyrecipients_help'] = 'Only users actively enrolled in each course who hold one of these roles in the course (directly or from the category or site) are notified.';
$string['notifyroles'] = 'Roles to notify';
$string['notifyroles_desc'] = 'Roles selected by default when sending a compliance notice.';
$string['notifysubject'] = 'Subject';
$string['notifymessage'] = 'Message';
$string['notifyplaceholders'] = 'Placeholders: {coursename}, {courseshortname}, {courseurl}, {reporturl}, {score}, {status}, {critical}, {major}, {minor}, {manual}, {lastrun}, {sitename}.';
$string['notifysubject_default'] = '508 compliance issues in {coursename}';
$string['notifymessage_default'] = '<p>Hello,</p><p>The Section 508 accessibility check for <a href="{courseurl}">{coursename}</a> found issues that need attention.</p><ul><li>Compliance score: {score}</li><li>Status: {status}</li><li>Critical issues: {critical}</li><li>Major issues: {major}</li><li>Items needing manual review: {manual}</li></ul><p><a href="{reporturl}">Open the course 508 compliance report</a> to see each item that needs fixing, with a link to it and the action needed.</p><p>Thank you for helping keep {sitename} accessible to every learner.</p>';
$string['notifysend'] = 'Send notice';
$string['notifynoroles'] = 'Select at least one role.';
$string['notifynocourses'] = 'Select at least one course.';
$string['notifysent'] = 'Notice sent to {$a->users} user(s) across {$a->courses} course(s).';

// Privacy.
$string['privacy:metadata:runs'] = 'Compliance check runs for a course, including who ran each check.';
$string['privacy:metadata:runs:courseid'] = 'The course that was checked.';
$string['privacy:metadata:runs:userid'] = 'The user who ran or queued the check.';
$string['privacy:metadata:runs:timemodified'] = 'When the check ran.';
$string['privacy:metadata:notices'] = 'Compliance notices sent to course staff, including who sent each notice.';
$string['privacy:metadata:notices:courseid'] = 'The course the notice was about.';
$string['privacy:metadata:notices:senderid'] = 'The user who sent the notice.';
$string['privacy:metadata:notices:subject'] = 'The subject of the notice.';
$string['privacy:metadata:notices:timecreated'] = 'When the notice was sent.';
$string['privacy:metadata:core_message'] = 'Compliance notices are delivered to course staff through the messaging system.';
