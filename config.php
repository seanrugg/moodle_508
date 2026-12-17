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
 * Code-level configuration defaults for the 508 Compliance Check plugin.
 *
 * These defaults are used when the corresponding site setting has not been
 * configured. Site administrators adjust the scoring values under Site
 * administration > Plugins > Local plugins > 508 Compliance Check.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$GLOBALS['LOCAL_A11Y508_DEFAULTS'] = [
    // Minimum compliance score (0-100) for a course to be considered compliant.
    'threshold' => 90,

    // When enabled (1), any critical issue makes a course non-compliant
    // regardless of its score. Section 508 incorporates WCAG Level A
    // success criteria, so a single Level A failure means the content is
    // not conformant; this default reflects that.
    'criticalblocks' => 1,

    // Maximum seconds the "run check on all courses" action may spend in
    // one pass before stopping (run it again to continue).
    'run_budget_seconds' => 120,

    // File extensions treated as documents for the manual document review
    // check (tagged/accessibility-checked files cannot be verified here).
    'document_extensions' => [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'odt', 'odp', 'ods',
    ],

    // File extensions treated as media for the manual captions review check.
    'media_extensions' => [
        'mp4', 'mov', 'avi', 'mkv', 'webm', 'mp3', 'm4a', 'wav', 'ogg', 'oga',
    ],

    // File components never inventoried: learner submissions, feedback
    // files, user files and backups are not course content.
    'excluded_file_components' => [
        'user', 'backup',
        'assignsubmission_file', 'assignsubmission_onlinetext',
        'assignfeedback_file', 'assignfeedback_editpdf', 'assignfeedback_comments',
    ],

    // Curriculum content only: content is checked when its author holds any
    // of these capabilities in the course (editing and non-editing teachers,
    // managers, admins). Forum posts, glossary entries, wiki pages and files
    // in those activities written by anyone else are learner-generated and
    // are not checked.
    'staff_capabilities' => [
        'moodle/course:manageactivities',
        'moodle/grade:viewall',
    ],

    // File areas that only ever hold learner work: never inventoried.
    // A trailing * matches any file area with that prefix.
    'learner_file_areas' => [
        'mod_data' => ['content'],
        'mod_workshop' => ['submission_content', 'submission_attachment'],
        'mod_lesson' => ['essay_responses'],
        'question' => ['response_*'],
    ],

    // Components whose files are checked only when a staff member uploaded them.
    'author_checked_file_components' => ['mod_forum', 'mod_glossary', 'mod_wiki'],

    // Courses per page on the site report.
    'sitereport_perpage' => 50,
];
