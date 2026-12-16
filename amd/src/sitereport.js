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
 * 508 Compliance Check - site report helpers.
 *
 * The "run check on all courses" form in sitereport.php works without
 * JavaScript; this module adds a small enhancement (disabling the submit
 * button while the pass runs) and is not yet wired into the page. Build
 * with the Moodle AMD build tooling before referencing it via
 * $PAGE->requires->js_call_amd().
 *
 * @module     local_a11y508/sitereport
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery'], function($) {
    return {
        /**
         * Disable the submit button of a form while it is submitting.
         *
         * @param {String} formid The form element id.
         */
        initRunAllForm: function(formid) {
            var $form = $(formid);
            $form.on('submit', function() {
                $form.find('button[type="submit"]').prop('disabled', true);
            });
        }
    };
});
