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

namespace local_workshops\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

/**
 * Upload a document to a workshop (Documents tab).
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_document extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $this->_customdata['workshopid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'tab', 'documents');
        $mform->setType('tab', PARAM_ALPHA);

        $types = local_workshops_value_options('doctype', local_workshops_get_document_types());
        $mform->addElement('select', 'documenttype', get_string('documenttype', 'local_workshops'), $types);
        $mform->setType('documenttype', PARAM_TEXT);

        $mform->addElement('filepicker', 'docfile', get_string('file'), null, ['maxfiles' => 1]);
        $mform->addRule('docfile', null, 'required', null, 'client');

        $this->add_action_buttons(false, get_string('uploaddocument', 'local_workshops'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!in_array($data['documenttype'] ?? '', local_workshops_get_document_types(), true)) {
            $errors['documenttype'] = get_string('invalidvalue', 'local_workshops');
        }
        return $errors;
    }
}
