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
 * Remove a participant from a workshop.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class remove_participant extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'participantid' => new external_value(PARAM_INT, 'Participant id'),
        ]);
    }

    /**
     * Remove the booking. Learners keep their course enrolment; only the attended unlock is withdrawn.
     *
     * @param int $participantid
     * @return array
     */
    public static function execute(int $participantid): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/workshops/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), ['participantid' => $participantid]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:manageparticipants', $context);

        $removed = $DB->get_record('local_workshops_participants', ['id' => $params['participantid']], '*', MUST_EXIST);
        $DB->delete_records('local_workshops_participants', ['id' => $removed->id]);
        if ($removed->userid && $removed->bookingstatus === 'Attended') {
            $courseid = $DB->get_field('local_workshops', 'courseid', ['id' => $removed->workshopid]);
            if ($courseid) {
                local_workshops_remove_attended((int)$courseid, (int)$removed->userid);
            }
        }
        return ['message' => get_string('participantremoved', 'local_workshops')];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'message' => new external_value(PARAM_TEXT, 'What happened'),
        ]);
    }
}
