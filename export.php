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

/**
 * Download a workshop's participant list as CSV.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

$workshopid = required_param('workshopid', PARAM_INT);

require_login();
require_sesskey();
$context = context_system::instance();
require_capability('local/workshops:manageparticipants', $context);

$workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);
$participants = $DB->get_records('local_workshops_participants', ['workshopid' => $workshop->id], 'lastname, firstname');

$csv = new csv_export_writer();
$csv->set_filename('participants_' . clean_filename($workshop->workshopcode));
$csv->add_data(['firstname', 'lastname', 'email', 'organisation', 'bookingstatus', 'bookingdate']);
foreach ($participants as $p) {
    // Every cell goes through local_workshops_csv_safe(), so a value typed as a formula
    // (starting with =, +, -, @, a tab or a carriage return) is shown as text by spreadsheets.
    $csv->add_data(array_map('local_workshops_csv_safe', [
        $p->firstname,
        $p->lastname,
        $p->email,
        $p->organisation,
        $p->bookingstatus,
        $p->bookingdate ? date('Y-m-d', $p->bookingdate) : '',
    ]));
}
$csv->download_file();
