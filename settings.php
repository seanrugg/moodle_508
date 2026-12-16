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
 * Admin settings for the 508 Compliance Check plugin.
 *
 * The settings page and the site-wide report page are registered here so
 * they appear under Site administration > Plugins > Local plugins.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage(
        'local_a11y508',
        get_string('pluginname', 'local_a11y508')
    );
    $ADMIN->add('localplugins', $settings);

    // ========== SCORING ==========
    $settings->add(new admin_setting_heading(
        'local_a11y508/scoring',
        get_string('scoring_header', 'local_a11y508'),
        get_string('scoring_header_desc', 'local_a11y508')
    ));

    $settings->add(new admin_setting_configtext(
        'local_a11y508/threshold',
        get_string('threshold', 'local_a11y508'),
        get_string('threshold_desc', 'local_a11y508'),
        90,
        PARAM_INT,
        3
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_a11y508/criticalblocks',
        get_string('criticalblocks', 'local_a11y508'),
        get_string('criticalblocks_desc', 'local_a11y508'),
        1
    ));

    // ========== SITE-WIDE REPORT ==========
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_a11y508_sitereport',
        get_string('sitereport', 'local_a11y508'),
        new moodle_url('/local/a11y508/sitereport.php'),
        'local/a11y508:adminreport'
    ));
}
