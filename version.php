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
 * Version information for the 508 Compliance Check plugin.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_a11y508';
$plugin->version   = 2026121600;   // YYYYMMDDXX.
$plugin->requires  = 2024100700;   // Moodle 4.5 (branch date 20241007).
$plugin->supported = [450, 530];   // Moodle 4.5 through 5.3.
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.1.0 (Build: 2026121600)';
