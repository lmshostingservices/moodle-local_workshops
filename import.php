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

// This file is part of Moodle - http://moodle.org/.
require_once('../../config.php');
require_login();
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

// CRITICAL: import.php is not its own admin node, but renders with the 'admin' layout.
// Anchor it under 'Manage Workshops' so the admin tree can locate it; an unlocated
// admin-layout page collapses BOTH the primary and secondary navigation.
admin_externalpage_setup('local_workshops_manage');
$context = context_system::instance();
require_capability('local/workshops:manageparticipants', $context);

$workshopid = required_param('workshopid', PARAM_INT);
$workshop   = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);

// Admin_externalpage_setup() set the 'admin' layout and context; override URL/title/heading.
$PAGE->set_url('/local/workshops/import.php', ['workshopid' => $workshopid]);
$PAGE->set_title('Import Participants — ' . $workshop->workshopname);
$PAGE->set_heading('Import Participants');
$results   = null;
$previewed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $doimport = optional_param('doimport', 0, PARAM_INT);

    if ($doimport) {
        // Confirm step: row data was embedded as hidden fields in the preview form,
        // so no CSV file re-upload is needed (and none will be present).
        // Use filter_input to access POST data without superglobal reference —
        // optional_param_array cannot handle 2D arrays (each row is
        // an array of fields) without Moodle attempting to clean_param an array value
        // with a scalar PARAM type, which throws an exception.
        $postdata = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW) ?: [];
        $postedrows = isset($postdata['rows']) ? (array)$postdata['rows'] : [];
        $imported = 0;
        $skipped  = 0;
        $syncsummary = ['messages' => []];
        $welcomesent = 0;
        foreach ($postedrows as $row) {
            $rowstatus = isset($row['status']) ? $row['status'] : 'invalid';
            if ($rowstatus === 'ok') {
                $email     = isset($row['email']) ? trim($row['email']) : '';
                $firstname = isset($row['firstname']) ? trim($row['firstname']) : '';
                $lastname  = isset($row['lastname']) ? trim($row['lastname']) : '';
                $org       = isset($row['organisation']) ? trim($row['organisation']) : '';
                // Re-check still valid and not a duplicate (race condition guard).
                if (empty($email) || !validate_email($email)) {
                    $skipped++;
                    continue;
                }
                if (
                    $DB->record_exists_select(
                        'local_workshops_participants',
                        'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
                        ['wid' => $workshopid, 'email' => $email]
                    )
                ) {
                    $skipped++;
                    continue;
                }
                $moodleuser = local_workshops_find_user_by_email($email);
                $rec = (object)[
                    'workshopid'    => $workshopid,
                    'userid'        => $moodleuser ? $moodleuser->id : null,
                    'firstname'     => $firstname,
                    'lastname'      => $lastname,
                    'email'         => $email,
                    'organisation'  => $org,
                    'bookingstatus' => 'Booked',
                    'bookingdate'   => time(),
                    'notes'         => '',
                ];
                $rec->id = $DB->insert_record('local_workshops_participants', $rec);
                $imported++;

                // Create account if needed, enrol into the linked course and workshop group.
                $r = local_workshops_sync_participant($workshop, $rec);
                $syncsummary[$r['code']] = ($syncsummary[$r['code']] ?? 0) + 1;
                if (in_array($r['code'], ['nouser', 'nopermission', 'error'], true)) {
                    $syncsummary['messages'][] = $r['message'];
                }

                // Welcome email (course link, username, workshop date).
                $mail = local_workshops_send_booked_email($workshop, $rec);
                if ($mail['code'] === 'sent') {
                    $welcomesent++;
                }
            } else {
                $skipped++;
            }
        }
        redirect(
            new moodle_url('/local/workshops/view.php', ['id' => $workshopid, 'tab' => 'participants']),
            "Import complete: $imported imported, $skipped skipped. "
                . ($imported ? local_workshops_sync_summary($syncsummary) : '')
                . ($welcomesent ? ' Welcome email sent to ' . $welcomesent . '.' : ''),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else {
        // Preview step: parse the uploaded CSV file.
        if (!isset($_FILES['csvfile']) || $_FILES['csvfile']['error'] !== UPLOAD_ERR_OK) {
            $results = ['error' => 'No file uploaded or upload error.'];
        } else {
            $tmpfile = $_FILES['csvfile']['tmp_name'];
            $rows = [];
            $fh = fopen($tmpfile, 'r');

            // Skip header row.
            $header = fgetcsv($fh);
            $header = array_map('strtolower', array_map('trim', $header));
            $colmap = [];
            foreach (['firstname', 'lastname', 'email', 'organisation'] as $col) {
                $idx = array_search($col, $header);
                $colmap[$col] = $idx !== false ? $idx : -1;
            }

            $rownum = 1;
            while (($data = fgetcsv($fh)) !== false) {
                $rownum++;
                $row = [
                    'firstname'    => $colmap['firstname'] >= 0 ? trim($data[$colmap['firstname']]) : '',
                    'lastname'     => $colmap['lastname'] >= 0 ? trim($data[$colmap['lastname']]) : '',
                    'email'        => $colmap['email'] >= 0 ? trim($data[$colmap['email']]) : '',
                    'organisation' => $colmap['organisation'] >= 0 ? trim($data[$colmap['organisation']]) : '',
                    'rownum'       => $rownum,
                    'status'       => 'ok',
                    'message'      => '',
                ];

                if (empty($row['email'])) {
                    $row['status']  = 'invalid';
                    $row['message'] = 'Missing email';
                } else if (!validate_email($row['email'])) {
                    $row['status']  = 'invalid';
                    $row['message'] = 'Invalid email';
                } else if (
                    $DB->record_exists('local_workshops_participants', ['workshopid' => $workshopid, 'email' => $row['email']])
                ) {
                    $row['status']  = 'duplicate';
                    $row['message'] = 'Already booked';
                }

                $rows[] = $row;
            }
            fclose($fh);
            $previewed = true;
            $results   = $rows;
        }
    }
}

