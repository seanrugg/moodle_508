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
 * Send 508 compliance notices to the staff of selected courses.
 *
 * Reached from the site report with courseids[] selected.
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

admin_externalpage_setup('local_a11y508_sitereport', '', null, '', ['pagelayout' => 'admin']);
$systemcontext = context_system::instance();
require_capability('local/a11y508:notify', $systemcontext);

$returnurl = new moodle_url('/local/a11y508/sitereport.php');
$courseids = array_filter(array_map('intval', optional_param_array('courseids', [], PARAM_INT)));
if (!$courseids) {
    redirect($returnurl, get_string('notifynocourses', 'local_a11y508'), null,
        \core\output\notification::NOTIFY_WARNING);
}

$runs = \local_a11y508\checker::get_latest_runs_by_course();
$courses = [];
foreach ($DB->get_records_list('course', 'id', $courseids, 'fullname', 'id, fullname, shortname') as $course) {
    if ((int) $course->id === SITEID) {
        continue;
    }
    $run = $runs[$course->id] ?? null;
    $line = format_string($course->fullname) . ' — ' . ($run
        ? get_string('score', 'local_a11y508') . ' ' . $run->score . '%'
        : get_string('notrun', 'local_a11y508'));
    $courses[$course->id] = $line;
}

$url = new moodle_url('/local/a11y508/notify.php');
$PAGE->set_url($url);
$PAGE->set_title(get_string('notifytitle', 'local_a11y508'));
$PAGE->set_heading(get_string('notifytitle', 'local_a11y508'));

$form = new \local_a11y508\form\notify_form($url, [
    'courses' => $courses,
    'roles' => \local_a11y508\notifier::get_role_options(),
    'defaultroles' => \local_a11y508\notifier::get_default_roleids(),
]);

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $roleids = array_keys(array_filter($data->roles));
    $total = 0;
    $coursecount = 0;
    foreach (array_keys($courses) as $courseid) {
        $total += \local_a11y508\notifier::notify_course($courseid, $roleids,
            $data->subject, $data->message['text'], $USER);
        $coursecount++;
    }
    redirect($returnurl, get_string('notifysent', 'local_a11y508',
        (object) ['users' => $total, 'courses' => $coursecount]),
        null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
$form->display();
echo $OUTPUT->footer();
