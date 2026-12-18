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
 * Add a participant to a workshop, or edit one.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_participant extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'workshopid' => new external_value(PARAM_INT, 'Workshop id'),
            'participantid' => new external_value(PARAM_INT, 'Participant id, 0 to add', VALUE_DEFAULT, 0),
            'firstname' => new external_value(PARAM_TEXT, 'First name'),
            'lastname' => new external_value(PARAM_TEXT, 'Last name'),
            'email' => new external_value(PARAM_EMAIL, 'Email address'),
            'organisation' => new external_value(PARAM_TEXT, 'Organisation', VALUE_DEFAULT, ''),
            'bookingstatus' => new external_value(PARAM_TEXT, 'Booking status', VALUE_DEFAULT, 'Booked'),
            'notes' => new external_value(PARAM_TEXT, 'Notes', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Save the participant, sync course access and send the emails the change calls for.
     *
     * @param int $workshopid
     * @param int $participantid
     * @param string $firstname
     * @param string $lastname
     * @param string $email
     * @param string $organisation
     * @param string $bookingstatus
     * @param string $notes
     * @return array
     */
    public static function execute(
        int $workshopid,
        int $participantid,
        string $firstname,
        string $lastname,
        string $email,
        string $organisation,
        string $bookingstatus,
        string $notes
    ): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/workshops/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'workshopid' => $workshopid,
            'participantid' => $participantid,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'organisation' => $organisation,
            'bookingstatus' => $bookingstatus,
            'notes' => $notes,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:manageparticipants', $context);

        $email = trim($params['email']);
        if ($email === '' || !validate_email($email)) {
            throw new \moodle_exception('invalidemail');
        }
        if (!in_array($params['bookingstatus'], local_workshops_get_booking_statuses(), true)) {
            throw new \moodle_exception('invalidbookingstatus', 'local_workshops');
        }
        $workshopid = $params['workshopid'];
        $workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);
        $moodleuser = local_workshops_find_user_by_email($email);

        if ($params['participantid'] > 0) {
            $rec = $DB->get_record(
                'local_workshops_participants',
                ['id' => $params['participantid'], 'workshopid' => $workshopid],
                '*',
                MUST_EXIST
            );
            $previousstatus = $rec->bookingstatus;
            $emailchanged = \core_text::strtolower($rec->email) !== \core_text::strtolower($email);
            $rec->firstname = $params['firstname'];
            $rec->lastname = $params['lastname'];
            $rec->email = $email;
            $rec->organisation = $params['organisation'];
            $rec->bookingstatus = $params['bookingstatus'];
            $rec->notes = $params['notes'];
            if ($emailchanged || empty($rec->userid)) {
                $rec->userid = $moodleuser ? $moodleuser->id : null;
            }
            $DB->update_record('local_workshops_participants', $rec);
            $messages = [get_string('participantupdated', 'local_workshops')];
        } else {
            $previousstatus = '';
            $exists = $DB->record_exists_select(
                'local_workshops_participants',
                'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
                ['wid' => $workshopid, 'email' => $email]
            );
            if ($exists) {
                throw new \moodle_exception('lw_alreadybooked', 'local_workshops');
            }
            $rec = (object)[
                'workshopid' => $workshopid,
                'userid' => $moodleuser ? $moodleuser->id : null,
                'firstname' => $params['firstname'],
                'lastname' => $params['lastname'],
                'email' => $email,
                'organisation' => $params['organisation'],
                'bookingstatus' => $params['bookingstatus'],
                'bookingdate' => time(),
                'notes' => $params['notes'],
            ];
            $rec->id = $DB->insert_record('local_workshops_participants', $rec);
            $messages = [get_string('participantadded', 'local_workshops')];
        }

        // Give (or adjust) access to the linked Moodle course.
        $sync = local_workshops_sync_participant($workshop, $rec);
        if ($sync['code'] !== 'nocourse') {
            $messages[] = $sync['message'];
        }

        // Welcome email the first time someone gets a place, before the Confirmed/Attended emails.
        if (local_workshops_is_welcome_transition($previousstatus, $rec->bookingstatus)) {
            $messages[] = local_workshops_send_booked_email($workshop, $rec)['message'];
        }
        // Newly Confirmed (not a revert from Attended): email the joining details.
        if ($rec->bookingstatus === 'Confirmed' && !in_array($previousstatus, ['Confirmed', 'Attended'], true)) {
            $messages[] = local_workshops_send_confirmed_email($workshop, $rec)['message'];
        }
        // Newly Attended: email the course link for the survey/assessment.
        if ($rec->bookingstatus === 'Attended' && $previousstatus !== 'Attended') {
            $messages[] = local_workshops_send_attended_email($workshop, $rec)['message'];
        }

        return [
            'id' => (int)$rec->id,
            'sync' => $sync['code'],
            'message' => implode(' ', array_filter($messages, 'strlen')),
        ];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Participant id'),
            'sync' => new external_value(PARAM_ALPHA, 'Course sync result code'),
            'message' => new external_value(PARAM_TEXT, 'What happened'),
        ]);
    }
}
