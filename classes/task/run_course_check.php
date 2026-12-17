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

namespace local_a11y508\task;

/**
 * Adhoc task: run the 508 compliance check on one course in the background.
 *
 * Queued from the site report so large sites are checked by cron rather
 * than inside a web request.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class run_course_check extends \core\task\adhoc_task {

    /**
     * Task name shown in the task logs.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskruncheck', 'local_a11y508');
    }

    /**
     * Run the check.
     */
    public function execute() {
        global $DB;
        $data = $this->get_custom_data();
        $courseid = (int) ($data->courseid ?? 0);
        if (!$courseid || !$DB->record_exists('course', ['id' => $courseid])) {
            mtrace('local_a11y508: course ' . $courseid . ' no longer exists; skipped.');
            return;
        }
        $runid = \local_a11y508\checker::run_course_check($courseid, (int) ($data->userid ?? 0));
        mtrace('local_a11y508: checked course ' . $courseid . ' (run ' . $runid . ').');
    }
}
