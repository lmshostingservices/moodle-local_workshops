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
 * Tick or untick a workshop checklist task.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class toggle_task extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'taskid' => new external_value(PARAM_INT, 'Task id'),
            'checked' => new external_value(PARAM_BOOL, 'Complete or not'),
        ]);
    }

    /**
     * Set the task status.
     *
     * @param int $taskid
     * @param bool $checked
     * @return array
     */
    public static function execute(int $taskid, bool $checked): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/workshops/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), ['taskid' => $taskid, 'checked' => $checked]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:managetasks', $context);

        $task = $DB->get_record('local_workshops_tasks', ['id' => $params['taskid']], '*', MUST_EXIST);
        $task->taskstatus = $params['checked'] ? 'Complete' : 'Pending';
        $task->completeddate = $params['checked'] ? time() : null;
        $DB->update_record('local_workshops_tasks', $task);
        return [
            'status' => $task->taskstatus,
            'label' => local_workshops_value_label('task', $task->taskstatus),
        ];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'Stored status: Complete or Pending'),
            'label' => new external_value(PARAM_TEXT, 'Status shown to the user'),
        ]);
    }
}
