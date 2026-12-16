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
 * Site-wide 508 compliance report.
 *
 * Shows a compliance score and last-run time for every course in the
 * instance, plus totals for compliant, non-compliant and unchecked
 * courses. Site administrators can run the check on all courses from
 * this page.
 *
 * Usage: /local/a11y508/sitereport.php
 * Reached from Site administration > Plugins > Local plugins >
 * 508 compliance: all courses.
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

require_login();
$systemcontext = context_system::instance();
require_capability('local/a11y508:adminreport', $systemcontext);

// Run the check on all courses when the form is submitted.
if (data_submitted() && confirm_sesskey()) {
    $result = \local_a11y508\checker::run_all_courses($USER->id);
    redirect(
        new moodle_url('/local/a11y508/sitereport.php'),
        $result['remaining'] > 0
            ? get_string('runallpartial', 'local_a11y508', (object) [
                'processed' => $result['processed'],
                'total' => $result['processed'] + $result['remaining'],
            ])
            : get_string('runalldone', 'local_a11y508', $result['processed'])
    );
}

$rows = \local_a11y508\checker::get_latest_runs();
$summary = \local_a11y508\checker::get_site_summary();

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/a11y508/sitereport.php'));
$PAGE->set_title(get_string('sitereport', 'local_a11y508'));
$PAGE->set_heading(get_string('sitereport', 'local_a11y508'));

// Build the template data.
$courses = [];
foreach ($rows as $row) {
    $courses[] = [
        'courseid' => $row->courseid,
        'coursename' => $row->coursename,
        'courseurl' => $row->courseurl,
        'reporturl' => $row->reporturl,
        'hasrun' => (bool) $row->run,
        'score' => $row->run->score ?? null,
        'status' => $row->run->status ?? '',
        'statustext' => $row->run ? get_string($row->run->status, 'local_a11y508') : '',
        'statusclass' => ($row->run && $row->run->status === 'compliant')
            ? 'a11y508-compliant'
            : 'a11y508-noncompliant',
        'lastrun' => $row->run ? userdate($row->run->timemodified) : '',
        'lastrunby' => '',
        'criticalcount' => $row->run->criticalcount ?? 0,
        'majorcount' => $row->run->majorcount ?? 0,
        'minorcount' => $row->run->minorcount ?? 0,
        'manualcount' => $row->run->manualcount ?? 0,
    ];
    if ($row->run && !empty($row->run->userid)) {
        $runuser = \core_user::get_user($row->run->userid);
        if ($runuser !== false) {
            $courses[array_key_last($courses)]['lastrunby'] = fullname($runuser);
        }
    }
}

$templatedata = [
    'sesskey' => sesskey(),
    'formaction' => (new moodle_url('/local/a11y508/sitereport.php'))->out(false),
    'totalcourses' => $summary['totalcourses'],
    'withruns' => $summary['withruns'],
    'compliantcount' => $summary['compliant'],
    'noncompliantcount' => $summary['noncompliant'],
    'noreportcount' => $summary['noreport'],
    'avgscore' => $summary['avgscore'],
    'str_totalcourses' => get_string('totalcourses', 'local_a11y508'),
    'str_compliantcount' => get_string('compliantcount', 'local_a11y508'),
    'str_noncompliantcount' => get_string('noncompliantcount', 'local_a11y508'),
    'str_noreportcount' => get_string('noreportcount', 'local_a11y508'),
    'str_avgscore' => get_string('avgscore', 'local_a11y508'),
    'str_course' => get_string('course', 'local_a11y508'),
    'str_score' => get_string('score', 'local_a11y508'),
    'str_status' => get_string('status', 'local_a11y508'),
    'str_lastrun' => get_string('lastrun', 'local_a11y508'),
    'str_issues' => get_string('issues', 'local_a11y508'),
    'str_viewreport' => get_string('viewreport', 'local_a11y508'),
    'str_runall' => get_string('runall', 'local_a11y508'),
    'str_runallnote' => get_string('runallnote', 'local_a11y508'),
    'str_legend' => get_string('legend', 'local_a11y508'),
    'courses' => $courses,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_a11y508/site_report', $templatedata);
echo $OUTPUT->footer();
