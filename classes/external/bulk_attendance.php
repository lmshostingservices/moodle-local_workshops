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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Mark attendance for many participants at once.
 *
 * Ticked participants become Attended. Unticked participants become No Show when
 * unticked = noshow; otherwise they are left as they are, except anyone currently
 * Attended reverts to Confirmed. Cancelled bookings are never touched.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_attendance extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'workshopid' => new external_value(PARAM_INT, 'Workshop id'),
            'attended' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Participant id'),
                'Participants who attended',
                VALUE_DEFAULT,
                []
            ),
            'unticked' => new external_value(PARAM_ALPHA, 'unchanged or noshow', VALUE_DEFAULT, 'unchanged'),
            'sendemail' => new external_value(PARAM_BOOL, 'Email newly attended participants', VALUE_DEFAULT, true),
        ]);
    }

    /**
     * Save attendance.
     *
     * @param int $workshopid
     * @param array $attended
     * @param string $unticked
     * @param bool $sendemail
     * @return array
     */
    public static function execute(int $workshopid, array $attended, string $unticked, bool $sendemail): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/workshops/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'workshopid' => $workshopid,
            'attended' => $attended,
            'unticked' => $unticked,
            'sendemail' => $sendemail,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:manageparticipants', $context);

        $workshop = $DB->get_record('local_workshops', ['id' => $params['workshopid']], '*', MUST_EXIST);
        $attendedset = array_flip(array_map('intval', $params['attended']));
        \core_php_time_limit::raise(300);

        $participants = $DB->get_records(
            'local_workshops_participants',
            ['workshopid' => $workshop->id],
            'lastname, firstname'
        );

        $counts = ['Attended' => 0, 'No Show' => 0, 'Confirmed' => 0];
        $summary = ['messages' => []];
        $changed = 0;
        $emailed = 0;
        $emailproblems = [];

        foreach ($participants as $p) {
            if ($p->bookingstatus === 'Cancelled') {
                continue;
            }
            if (isset($attendedset[(int)$p->id])) {
                $new = 'Attended';
            } else if ($params['unticked'] === 'noshow') {
                $new = 'No Show';
            } else if ($p->bookingstatus === 'Attended') {
                $new = 'Confirmed';
            } else {
                continue;
            }
            if ($new === $p->bookingstatus) {
                continue;
            }
            $p->bookingstatus = $new;
            $DB->set_field('local_workshops_participants', 'bookingstatus', $new, ['id' => $p->id]);
            $counts[$new]++;
            $changed++;

            $r = local_workshops_sync_participant($workshop, $p);
            $summary[$r['code']] = ($summary[$r['code']] ?? 0) + 1;
            if (in_array($r['code'], ['nouser', 'nopermission', 'error'], true)) {
                $summary['messages'][] = $r['message'];
            }

            if ($new === 'Attended' && $params['sendemail']) {
                $mail = local_workshops_send_attended_email($workshop, $p);
                if ($mail['code'] === 'sent') {
                    $emailed++;
                } else if ($mail['message'] !== '') {
                    $emailproblems[] = $mail['message'];
                }
            }
        }

        if ($changed === 0) {
            $message = get_string('attendance_nochanges', 'local_workshops');
        } else {
            $parts = [];
            if ($counts['Attended']) {
                $parts[] = get_string('attendance_markedattended', 'local_workshops', $counts['Attended']);
            }
            if ($counts['No Show']) {
                $parts[] = get_string('attendance_markednoshow', 'local_workshops', $counts['No Show']);
            }
            if ($counts['Confirmed']) {
                $parts[] = get_string('attendance_reverted', 'local_workshops', $counts['Confirmed']);
            }
            $message = get_string('attendance_saved', 'local_workshops', implode(', ', $parts));
            if (empty($summary['nocourse']) && empty($summary['disabled']) && !empty($summary['messages'])) {
                $message .= ' ' . implode(' ', array_slice($summary['messages'], 0, 5));
            }
            if ($emailed) {
                $message .= ' ' . get_string('attendance_emailed', 'local_workshops', $emailed);
            }
            if ($emailproblems) {
                $message .= ' ' . implode(' ', array_slice($emailproblems, 0, 5));
            }
        }

        return ['changed' => $changed, 'emailed' => $emailed, 'message' => $message];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'changed' => new external_value(PARAM_INT, 'Bookings changed'),
            'emailed' => new external_value(PARAM_INT, 'Course link emails sent'),
            'message' => new external_value(PARAM_TEXT, 'What happened'),
        ]);
    }
}
