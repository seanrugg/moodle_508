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

namespace local_a11y508\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider.
 *
 * The plugin stores which user ran a check (runs.userid) and which user sent
 * a notification (notices.senderid). Runs and notices are course records,
 * not personal data, so deleting a user's data anonymises them (sets the
 * user id to 0) rather than deleting the course's compliance history.
 * Notifications are delivered through the core message API, whose own
 * provider covers the messages themselves.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    /** @var array Table => user id field. */
    const TABLES = [
        'local_a11y508_runs' => 'userid',
        'local_a11y508_notices' => 'senderid',
    ];

    /**
     * Describe stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_a11y508_runs', [
            'courseid' => 'privacy:metadata:runs:courseid',
            'userid' => 'privacy:metadata:runs:userid',
            'timemodified' => 'privacy:metadata:runs:timemodified',
        ], 'privacy:metadata:runs');
        $collection->add_database_table('local_a11y508_notices', [
            'courseid' => 'privacy:metadata:notices:courseid',
            'senderid' => 'privacy:metadata:notices:senderid',
            'subject' => 'privacy:metadata:notices:subject',
            'timecreated' => 'privacy:metadata:notices:timecreated',
        ], 'privacy:metadata:notices');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Course contexts where the user ran checks or sent notices.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (self::TABLES as $table => $field) {
            $sql = "SELECT ctx.id
                      FROM {context} ctx
                      JOIN {{$table}} t ON t.courseid = ctx.instanceid AND ctx.contextlevel = :level
                     WHERE t.{$field} = :userid";
            $contextlist->add_from_sql($sql, ['level' => CONTEXT_COURSE, 'userid' => $userid]);
        }
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        foreach (self::TABLES as $table => $field) {
            $userlist->add_from_sql($field, "SELECT {$field} FROM {{$table}} WHERE courseid = :courseid AND {$field} > 0",
                ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Export the runs and notices of the user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            $runs = $DB->get_records('local_a11y508_runs', ['courseid' => $context->instanceid, 'userid' => $userid],
                'id', 'id, timemodified, score, status');
            $notices = $DB->get_records('local_a11y508_notices',
                ['courseid' => $context->instanceid, 'senderid' => $userid], 'id', 'id, timecreated, subject, recipients');
            $data = (object) [
                'runs' => array_values(array_map(function ($r) {
                    return ['time' => \core_privacy\local\request\transform::datetime($r->timemodified),
                        'score' => $r->score, 'status' => $r->status];
                }, $runs)),
                'notices' => array_values(array_map(function ($n) {
                    return ['time' => \core_privacy\local\request\transform::datetime($n->timecreated),
                        'subject' => $n->subject, 'recipients' => $n->recipients];
                }, $notices)),
            ];
            writer::with_context($context)->export_data([get_string('pluginname', 'local_a11y508')], $data);
        }
    }

    /**
     * Anonymise all user references in a course context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        foreach (self::TABLES as $table => $field) {
            $DB->set_field($table, $field, 0, ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Anonymise the user's references in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            foreach (self::TABLES as $table => $field) {
                $DB->set_field($table, $field, 0, ['courseid' => $context->instanceid, $field => $userid]);
            }
        }
    }

    /**
     * Anonymise the references of several users in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE || !$userlist->get_userids()) {
            return;
        }
        foreach (self::TABLES as $table => $field) {
            [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
            $params['courseid'] = $context->instanceid;
            $DB->set_field_select($table, $field, 0, "courseid = :courseid AND {$field} $insql", $params);
        }
    }
}
