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

namespace local_workshops\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Add every member of a group in the linked course as workshop participants.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_group extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'workshopid' => new external_value(PARAM_INT, 'Workshop id'),
            'groupid' => new external_value(PARAM_INT, 'Group id in the linked course'),
            'bookingstatus' => new external_value(PARAM_TEXT, 'Booking status for the new participants', VALUE_DEFAULT, 'Booked'),
            'enrolcourse' => new external_value(PARAM_BOOL, 'Also enrol into the linked course', VALUE_DEFAULT, true),
        ]);
    }

    /**
     * Add the group's members.
     *
     * @param int $workshopid
     * @param int $groupid
     * @param string $bookingstatus
     * @param bool $enrolcourse
     * @return array
     */
    public static function execute(int $workshopid, int $groupid, string $bookingstatus, bool $enrolcourse): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/workshops/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'workshopid' => $workshopid,
            'groupid' => $groupid,
            'bookingstatus' => $bookingstatus,
            'enrolcourse' => $enrolcourse,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:manageparticipants', $context);

        $bookingstatus = $params['bookingstatus'];
        if (!in_array($bookingstatus, local_workshops_get_booking_statuses(), true)) {
            throw new \moodle_exception('invalidbookingstatus', 'local_workshops');
        }
        $workshop = $DB->get_record('local_workshops', ['id' => $params['workshopid']], '*', MUST_EXIST);
        // Only groups of the linked course can be used, so no other course's member list is reachable.
        if (empty($workshop->courseid)) {
            throw new \moodle_exception('groupenrol_nocourse', 'local_workshops');
        }
        $group = $DB->get_record('groups', ['id' => $params['groupid']], '*', MUST_EXIST);
        if ((int)$group->courseid !== (int)$workshop->courseid) {
            throw new \moodle_exception('invalidgroup', 'local_workshops');
        }

        $members = $DB->get_records_sql(
            "SELECT u.id, u.firstname, u.lastname, u.email
               FROM {user} u
               JOIN {groups_members} gm ON gm.userid = u.id
              WHERE gm.groupid = :gid AND u.deleted = 0 AND u.suspended = 0",
            ['gid' => $group->id]
        );

        $added = 0;
        $skipped = 0;
        $emailed = 0;
        $confirmedemailed = 0;
        $welcomeemailed = 0;
        $nolink = false;
        $groupname = format_string($group->name, true, ['context' => \context_course::instance($group->courseid)]);

        foreach ($members as $u) {
            $exists = $DB->record_exists('local_workshops_participants', ['workshopid' => $workshop->id, 'userid' => $u->id])
                || $DB->record_exists_select(
                    'local_workshops_participants',
                    'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
                    ['wid' => $workshop->id, 'email' => $u->email]
                );
            if ($exists) {
                $skipped++;
                continue;
            }
            $prec = (object)[
                'workshopid' => $workshop->id,
                'userid' => $u->id,
                'firstname' => $u->firstname,
                'lastname' => $u->lastname,
                'email' => $u->email,
                'organisation' => '',
                'bookingstatus' => $bookingstatus,
                'bookingdate' => time(),
                'notes' => get_string('groupenrol_note', 'local_workshops', $groupname),
            ];
            $prec->id = $DB->insert_record('local_workshops_participants', $prec);
            $added++;

            if ($params['enrolcourse']) {
                local_workshops_sync_participant($workshop, $prec);
                if (local_workshops_is_welcome_transition('', $bookingstatus)) {
                    if (local_workshops_send_booked_email($workshop, $prec)['code'] === 'sent') {
                        $welcomeemailed++;
                    }
                }
            }
            if ($bookingstatus === 'Attended') {
                if (local_workshops_send_attended_email($workshop, $prec)['code'] === 'sent') {
                    $emailed++;
                }
            } else if ($bookingstatus === 'Confirmed') {
                $mail = local_workshops_send_confirmed_email($workshop, $prec);
                if ($mail['code'] === 'sent') {
                    $confirmedemailed++;
                } else if ($mail['code'] === 'nolink') {
                    $nolink = true;
                }
            }
        }

        $parts = [get_string('groupenrol_added', 'local_workshops', $added)];
        if ($skipped) {
            $parts[] = get_string('groupenrol_skipped', 'local_workshops', $skipped);
        }
        if ($emailed) {
            $parts[] = get_string('groupenrol_emailed', 'local_workshops', $emailed);
        }
        if ($welcomeemailed) {
            $parts[] = get_string('groupenrol_welcome', 'local_workshops', $welcomeemailed);
        }
        if ($confirmedemailed) {
            $parts[] = get_string('groupenrol_confirmed', 'local_workshops', $confirmedemailed);
        }
        $message = implode(', ', $parts) . '.';
        if (!$welcomeemailed && !$params['enrolcourse'] && $added && get_config('local_workshops', 'bookedemail')) {
            $message .= ' ' . get_string('groupenrol_nowelcome', 'local_workshops');
        }
        if ($nolink) {
            $message .= ' ' . get_string('groupenrol_nolink', 'local_workshops');
        }
        return ['added' => $added, 'skipped' => $skipped, 'message' => $message];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'added' => new external_value(PARAM_INT, 'Participants added'),
            'skipped' => new external_value(PARAM_INT, 'Members already on the workshop'),
            'message' => new external_value(PARAM_TEXT, 'What happened'),
        ]);
    }
}