echo $OUTPUT->header();
echo '<div class="lw-container">' . "\n";
echo '<div class="lw-breadcrumb">' . "\n";
echo '    <a href="';

echo (new moodle_url('/local/workshops/view.php', ['id' => $workshopid, 'tab' => 'participants']))->out();
echo '">&larr; Back to Participants</a>' . "\n";
echo '</div>' . "\n";
echo '<h2>Import Participants — ';

echo s($workshop->workshopname);
echo '</h2>' . "\n";
echo '<div class="lw-import-info card" style="padding:1rem;margin-bottom:1rem">' . "\n";
echo '    <p><strong>CSV Format:</strong> The file must contain these columns (header row required):</p>' . "\n";
echo '    <code>firstname, lastname, email, organisation</code>' . "\n";
echo '    <p style="margin-top:0.5rem">Rows with duplicate emails (already booked) will be skipped. Rows with' .
    ' invalid emails will be skipped.</p>' . "\n";
echo '</div>' . "\n";
echo '<form method="post" enctype="multipart/form-data" action="';

echo (new moodle_url('/local/workshops/import.php', ['workshopid' => $workshopid]))->out(false);
echo '">' . "\n";
echo '    <input type="hidden" name="sesskey" value="';

echo sesskey();
echo '">' . "\n";
echo '    <input type="hidden" name="doimport" value="0" id="lw-doimport">' . "\n";
echo '    <div class="lw-form-row">' . "\n";
echo '        <label><strong>Select CSV File</strong></label>' . "\n";
echo '        <input type="file" name="csvfile" accept=".csv" class="form-control" required>' . "\n";
echo '    </div>' . "\n";
echo '    <div style="margin-top:1rem">' . "\n";
echo '        <button type="submit" class="btn btn-secondary">Preview Import</button>' . "\n";
echo '    </div>' . "\n";
echo '</form>' . "\n";

