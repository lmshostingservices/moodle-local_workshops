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
 * List the groups of the course linked to a workshop, for "Enrol from Group".
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_groups extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'workshopid' => new external_value(PARAM_INT, 'Workshop id'),
        ]);
    }

    /**
     * The linked course's groups with their member counts.
     *
     * @param int $workshopid
     * @return array
     */
    public static function execute(int $workshopid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['workshopid' => $workshopid]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:manageparticipants', $context);

        $workshop = $DB->get_record('local_workshops', ['id' => $params['workshopid']], '*', MUST_EXIST);
        if (!$workshop->courseid || !$DB->record_exists('course', ['id' => $workshop->courseid])) {
            return ['haslinkedcourse' => false, 'groups' => []];
        }
        $rows = $DB->get_records_sql(
            "SELECT g.id, g.name, COUNT(gm.id) AS membercount
               FROM {groups} g
          LEFT JOIN {groups_members} gm ON gm.groupid = g.id
              WHERE g.courseid = :courseid
           GROUP BY g.id, g.name
           ORDER BY g.name ASC",
            ['courseid' => $workshop->courseid]
        );
        $coursecontext = \context_course::instance($workshop->courseid);
        $groups = [];
        foreach ($rows as $g) {
            $groups[] = [
                'id' => (int)$g->id,
                'name' => format_string($g->name, true, ['context' => $coursecontext]),
                'count' => (int)$g->membercount,
            ];
        }
        return ['haslinkedcourse' => true, 'groups' => $groups];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'haslinkedcourse' => new external_value(PARAM_BOOL, 'Whether the workshop has a linked course'),
            'groups' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Group id'),
                'name' => new external_value(PARAM_TEXT, 'Group name'),
                'count' => new external_value(PARAM_INT, 'Number of members'),
            ])),
        ]);
    }
}
