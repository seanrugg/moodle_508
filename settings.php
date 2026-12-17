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
 * Admin settings and admin-tree pages for the 508 Compliance Check plugin.
 *
 * - Settings: Site administration > Plugins > Local plugins > 508 Compliance Check.
 * - Site report: Site administration > Reports > 508 compliance: all courses.
 *   Registered outside the $hassiteconfig block so roles granted
 *   local/a11y508:adminreport (for example Manager) can reach it.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('reports', new admin_externalpage(
    'local_a11y508_sitereport',
    get_string('sitereport', 'local_a11y508'),
    new moodle_url('/local/a11y508/sitereport.php'),
    'local/a11y508:adminreport'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_a11y508', get_string('pluginname', 'local_a11y508'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        // Scoring.
        $settings->add(new admin_setting_heading('local_a11y508/scoring',
            get_string('scoring_header', 'local_a11y508'),
            get_string('scoring_header_desc', 'local_a11y508')));

        $settings->add(new admin_setting_configtext('local_a11y508/threshold',
            get_string('threshold', 'local_a11y508'),
            get_string('threshold_desc', 'local_a11y508'),
            90, PARAM_INT, 3));

        $settings->add(new admin_setting_configcheckbox('local_a11y508/criticalblocks',
            get_string('criticalblocks', 'local_a11y508'),
            get_string('criticalblocks_desc', 'local_a11y508'),
            1));

        // Notifications.
        $settings->add(new admin_setting_heading('local_a11y508/notifications',
            get_string('notify_header', 'local_a11y508'),
            get_string('notify_header_desc', 'local_a11y508')));

        $roleoptions = \local_a11y508\notifier::get_role_options();
        $defaultroles = [];
        foreach (['editingteacher', 'teacher', 'manager', 'coursecreator'] as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                $defaultroles[$role->id] = 1;
            }
        }
        $settings->add(new admin_setting_configmulticheckbox('local_a11y508/notifyroles',
            get_string('notifyroles', 'local_a11y508'),
            get_string('notifyroles_desc', 'local_a11y508'),
            $defaultroles, $roleoptions));

        $settings->add(new admin_setting_configtext('local_a11y508/notifysubject',
            get_string('notifysubject', 'local_a11y508'),
            get_string('notifyplaceholders', 'local_a11y508'),
            get_string('notifysubject_default', 'local_a11y508'), PARAM_TEXT, 80));

        $settings->add(new admin_setting_confightmleditor('local_a11y508/notifymessage',
            get_string('notifymessage', 'local_a11y508'),
            get_string('notifyplaceholders', 'local_a11y508'),
            get_string('notifymessage_default', 'local_a11y508')));
    }
}
