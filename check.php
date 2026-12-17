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
 * Shows the latest stored run for a course: the score, the status, and a
 * collapsible group per check listing every item that failed with a link
 * to where it is edited and the action needed to fix it.
 *
 * Usage: /local/a11y508/check.php?id=<courseid>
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

use local_a11y508\checker;

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/a11y508:view', $context);

$url = new moodle_url('/local/a11y508/check.php', ['id' => $courseid]);

if (optional_param('rerun', 0, PARAM_BOOL) && confirm_sesskey()) {
    require_capability('local/a11y508:run', $context);
    core_php_time_limit::raise(300);
    checker::run_course_check($courseid, $USER->id);
    redirect($url, get_string('checkran', 'local_a11y508'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('coursereport', 'local_a11y508') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));

$run = checker::get_latest_run($courseid);
$canrun = has_capability('local/a11y508:run', $context);

$templatedata = [
    'hasreport' => (bool) $run,
    'canrun' => $canrun,
    'sesskey' => sesskey(),
    'formaction' => $url->out(false),
    'backurl' => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
    'runlabel' => get_string($run ? 'reruncheck' : 'runcheck', 'local_a11y508'),
    'groups' => [],
];

if ($run) {
    $lastrunby = '';
    if (!empty($run->userid) && ($runuser = \core_user::get_user($run->userid))) {
        $lastrunby = fullname($runuser);
    }
    $templatedata += [
        'score' => $run->score,
        'statustext' => get_string($run->status, 'local_a11y508'),
        'statusclass' => $run->status === 'compliant' ? 'a11y508-compliant' : 'a11y508-noncompliant',
        'lastrun' => userdate($run->timemodified),
        'lastrunby' => $lastrunby,
        'scoreexplain' => get_string('scoreexplain', 'local_a11y508', (object) [
            'passed' => $run->totalchecks - $run->failedchecks,
            'total' => $run->totalchecks,
            'items' => $run->itemcount,
        ]),
        'criticalcount' => $run->criticalcount,
        'majorcount' => $run->majorcount,
        'minorcount' => $run->minorcount,
        'manualcount' => $run->manualcount,
    ];

    // Check metadata: automated checks first, then manual-review checks.
    $meta = [];
    foreach (checker::CHECK_CLASSES as $class) {
        $meta[$class::get_code()] = [
            'wcag' => $class::get_wcag(),
            'severity' => $class::get_severity(),
            'automated' => $class::is_automated(),
        ];
    }
    foreach (checker::MANUAL_CHECKS as $code => $m) {
        $meta[$code] = $meta[$code] ?? ['wcag' => $m['wcag'], 'severity' => 'manual', 'automated' => false];
    }

    $stats = checker::get_check_stats($run->id);
    $issuesbycheck = [];
    foreach (checker::get_issues($run->id) as $issue) {
        $issuesbycheck[$issue->checkcode][] = [
            'itemname' => $issue->itemname,
            'itemurl' => $issue->itemurl,
            'itemtypetext' => get_string_manager()->string_exists('itemtype_' . $issue->itemtype, 'local_a11y508')
                ? get_string('itemtype_' . $issue->itemtype, 'local_a11y508') : $issue->itemtype,
            'description' => $issue->description,
        ];
    }

    foreach ($meta as $code => $m) {
        $opps = (int) ($stats[$code]->opportunities ?? 0);
        $fails = count($issuesbycheck[$code] ?? []);
        if (!$m['automated'] && $fails === 0) {
            continue; // Nothing to review for this manual check.
        }
        if ($m['automated']) {
            $resulttext = $opps === 0
                ? get_string('resultnone', 'local_a11y508')
                : get_string('resultauto', 'local_a11y508', (object) [
                    'failed' => $fails, 'total' => $opps,
                    'pct' => checker::compute_score($opps, $fails),
                ]);
        } else {
            $resulttext = get_string('resultmanual', 'local_a11y508', $fails);
        }
        $templatedata['groups'][] = [
            'code' => $code,
            'checkname' => get_string('check_' . $code, 'local_a11y508'),
            'wcag' => $m['wcag'],
            'severity' => $m['severity'],
            'severitytext' => get_string('severity_' . $m['severity'], 'local_a11y508'),
            'resulttext' => $resulttext,
            'remediation' => get_string('remediation_' . $code, 'local_a11y508'),
            'hasissues' => $fails > 0,
            'open' => false,
            'issues' => $issuesbycheck[$code] ?? [],
            'rank' => [checker::SEVERITY_RANK[$m['severity']] ?? 9, $fails === 0 ? 1 : 0],
        ];
    }
    usort($templatedata['groups'], function ($a, $b) {
        return $a['rank'] <=> $b['rank'];
    });
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_a11y508/check_report', $templatedata);
echo $OUTPUT->footer();
