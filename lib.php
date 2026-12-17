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
 * Library callbacks for the 508 Compliance Check plugin.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add "508 compliance report" to the course navigation (the course "More"
 * menu in Boost-based themes) for users who can view it.
 *
 * @param navigation_node $navigation The course navigation node.
 * @param stdClass $course The course.
 * @param context $context The course context.
 */
function local_a11y508_extend_navigation_course(navigation_node $navigation, stdClass $course, context $context) {
    if ((int) $course->id === SITEID || !has_capability('local/a11y508:view', $context)) {
        return;
    }
    $navigation->add(
        get_string('coursereport', 'local_a11y508'),
        new moodle_url('/local/a11y508/check.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_a11y508_report',
        new pix_icon('i/report', '')
    );
}
