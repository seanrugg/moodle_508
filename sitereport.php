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
 * Every course with its latest score, status, issue counts, when the check
 * last ran, who ran it and when staff were last notified. Administrators
 * can queue background checks and notify the enrolled staff of selected
 * courses.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Moodle 4.5-5.0 keep plugins under local/; Moodle 5.1+ moved them under
// public/. Support both layouts.
$configpath = __DIR__ . '/../../config.php';
if (!is_file($configpath)) {
    $configpath = __DIR__ . '/../../../config.php';
}
require($configpath);
require_once($CFG->libdir . '/adminlib.php');

use local_a11y508\checker;

$show = optional_param('show', 'all', PARAM_ALPHA);
$sort = optional_param('sort', 'name', PARAM_ALPHA);
$q = trim(optional_param('q', '', PARAM_TEXT));
$page = optional_param('page', 0, PARAM_INT);

admin_externalpage_setup('local_a11y508_sitereport', '', ['show' => $show, 'sort' => $sort, 'q' => $q]);
$systemcontext = context_system::instance();
$baseurl = new moodle_url('/local/a11y508/sitereport.php', ['show' => $show, 'sort' => $sort, 'q' => $q]);

// Actions.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '' && confirm_sesskey()) {
    if ($action === 'queueall') {
        $ids = checker::all_course_ids();
    } else {
        $ids = array_filter(array_map('intval', optional_param_array('courseids', [], PARAM_INT)));
    }
    if (!$ids) {
        redirect($baseurl, get_string('notifynocourses', 'local_a11y508'), null,
            \core\output\notification::NOTIFY_WARNING);
    }
    $count = checker::queue_course_checks($ids, $USER->id);
    redirect($baseurl, get_string('queued', 'local_a11y508', $count), null,
        \core\output\notification::NOTIFY_SUCCESS);
}

$defaults = checker::defaults();
$perpage = (int) ($defaults['sitereport_perpage'] ?? 50);
$summary = checker::get_site_summary();
$runs = checker::get_latest_runs_by_course();
$notices = checker::get_latest_notices_by_course();

// Filter and sort every course, then page.
$courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname', 'id, fullname, shortname');
$rows = [];
foreach ($courses as $course) {
    $run = $runs[$course->id] ?? null;
    $name = format_string($course->fullname);
    if ($q !== '' && core_text::strpos(core_text::strtolower($name . ' ' . $course->shortname),
            core_text::strtolower($q)) === false) {
        continue;
    }
    $keep = true;
    switch ($show) {
        case 'issues':
            $keep = checker::run_has_issues($run);
            break;
        case 'noncompliant':
            $keep = $run && $run->status !== 'compliant';
            break;
        case 'compliant':
            $keep = $run && $run->status === 'compliant';
            break;
        case 'notrun':
            $keep = !$run;
            break;
    }
    if ($keep) {
        $rows[] = ['course' => $course, 'name' => $name, 'run' => $run];
    }
}
usort($rows, function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'score':
            // Lowest score first; courses never checked last.
            return [$a['run'] ? (int) $a['run']->score : 101, $a['name']]
                <=> [$b['run'] ? (int) $b['run']->score : 101, $b['name']];
        case 'lastrun':
            return [$a['run'] ? (int) $a['run']->timemodified : 0, $a['name']]
                <=> [$b['run'] ? (int) $b['run']->timemodified : 0, $b['name']];
        default:
            return strcoll($a['name'], $b['name']);
    }
});
$total = count($rows);
$pagerows = array_slice($rows, $page * $perpage, $perpage);

// Names of the users who ran the checks shown on this page.
$userids = [];
foreach ($pagerows as $r) {
    if ($r['run'] && $r['run']->userid) {
        $userids[] = (int) $r['run']->userid;
    }
}
$users = $userids ? $DB->get_records_list('user', 'id', array_unique($userids), '',
    'id, ' . implode(', ', \core_user\fields::get_name_fields())) : [];

$coursesdata = [];
foreach ($pagerows as $r) {
    $course = $r['course'];
    $run = $r['run'];
    $notice = $notices[$course->id] ?? null;
    $coursesdata[] = [
        'courseid' => $course->id,
        'coursename' => $r['name'],
        'selectlabel' => get_string('selectcourse', 'local_a11y508', $r['name']),
        'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
        'reporturl' => (new moodle_url('/local/a11y508/check.php', ['id' => $course->id]))->out(false),
        'hasrun' => (bool) $run,
        'score' => $run->score ?? null,
        'statustext' => $run ? get_string($run->status, 'local_a11y508') : '',
        'statusclass' => ($run && $run->status === 'compliant') ? 'a11y508-compliant' : 'a11y508-noncompliant',
        'issuessummary' => $run ? get_string('issuessummary', 'local_a11y508', $run) : '',
        'lastrun' => $run ? userdate($run->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '',
        'lastrunby' => ($run && isset($users[$run->userid])) ? fullname($users[$run->userid])
            : ($run ? get_string('system', 'local_a11y508') : ''),
        'lastnotified' => $notice ? get_string('notifiedsummary', 'local_a11y508', (object) [
            'date' => userdate($notice->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'count' => $notice->recipients,
        ]) : '',
    ];
}

$option = function (array $values, string $current) {
    $out = [];
    foreach ($values as $value) {
        $out[] = ['value' => $value, 'label' => get_string('opt_' . $value, 'local_a11y508'),
            'selected' => $value === $current];
    }
    return $out;
};

$PAGE->requires->js_call_amd('core/checkbox-toggleall', 'init');

$templatedata = [
    'baseurl' => $baseurl->out_omit_querystring(),
    'notifyurl' => (new moodle_url('/local/a11y508/notify.php'))->out(false),
    'cannotify' => has_capability('local/a11y508:notify', $systemcontext),
    'sesskey' => sesskey(),
    'q' => $q,
    'showoptions' => $option(['all', 'issues', 'noncompliant', 'compliant', 'notrun'], $show),
    'sortoptions' => $option(['name', 'score', 'lastrun'], $sort),
    'totalcourses' => $summary['totalcourses'],
    'withissues' => $summary['withissues'],
    'compliantcount' => $summary['compliant'],
    'noncompliantcount' => $summary['noncompliant'],
    'noreportcount' => $summary['noreport'],
    'avgscore' => $summary['avgscore'],
    'caption' => get_string('tablecaption', 'local_a11y508', (object) ['shown' => count($pagerows), 'total' => $total]),
    'courses' => $coursesdata,
    'pagingbar' => $OUTPUT->paging_bar($total, $page, $perpage, $baseurl),
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('sitereport', 'local_a11y508'));
echo $OUTPUT->render_from_template('local_a11y508/site_report', $templatedata);
echo $OUTPUT->footer();
