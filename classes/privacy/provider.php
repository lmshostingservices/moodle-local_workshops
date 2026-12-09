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

namespace local_workshops\privacy;

use context;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_workshops.
 *
 * Workshop bookings, trainer assignments, tasks and uploaded documents are kept
 * at site (system context) level.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data this plugin stores.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_workshops', [
            'trainerid' => 'privacy:metadata:local_workshops:trainerid',
            'customername' => 'privacy:metadata:local_workshops:customername',
            'customercontact' => 'privacy:metadata:local_workshops:customercontact',
        ], 'privacy:metadata:local_workshops');
        $collection->add_database_table('local_workshops_participants', [
            'userid' => 'privacy:metadata:local_workshops_participants:userid',
            'firstname' => 'privacy:metadata:local_workshops_participants:firstname',
            'lastname' => 'privacy:metadata:local_workshops_participants:lastname',
            'email' => 'privacy:metadata:local_workshops_participants:email',
            'organisation' => 'privacy:metadata:local_workshops_participants:organisation',
            'bookingstatus' => 'privacy:metadata:local_workshops_participants:bookingstatus',
            'bookingdate' => 'privacy:metadata:local_workshops_participants:bookingdate',
            'notes' => 'privacy:metadata:local_workshops_participants:notes',
        ], 'privacy:metadata:local_workshops_participants');
        $collection->add_database_table('local_workshops_trainers', [
            'userid' => 'privacy:metadata:local_workshops_trainers:userid',
            'workshopid' => 'privacy:metadata:local_workshops_trainers:workshopid',
        ], 'privacy:metadata:local_workshops_trainers');
        $collection->add_database_table('local_workshops_tasks', [
            'assignedto' => 'privacy:metadata:local_workshops_tasks:assignedto',
            'taskname' => 'privacy:metadata:local_workshops_tasks:taskname',
        ], 'privacy:metadata:local_workshops_tasks');
        $collection->add_database_table('local_workshops_documents', [
            'uploadedby' => 'privacy:metadata:local_workshops_documents:uploadedby',
            'filename' => 'privacy:metadata:local_workshops_documents:filename',
        ], 'privacy:metadata:local_workshops_documents');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Whether the user has any data in this plugin.
     *
     * @param int $userid The user.
     * @return bool
     */
    protected static function user_has_data(int $userid): bool {
        global $DB;
        return $DB->record_exists('local_workshops_participants', ['userid' => $userid])
            || $DB->record_exists('local_workshops_trainers', ['userid' => $userid])
            || $DB->record_exists('local_workshops_tasks', ['assignedto' => $userid])
            || $DB->record_exists('local_workshops_documents', ['uploadedby' => $userid])
            || $DB->record_exists('local_workshops', ['trainerid' => $userid]);
    }

    /**
     * Get the contexts holding data for a user.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (self::user_has_data($userid)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Get the users holding data in a context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_workshops_participants} WHERE userid IS NOT NULL', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_workshops_trainers}', []);
        $userlist->add_from_sql('assignedto', 'SELECT assignedto FROM {local_workshops_tasks} WHERE assignedto IS NOT NULL', []);
        $userlist->add_from_sql('uploadedby', 'SELECT uploadedby FROM {local_workshops_documents}', []);
        $userlist->add_from_sql('trainerid', 'SELECT trainerid FROM {local_workshops} WHERE trainerid IS NOT NULL', []);
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_SYSTEM) {
                continue;
            }
            $sql = "SELECT p.*, w.workshopname, w.workshopcode
                      FROM {local_workshops_participants} p
                      JOIN {local_workshops} w ON w.id = p.workshopid
                     WHERE p.userid = :userid";
            $bookings = [];
            foreach ($DB->get_records_sql($sql, ['userid' => $userid]) as $r) {
                $bookings[] = (object) [
                    'workshop' => format_string($r->workshopname) . ' (' . $r->workshopcode . ')',
                    'firstname' => $r->firstname,
                    'lastname' => $r->lastname,
                    'email' => $r->email,
                    'organisation' => $r->organisation,
                    'bookingstatus' => $r->bookingstatus,
                    'bookingdate' => transform::datetime($r->bookingdate),
                    'notes' => $r->notes,
                ];
            }
            $sql = "SELECT t.id, w.workshopname, w.workshopcode
                      FROM {local_workshops_trainers} t
                      JOIN {local_workshops} w ON w.id = t.workshopid
                     WHERE t.userid = :userid";
            $trainer = [];
            foreach ($DB->get_records_sql($sql, ['userid' => $userid]) as $r) {
                $trainer[] = format_string($r->workshopname) . ' (' . $r->workshopcode . ')';
            }
            foreach ($DB->get_records('local_workshops', ['trainerid' => $userid], '', 'id, workshopname, workshopcode') as $r) {
                $trainer[] = format_string($r->workshopname) . ' (' . $r->workshopcode . ')';
            }
            $tasks = [];
            foreach ($DB->get_records('local_workshops_tasks', ['assignedto' => $userid]) as $r) {
                $tasks[] = (object) [
                    'taskname' => $r->taskname,
                    'taskstatus' => $r->taskstatus,
                    'duedate' => $r->duedate ? transform::datetime($r->duedate) : '',
                ];
            }
            $documents = array_values($DB->get_fieldset_select(
                'local_workshops_documents',
                'filename',
                'uploadedby = ?',
                [$userid]
            ));
            if ($bookings || $trainer || $tasks || $documents) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_workshops')],
                    (object) [
                        'bookings' => $bookings,
                        'trainerfor' => array_values(array_unique($trainer)),
                        'tasks' => $tasks,
                        'documentsuploaded' => $documents,
                    ]
                );
            }
        }
    }

    /**
     * Delete a list of users' data in a context.
     *
     * @param int[] $userids The users.
     */
    protected static function delete_for_users(array $userids) {
        global $DB;
        if (empty($userids)) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('local_workshops_participants', "userid $insql", $params);
        $DB->delete_records_select('local_workshops_trainers', "userid $insql", $params);
        $DB->set_field_select('local_workshops_tasks', 'assignedto', null, "assignedto $insql", $params);
        $DB->set_field_select('local_workshops_documents', 'uploadedby', 0, "uploadedby $insql", $params);
        $DB->set_field_select('local_workshops', 'trainerid', null, "trainerid $insql", $params);
    }

    /**
     * Delete all data in a context.
     *
     * @param context $context The context.
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $DB->delete_records('local_workshops_participants');
        $DB->delete_records('local_workshops_trainers');
        $DB->set_field('local_workshops_tasks', 'assignedto', null);
        $DB->set_field('local_workshops_documents', 'uploadedby', 0);
        $DB->set_field('local_workshops', 'trainerid', null);
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::delete_for_users([$contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete several users' data in a context.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context()->contextlevel == CONTEXT_SYSTEM) {
            self::delete_for_users($userlist->get_userids());
        }
    }
}