if ($previewed && is_array($results)) {
    echo '<h3 style="margin-top:2rem">Import Preview</h3>' . "\n";

    $okcount  = count(array_filter($results, function ($r) {
        return $r['status'] === 'ok';
    }));
    $dupcount = count(array_filter($results, function ($r) {
        return $r['status'] === 'duplicate';
    }));
    $badcount = count(array_filter($results, function ($r) {
        return $r['status'] === 'invalid';
    }));
    echo '<p>';

    echo $okcount;
    echo ' will be imported, ';

    echo $dupcount;
    echo ' duplicates, ';

    echo $badcount;
    echo ' invalid.</p>' . "\n";
    echo '<table class="lw-table table table-sm">' . "\n";
    echo '    <thead><tr><th>Row</th><th>First Name</th><th>Last' .
        ' Name</th><th>Email</th><th>Organisation</th><th>Status</th></tr></thead>' . "\n";
    echo '    <tbody>' . "\n";

    foreach ($results as $r) {
        echo '    <tr class="';

        echo $r['status'] !== 'ok' ? 'table-warning' : '';
        echo '">' . "\n";
        echo '        <td>';

        echo $r['rownum'];
        echo '</td>' . "\n";
        echo '        <td>';

        echo s($r['firstname']);
        echo '</td>' . "\n";
        echo '        <td>';

        echo s($r['lastname']);
        echo '</td>' . "\n";
        echo '        <td>';

        echo s($r['email']);
        echo '</td>' . "\n";
        echo '        <td>';

        echo s($r['organisation']);
        echo '</td>' . "\n";
        echo '        <td>' . "\n";

        if ($r['status'] === 'ok') {
            echo '                <span class="lw-badge lw-badge-completed">OK</span>' . "\n";
        } else if ($r['status'] === 'duplicate') {
            echo '                <span class="lw-badge lw-badge-postponed">Duplicate</span>' . "\n";
        } else {
            echo '                <span class="lw-badge lw-badge-cancelled">Invalid: ';

            echo s($r['message']);
            echo '</span>' . "\n";
        }
        echo '        </td>' . "\n";
        echo '    </tr>' . "\n";
    }
    echo '    </tbody>' . "\n";
    echo '</table>' . "\n";

    if ($okcount > 0) {
        echo '<form method="post" action="';

        echo (new moodle_url('/local/workshops/import.php', ['workshopid' => $workshopid]))->out(false);
        echo '">' . "\n";
        echo '    <input type="hidden" name="sesskey" value="';

        echo sesskey();
        echo '">' . "\n";
        echo '    <input type="hidden" name="doimport" value="1">' . "\n";

        // Re-embed data so we don't need to re-upload the file.
        foreach ($results as $i => $r) {
            echo '<input type="hidden" name="rows[' . $i . '][firstname]"    value="' . s($r['firstname']) . '">';
            echo '<input type="hidden" name="rows[' . $i . '][lastname]"     value="' . s($r['lastname']) . '">';
            echo '<input type="hidden" name="rows[' . $i . '][email]"        value="' . s($r['email']) . '">';
            echo '<input type="hidden" name="rows[' . $i . '][organisation]" value="' . s($r['organisation']) . '">';
            echo '<input type="hidden" name="rows[' . $i . '][status]"       value="' . s($r['status']) . '">';
        }
        echo '    <button type="submit" class="btn btn-primary">Confirm Import (';

        echo $okcount;
        echo ' participants)</button>' . "\n";
        echo '    <a href="';

        echo (new moodle_url('/local/workshops/view.php', ['id' => $workshopid, 'tab' => 'participants']))->out();
        echo '" class="btn btn-secondary">Cancel</a>' . "\n";
        echo '</form>' . "\n";
    } else {
        echo '<p>Nothing to import.</p>' . "\n";
    }
}
echo '</div>' . "\n";

echo $OUTPUT->footer();
