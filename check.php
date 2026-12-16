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
 * Course-level 508 compliance report.
 *
 * Shows the latest stored compliance run for a course: score, status,
 * issue counts, and every issue with a link to the content item that
 * needs fixing and the action needed to correct it.
 *
 * Usage: /local/a11y508/check.php?id=<courseid>
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Moodle 4.5-5.0 keep plugins under local/; Moodle 5.1+ moved them under
// public/. Support both layouts.
$configpath = __DIR__ . '/../../config.php';
if (!is_file($configpath)) {
    $configpath = __DIR__ . '/../../../config.php';
}
require_once($configpath);

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/a11y508:view', $context);

// Re-run the check when the form is submitted.
if (data_submitted() && confirm_sesskey()) {
    require_capability('local/a11y508:run', $context);
    \local_a11y508\checker::run_course_check($courseid, $USER->id);
    redirect(
        new moodle_url('/local/a11y508/check.php', ['id' => $courseid]),
        get_string('checkran', 'local_a11y508')
    );
}

$run = \local_a11y508\checker::get_latest_run($courseid);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/a11y508/check.php', ['id' => $courseid]));
$PAGE->set_title(get_string('pluginname', 'local_a11y508'));
$PAGE->set_heading($course->fullname);

// Build the template data.
$templatedata = [
    'courseid' => $courseid,
    'coursename' => $course->fullname,
    'hasreport' => (bool) $run,
    'sesskey' => sesskey(),
    'formaction' => (new moodle_url('/local/a11y508/check.php', ['id' => $courseid]))->out(false),
    'backurl' => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
    'runlabel' => $run
        ? get_string('reruncheck', 'local_a11y508')
        : get_string('runcheck', 'local_a11y508'),
    'str_noreport' => get_string('nocoursereport', 'local_a11y508'),
    'str_noissues' => get_string('noissues', 'local_a11y508'),
    'str_score' => get_string('score', 'local_a11y508'),
    'str_lastrun' => get_string('lastrun', 'local_a11y508'),
    'str_lastrunby' => get_string('lastrunby', 'local_a11y508'),
    'str_totalchecks' => get_string('totalchecks', 'local_a11y508'),
    'str_criticalcount' => get_string('criticalcount', 'local_a11y508'),
    'str_majorcount' => get_string('majorcount', 'local_a11y508'),
    'str_minorcount' => get_string('minorcount', 'local_a11y508'),
    'str_manualcount' => get_string('manualcount', 'local_a11y508'),
    'str_wcag' => get_string('wcag', 'local_a11y508'),
    'str_action' => get_string('action', 'local_a11y508'),
    'str_back' => get_string('backtocourse', 'local_a11y508'),
    'score' => $run->score ?? null,
    'status' => $run->status ?? '',
    'statustext' => $run ? get_string($run->status, 'local_a11y508') : '',
    'statusclass' => ($run && $run->status === 'compliant')
        ? 'a11y508-compliant'
        : 'a11y508-noncompliant',
    'lastrun' => $run ? userdate($run->timemodified) : '',
    'lastrunby' => '',
    'totalchecks' => $run->totalchecks ?? 0,
    'criticalcount' => $run->criticalcount ?? 0,
    'majorcount' => $run->majorcount ?? 0,
    'minorcount' => $run->minorcount ?? 0,
    'manualcount' => $run->manualcount ?? 0,
    'issues' => [],
];

if ($run) {
    if (!empty($run->userid)) {
        $runuser = \core_user::get_user($run->userid);
        if ($runuser !== false) {
            $templatedata['lastrunby'] = fullname($runuser);
        }
    }
    foreach (\local_a11y508\checker::get_issues($run->id) as $issue) {
        $templatedata['issues'][] = [
            'checkname' => get_string('check_' . $issue->checkcode, 'local_a11y508'),
            'wcag' => $issue->wcag,
            'severity' => $issue->severity,
            'severitytext' => get_string('severity_' . $issue->severity, 'local_a11y508'),
            'itemtype' => $issue->itemtype,
            'itemtypeText' => get_string('itemtype_' . $issue->itemtype, 'local_a11y508'),
            'itemname' => $issue->itemname,
            'itemurl' => $issue->itemurl,
            'description' => $issue->description,
            'remediation' => $issue->remediation,
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_a11y508/check_report', $templatedata);
echo $OUTPUT->footer();
