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
 * Add a task to a workshop checklist.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_task extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'workshopid' => new external_value(PARAM_INT, 'Workshop id'),
            'taskname' => new external_value(PARAM_TEXT, 'Task name'),
            'duedate' => new external_value(PARAM_TEXT, 'Due date as YYYY-MM-DD, or empty', VALUE_DEFAULT, ''),
            'notes' => new external_value(PARAM_TEXT, 'Notes', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Add the task at the end of the list.
     *
     * @param int $workshopid
     * @param string $taskname
     * @param string $duedate
     * @param string $notes
     * @return array
     */
    public static function execute(int $workshopid, string $taskname, string $duedate, string $notes): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'workshopid' => $workshopid,
            'taskname' => $taskname,
            'duedate' => $duedate,
            'notes' => $notes,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:managetasks', $context);

        $workshop = $DB->get_record('local_workshops', ['id' => $params['workshopid']], 'id', MUST_EXIST);
        $taskname = trim($params['taskname']);
        if ($taskname === '') {
            throw new \invalid_parameter_exception('taskname');
        }
        $due = null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($params['duedate']), $m)) {
            $due = make_timestamp((int)$m[1], (int)$m[2], (int)$m[3]);
        }

        $maxorder = $DB->get_field_sql(
            'SELECT MAX(sortorder) FROM {local_workshops_tasks} WHERE workshopid = ?',
            [$workshop->id]
        );
        $id = $DB->insert_record('local_workshops_tasks', (object)[
            'workshopid' => $workshop->id,
            'taskname' => $taskname,
            'taskstatus' => 'Pending',
            'assignedto' => null,
            'duedate' => $due,
            'completeddate' => null,
            'notes' => $params['notes'],
            'sortorder' => ($maxorder ?: 0) + 10,
        ]);
        return ['id' => (int)$id];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'New task id'),
        ]);
    }
}
