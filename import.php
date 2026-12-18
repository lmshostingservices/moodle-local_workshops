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
 * local_workshops file.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/csvlib.class.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

$workshopid = required_param('workshopid', PARAM_INT);

// Import.php renders with the 'admin' layout, so it is anchored under 'Manage Workshops'
// (an unlocated admin-layout page collapses the navigation).
require_login();
admin_externalpage_setup('local_workshops_manage');
$context = context_system::instance();
require_capability('local/workshops:manageparticipants', $context);

$workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);
$pageurl = new moodle_url('/local/workshops/import.php', ['workshopid' => $workshopid]);
$returnurl = new moodle_url('/local/workshops/view.php', ['id' => $workshopid, 'tab' => 'participants']);

$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('importparticipantsfor', 'local_workshops', format_string($workshop->workshopname)));
$PAGE->set_heading(get_string('importparticipants', 'local_workshops'));

// Confirm step: the previewed rows come back as hidden fields, so no re-upload is needed.
$doimport = optional_param('doimport', 0, PARAM_BOOL);
if ($doimport && ($submitted = data_submitted()) && confirm_sesskey()) {
    $postedrows = isset($submitted->rows) && is_array($submitted->rows) ? $submitted->rows : [];
    $imported = 0;
    $skipped = 0;
    $syncsummary = ['messages' => []];
    $welcomesent = 0;
    foreach ($postedrows as $raw) {
        $row = local_workshops_import_clean_row((array)$raw);
        // Check again: the email must still be valid and not already booked.
        if ($row['email'] === '' || !validate_email($row['email'])) {
            $skipped++;
            continue;
        }
        $exists = $DB->record_exists_select(
            'local_workshops_participants',
            'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
            ['wid' => $workshopid, 'email' => $row['email']]
        );
        if ($exists) {
            $skipped++;
            continue;
        }
        $moodleuser = local_workshops_find_user_by_email($row['email']);
        $rec = (object)[
            'workshopid'    => $workshopid,
            'userid'        => $moodleuser ? $moodleuser->id : null,
            'firstname'     => $row['firstname'],
            'lastname'      => $row['lastname'],
            'email'         => $row['email'],
            'organisation'  => $row['organisation'],
            'bookingstatus' => 'Booked',
            'bookingdate'   => time(),
            'notes'         => '',
        ];
        $rec->id = $DB->insert_record('local_workshops_participants', $rec);
        $imported++;

        // Create the account if needed, enrol into the linked course and workshop group.
        $r = local_workshops_sync_participant($workshop, $rec);
        $syncsummary[$r['code']] = ($syncsummary[$r['code']] ?? 0) + 1;
        if (in_array($r['code'], ['nouser', 'nopermission', 'error'], true)) {
            $syncsummary['messages'][] = $r['message'];
        }
        if (local_workshops_send_booked_email($workshop, $rec)['code'] === 'sent') {
            $welcomesent++;
        }
    }
    $message = get_string('importcomplete', 'local_workshops', (object)['imported' => $imported, 'skipped' => $skipped]);
    if ($imported) {
        $message .= ' ' . local_workshops_sync_summary($syncsummary);
    }
    if ($welcomesent) {
        $message .= ' ' . get_string('importwelcomesent', 'local_workshops', $welcomesent);
    }
    redirect($returnurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

// Preview step: read the uploaded CSV.
$mform = new \local_workshops\form\import_csv($pageurl, ['workshopid' => $workshopid]);
$preview = null;
if ($mform->get_data()) {
    $content = (string)$mform->get_file_content('csvfile');
    $iid = csv_import_reader::get_new_iid('local_workshops');
    $reader = new csv_import_reader($iid, 'local_workshops');
    $reader->load_csv_content($content, 'UTF-8', 'comma');
    $header = array_map(function ($col) {
        return core_text::strtolower(trim((string)$col));
    }, (array)$reader->get_columns());
    $colmap = [];
    foreach (['firstname', 'lastname', 'email', 'organisation'] as $col) {
        $idx = array_search($col, $header, true);
        $colmap[$col] = $idx === false ? -1 : $idx;
    }
    $rows = [];
    $counts = ['ok' => 0, 'duplicate' => 0, 'invalid' => 0];
    $seen = [];
    $reader->init();
    $rownum = 1;
    while ($line = $reader->next()) {
        $rownum++;
        $raw = [];
        foreach ($colmap as $col => $idx) {
            $raw[$col] = $idx >= 0 ? (string)($line[$idx] ?? '') : '';
        }
        $row = local_workshops_import_clean_row($raw);
        $status = 'ok';
        $message = '';
        if ($row['rawemail'] === '') {
            $status = 'invalid';
            $message = get_string('importmissingemail', 'local_workshops');
        } else if ($row['email'] === '' || !validate_email($row['email'])) {
            $status = 'invalid';
            $message = get_string('importinvalidemail', 'local_workshops');
        } else if (
            isset($seen[core_text::strtolower($row['email'])]) || $DB->record_exists_select(
                'local_workshops_participants',
                'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
                ['wid' => $workshopid, 'email' => $row['email']]
            )
        ) {
            $status = 'duplicate';
            $message = get_string('importalreadybooked', 'local_workshops');
        }
        if ($status === 'ok') {
            $seen[core_text::strtolower($row['email'])] = true;
        }
        $counts[$status]++;
        $rows[] = [
            'rownum' => $rownum,
            'index' => count($rows),
            'firstname' => $row['firstname'],
            'lastname' => $row['lastname'],
            'email' => $row['email'] !== '' ? $row['email'] : $row['rawemail'],
            'organisation' => $row['organisation'],
            'ok' => $status === 'ok',
            'duplicate' => $status === 'duplicate',
            'invalid' => $status === 'invalid',
            'message' => $message,
        ];
    }
    $reader->close();
    $reader->cleanup();
    $preview = [
        'summary' => get_string('importsummary', 'local_workshops', (object)$counts),
        'rows' => $rows,
        'okrows' => array_values(array_filter($rows, function ($r) {
            return $r['ok'];
        })),
        'canimport' => $counts['ok'] > 0,
        'confirmlabel' => get_string('confirmimport', 'local_workshops', $counts['ok']),
        'actionurl' => $pageurl->out(false),
        'sesskey' => sesskey(),
    ];
}

$templatedata = [
    'backurl' => $returnurl->out(false),
    'title' => get_string('importparticipantsfor', 'local_workshops', format_string($workshop->workshopname)),
    'uploadform' => $mform->render(),
    'preview' => $preview,
    'cancelurl' => $returnurl->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_workshops/import', $templatedata);
echo $OUTPUT->footer();
