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

namespace local_a11y508\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to send a compliance notice for one or more courses.
 *
 * Custom data: 'courses' (courseid => display line), 'roles'
 * (roleid => name), 'defaultroles' (int[]).
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notify_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $courses = $this->_customdata['courses'];
        $roles = $this->_customdata['roles'];
        $defaultroles = $this->_customdata['defaultroles'];

        $mform->addElement('header', 'coursesheader', get_string('notifycourses', 'local_a11y508'));
        $list = \html_writer::alist(array_map('s', array_values($courses)));
        $mform->addElement('static', 'courselist', get_string('notifycourses', 'local_a11y508'), $list);
        foreach (array_keys($courses) as $courseid) {
            $mform->addElement('hidden', 'courseids[' . $courseid . ']', $courseid);
            $mform->setType('courseids[' . $courseid . ']', PARAM_INT);
        }

        $mform->addElement('header', 'recipientsheader', get_string('notifyrecipients', 'local_a11y508'));
        $mform->addElement('static', 'recipientshelp', '', get_string('notifyrecipients_help', 'local_a11y508'));
        $group = [];
        foreach ($roles as $roleid => $name) {
            $group[] = $mform->createElement('advcheckbox', $roleid, '', $name, ['group' => 1], [0, 1]);
        }
        $mform->addGroup($group, 'roles', get_string('notifyroles', 'local_a11y508'), '<br>', true);
        foreach ($defaultroles as $roleid) {
            if (isset($roles[$roleid])) {
                $mform->setDefault('roles[' . $roleid . ']', 1);
            }
        }

        $mform->addElement('header', 'messageheader', get_string('notifymessage', 'local_a11y508'));
        $mform->addElement('static', 'placeholders', '', get_string('notifyplaceholders', 'local_a11y508'));
        $mform->addElement('text', 'subject', get_string('notifysubject', 'local_a11y508'), ['size' => 80]);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required', null, 'client');
        $mform->addRule('subject', null, 'maxlength', 255, 'client');
        $mform->setDefault('subject', \local_a11y508\notifier::default_subject());

        $mform->addElement('editor', 'message', get_string('notifymessage', 'local_a11y508'),
            ['rows' => 12], ['maxfiles' => 0, 'noclean' => false, 'trusttext' => false]);
        $mform->setType('message', PARAM_RAW);
        $mform->addRule('message', null, 'required', null, 'client');
        $mform->setDefault('message', ['text' => \local_a11y508\notifier::default_message(), 'format' => FORMAT_HTML]);

        $this->add_action_buttons(true, get_string('notifysend', 'local_a11y508'));
    }

    /**
     * Require at least one role.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty(array_filter($data['roles'] ?? []))) {
            $errors['roles'] = get_string('notifynoroles', 'local_a11y508');
        }
        return $errors;
    }
}
