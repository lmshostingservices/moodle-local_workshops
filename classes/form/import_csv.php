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

/**
 * Upload a CSV of participants to preview before importing.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_csv extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'workshopid', $this->_customdata['workshopid']);
        $mform->setType('workshopid', PARAM_INT);
        $mform->addElement('filepicker', 'csvfile', get_string('importcsv', 'local_workshops'), null, [
            'maxfiles' => 1,
            'accepted_types' => ['.csv'],
        ]);
        $mform->addHelpButton('csvfile', 'importcsv', 'local_workshops');
        $mform->addRule('csvfile', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('previewimport', 'local_workshops'));
    }
}
