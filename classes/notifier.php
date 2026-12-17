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

namespace local_a11y508;

/**
 * Sends compliance notifications to enrolled course staff.
 *
 * Recipients are users who are actively enrolled in the course AND hold
 * one of the selected roles in the course context (directly, or inherited
 * from the category or system for roles such as Manager or Course
 * creator). Users who hold the role but are not enrolled are not notified.
 *
 * Messages go through the Moodle message API (provider
 * local_a11y508/compliancenotice), so each user's notification
 * preferences (web, email, mobile) apply.
 *
 * Placeholders available in the subject and message:
 * {coursename} {courseshortname} {courseurl} {reporturl} {score}
 * {status} {critical} {major} {minor} {manual} {lastrun} {sitename}
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notifier {

    /**
     * Roles that can be targeted: every role assignable in a course context.
     *
     * @return array roleid => localised role name
     */
    public static function get_role_options(): array {
        $roleids = get_roles_for_contextlevels(CONTEXT_COURSE);
        $roles = role_fix_names(get_all_roles(), \context_system::instance(), ROLENAME_ORIGINAL);
        $options = [];
        foreach ($roles as $role) {
            if (in_array($role->id, $roleids)) {
                $options[$role->id] = $role->localname;
            }
        }
        return $options;
    }

    /**
     * Default role ids: teacher, non-editing teacher, manager, course creator.
     *
     * @return int[]
     */
    public static function get_default_roleids(): array {
        $configured = get_config('local_a11y508', 'notifyroles');
        if ($configured !== false && $configured !== '') {
            return array_map('intval', explode(',', $configured));
        }
        $ids = [];
        foreach (['editingteacher', 'teacher', 'manager', 'coursecreator'] as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                $ids[] = (int) $role->id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Enrolled users in the course holding any of the roles.
     *
     * @param int $courseid
     * @param int[] $roleids
     * @return \stdClass[] Users keyed by id.
     */
    public static function get_recipients(int $courseid, array $roleids): array {
        if (!$roleids) {
            return [];
        }
        $context = \context_course::instance($courseid);
        // Include role assignments inherited from parent contexts.
        $users = get_role_users($roleids, $context, true,
            'ra.id AS raid, u.id, u.username, u.firstname, u.lastname, u.email, u.auth, u.suspended, u.deleted,
             u.mailformat, u.emailstop, u.lang, u.firstnamephonetic, u.lastnamephonetic, u.middlename,
             u.alternatename',
            'u.lastname, u.firstname');
        $recipients = [];
        foreach ($users as $user) {
            if (isset($recipients[$user->id]) || !empty($user->deleted) || !empty($user->suspended)) {
                continue;
            }
            // Enrolled users only (active enrolment).
            if (!is_enrolled($context, $user->id, '', true)) {
                continue;
            }
            $recipients[$user->id] = $user;
        }
        return $recipients;
    }

    /**
     * Default subject template.
     *
     * @return string
     */
    public static function default_subject(): string {
        $subject = get_config('local_a11y508', 'notifysubject');
        return ($subject !== false && $subject !== '') ? $subject : get_string('notifysubject_default', 'local_a11y508');
    }

    /**
     * Default message template (HTML).
     *
     * @return string
     */
    public static function default_message(): string {
        $message = get_config('local_a11y508', 'notifymessage');
        return ($message !== false && $message !== '') ? $message : get_string('notifymessage_default', 'local_a11y508');
    }

    /**
     * Placeholder values for a course.
     *
     * @param \stdClass $course
     * @param \stdClass|null $run
     * @return array placeholder => value
     */
    public static function placeholders(\stdClass $course, ?\stdClass $run): array {
        global $SITE;
        $courseurl = new \moodle_url('/course/view.php', ['id' => $course->id]);
        $reporturl = new \moodle_url('/local/a11y508/check.php', ['id' => $course->id]);
        return [
            '{coursename}' => format_string($course->fullname),
            '{courseshortname}' => format_string($course->shortname),
            '{courseurl}' => $courseurl->out(false),
            '{reporturl}' => $reporturl->out(false),
            '{score}' => $run ? $run->score . '%' : get_string('notrun', 'local_a11y508'),
            '{status}' => $run ? get_string($run->status, 'local_a11y508') : get_string('notrun', 'local_a11y508'),
            '{critical}' => $run ? $run->criticalcount : 0,
            '{major}' => $run ? $run->majorcount : 0,
            '{minor}' => $run ? $run->minorcount : 0,
            '{manual}' => $run ? $run->manualcount : 0,
            '{lastrun}' => $run ? userdate($run->timemodified) : get_string('notrun', 'local_a11y508'),
            '{sitename}' => format_string($SITE->fullname),
        ];
    }

    /**
     * Send the notice for one course.
     *
     * @param int $courseid
     * @param int[] $roleids
     * @param string $subject Subject template.
     * @param string $messagehtml Message template (HTML).
     * @param \stdClass $sender User sending the notice.
     * @return int Number of users notified.
     */
    public static function notify_course(int $courseid, array $roleids, string $subject,
            string $messagehtml, \stdClass $sender): int {
        global $DB;

        $course = get_course($courseid);
        $run = checker::get_latest_run($courseid);
        $values = self::placeholders($course, $run);
        $subjecttext = strtr($subject, $values);
        // Placeholders inside the HTML are escaped (URLs stay valid in href attributes).
        $escaped = array_map(function ($v) {
            return s((string) $v);
        }, $values);
        $bodyhtml = strtr($messagehtml, $escaped);
        $bodytext = html_to_text($bodyhtml);
        $reporturl = new \moodle_url('/local/a11y508/check.php', ['id' => $courseid]);

        $sent = 0;
        foreach (self::get_recipients($courseid, $roleids) as $user) {
            $message = new \core\message\message();
            $message->component = 'local_a11y508';
            $message->name = 'compliancenotice';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subjecttext;
            $message->fullmessage = $bodytext;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = $bodyhtml;
            $message->smallmessage = $subjecttext;
            $message->notification = 1;
            $message->contexturl = $reporturl->out(false);
            $message->contexturlname = get_string('coursereport', 'local_a11y508');
            $message->courseid = $courseid;
            // One failed delivery must not stop the rest of the batch or the log.
            try {
                if (message_send($message)) {
                    $sent++;
                }
            } catch (\Throwable $e) {
                // Logged rather than shown: debugging() can itself throw in developer mode.
                error_log('local_a11y508: notice to user ' . $user->id . ' failed: ' . $e->getMessage());
            }
        }

        $DB->insert_record('local_a11y508_notices', (object) [
            'courseid' => $courseid,
            'runid' => $run->id ?? 0,
            'senderid' => $sender->id,
            'recipients' => $sent,
            'roleids' => implode(',', array_map('intval', $roleids)),
            'subject' => \core_text::substr($subjecttext, 0, 255),
            'timecreated' => time(),
        ]);
        return $sent;
    }
}
