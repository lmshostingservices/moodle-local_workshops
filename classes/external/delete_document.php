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
 * Delete a workshop document and its stored file.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_document extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'docid' => new external_value(PARAM_INT, 'Document id'),
        ]);
    }

    /**
     * Delete the document.
     *
     * @param int $docid
     * @return array
     */
    public static function execute(int $docid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['docid' => $docid]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/workshops:managedocuments', $context);

        $doc = $DB->get_record('local_workshops_documents', ['id' => $params['docid']], '*', MUST_EXIST);
        $stored = get_file_storage()->get_file(
            $context->id,
            'local_workshops',
            'documents',
            $doc->workshopid,
            '/',
            $doc->filename
        );
        if ($stored) {
            $stored->delete();
        }
        $DB->delete_records('local_workshops_documents', ['id' => $doc->id]);
        return ['message' => get_string('documentdeleted', 'local_workshops')];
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
