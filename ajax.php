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
define('AJAX_SCRIPT', true);
require_once('../../config.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

require_login();
require_sesskey();

\core\session\manager::write_close();

$context = context_system::instance();
$action  = required_param('action', PARAM_ALPHANUMEXT);

header('Content-Type: application/json');

try {
    switch ($action) {
        // ----------------------------------------
        // Save_participant (add or edit)
        // ----------------------------------------.
        case 'save_participant':
            require_capability('local/workshops:manageparticipants', $context);
            $workshopid    = required_param('workshopid', PARAM_INT);
            $participantid = optional_param('participantid', 0, PARAM_INT);
            $firstname     = required_param('firstname', PARAM_TEXT);
            $lastname      = required_param('lastname', PARAM_TEXT);
            $email         = required_param('email', PARAM_EMAIL);
            $organisation  = optional_param('organisation', '', PARAM_TEXT);
            $bookingstatus = optional_param('bookingstatus', 'Booked', PARAM_TEXT);
            $notes         = optional_param('notes', '', PARAM_TEXT);

            // Validate email format.
            if (!validate_email($email)) {
                throw new moodle_exception('invalidemail');
            }

            $workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);

            // Link to an existing Moodle account by email (case-insensitive).
            $moodleuser = local_workshops_find_user_by_email($email);

            if ($participantid > 0) {
                // Update existing.
                $rec = $DB->get_record(
                    'local_workshops_participants',
                    ['id' => $participantid, 'workshopid' => $workshopid],
                    '*',
                    MUST_EXIST
                );
                $previousstatus = $rec->bookingstatus;
                $emailchanged = core_text::strtolower($rec->email) !== core_text::strtolower($email);
                $rec->firstname     = $firstname;
                $rec->lastname      = $lastname;
                $rec->email         = $email;
                $rec->organisation  = $organisation;
                $rec->bookingstatus = $bookingstatus;
                $rec->notes         = $notes;
                if ($emailchanged || empty($rec->userid)) {
                    $rec->userid = $moodleuser ? $moodleuser->id : null;
                }
                $DB->update_record('local_workshops_participants', $rec);
                $message = 'Participant updated.';
            } else {
                // Insert new.
                $previousstatus = '';
                if (
                    $DB->record_exists_select(
                        'local_workshops_participants',
                        'workshopid = :wid AND ' . $DB->sql_equal('email', ':email', false),
                        ['wid' => $workshopid, 'email' => $email]
                    )
                ) {
                    throw new moodle_exception('lw_alreadybooked', 'local_workshops');
                }
                $rec = (object)[
                    'workshopid'    => $workshopid,
                    'userid'        => $moodleuser ? $moodleuser->id : null,
                    'firstname'     => $firstname,
                    'lastname'      => $lastname,
                    'email'         => $email,
                    'organisation'  => $organisation,
                    'bookingstatus' => $bookingstatus,
                    'bookingdate'   => time(),
                    'notes'         => $notes,
                ];
                $rec->id = $DB->insert_record('local_workshops_participants', $rec);
                $message = get_string('participantadded', 'local_workshops');
            }

            // Give (or adjust) access to the linked Moodle course.
            $sync = local_workshops_sync_participant($workshop, $rec);
            if ($sync['code'] !== 'nocourse') {
                $message .= ' ' . $sync['message'];
            }

            // Welcome email the first time someone gets a place (Booked, Confirmed or Attended),
            // i.e. a new participant or one moved off Waitlisted/Cancelled. Sent before the
            // Confirmed/Attended emails so participants added straight as Confirmed still get it.
            if (local_workshops_is_welcome_transition($previousstatus, $rec->bookingstatus)) {
                $mail = local_workshops_send_booked_email($workshop, $rec);
                if ($mail['message'] !== '') {
                    $message .= ' ' . $mail['message'];
                }
            }

            // Newly Confirmed (not a revert from Attended): email the joining details.
            if ($rec->bookingstatus === 'Confirmed' && !in_array($previousstatus, ['Confirmed', 'Attended'], true)) {
                $mail = local_workshops_send_confirmed_email($workshop, $rec);
                if ($mail['message'] !== '') {
                    $message .= ' ' . $mail['message'];
                }
            }

            // Newly Attended: email the course link for the survey/assessment.
            if ($rec->bookingstatus === 'Attended' && $previousstatus !== 'Attended') {
                $mail = local_workshops_send_attended_email($workshop, $rec);
                if ($mail['message'] !== '') {
                    $message .= ' ' . $mail['message'];
                }
            }

            echo json_encode(['success' => true, 'id' => (int)$rec->id, 'sync' => $sync['code'], 'message' => $message]);
            break;

        // ----------------------------------------
        // Remove_participant
        // ----------------------------------------.
        case 'remove_participant':
            require_capability('local/workshops:manageparticipants', $context);
            $participantid = required_param('participantid', PARAM_INT);
            $removed = $DB->get_record('local_workshops_participants', ['id' => $participantid]);
            $DB->delete_records('local_workshops_participants', ['id' => $participantid]);
            // Learners keep their course enrolment (and any progress); only the
            // "attended" unlock is withdrawn if this was their attended booking.
            if ($removed && $removed->userid && $removed->bookingstatus === 'Attended') {
                $wcourse = $DB->get_field('local_workshops', 'courseid', ['id' => $removed->workshopid]);
                if ($wcourse) {
                    local_workshops_remove_attended((int)$wcourse, (int)$removed->userid);
                }
            }
            echo json_encode(['success' => true, 'message' => get_string('participantremoved', 'local_workshops')]);
            break;

        // ----------------------------------------
        // Bulk_attendance
        // Ticked participants -> Attended.
        // Unticked participants -> 'No Show' when unticked=noshow; otherwise left
        // as they are, except anyone currently Attended reverts to Confirmed.
        // Cancelled bookings are never touched.
        // ----------------------------------------.
        case 'bulk_attendance':
            require_capability('local/workshops:manageparticipants', $context);
            $workshopid = required_param('workshopid', PARAM_INT);
            $attended   = optional_param_array('attended', [], PARAM_INT);
            $unticked   = optional_param('unticked', 'unchanged', PARAM_ALPHA);
            $sendemail  = optional_param('sendemail', 1, PARAM_BOOL);

            $workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);
            $attendedset = array_flip(array_map('intval', $attended));

            core_php_time_limit::raise(300);

            $participants = $DB->get_records(
                'local_workshops_participants',
                ['workshopid' => $workshopid],
                'lastname, firstname'
            );

            $counts  = ['Attended' => 0, 'No Show' => 0, 'Confirmed' => 0];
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
                } else if ($unticked === 'noshow') {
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

                if ($new === 'Attended' && $sendemail) {
                    $mail = local_workshops_send_attended_email($workshop, $p);
                    if ($mail['code'] === 'sent') {
                        $emailed++;
                    } else if ($mail['message'] !== '') {
                        $emailproblems[] = $mail['message'];
                    }
                }
            }

            if ($changed === 0) {
                $message = 'Attendance saved. No changes.';
            } else {
                $parts = [];
                if ($counts['Attended']) {
                    $parts[] = $counts['Attended'] . ' marked Attended';
                }
                if ($counts['No Show']) {
                    $parts[] = $counts['No Show'] . ' marked No Show';
                }
                if ($counts['Confirmed']) {
                    $parts[] = $counts['Confirmed'] . ' reverted to Confirmed';
                }
                $message = 'Attendance saved: ' . implode(', ', $parts) . '.';
                if (empty($summary['nocourse']) && empty($summary['disabled']) && !empty($summary['messages'])) {
                    $message .= ' ' . implode(' ', array_slice($summary['messages'], 0, 5));
                }
                if ($emailed) {
                    $message .= ' Course link emailed to ' . $emailed . ' participant' . ($emailed !== 1 ? 's' : '') . '.';
                }
                if ($emailproblems) {
                    $message .= ' ' . implode(' ', array_slice($emailproblems, 0, 5));
                }
            }

            echo json_encode(['success' => true, 'changed' => $changed, 'counts' => $counts,
                'emailed' => $emailed, 'message' => $message]);
            break;

        // ----------------------------------------
        // Toggle_task
        // ----------------------------------------.
        case 'toggle_task':
            require_capability('local/workshops:managetasks', $context);
            $taskid  = required_param('taskid', PARAM_INT);
            $checked = optional_param('checked', 0, PARAM_INT);
            $task = $DB->get_record('local_workshops_tasks', ['id' => $taskid], '*', MUST_EXIST);
            $task->taskstatus    = $checked ? 'Complete' : 'Pending';
            $task->completeddate = $checked ? time() : null;
            $DB->update_record('local_workshops_tasks', $task);
            echo json_encode(['success' => true, 'status' => $task->taskstatus]);
            break;

        // ----------------------------------------
        // Add_task
        // ----------------------------------------.
        case 'add_task':
            require_capability('local/workshops:managetasks', $context);
            $workshopid = required_param('workshopid', PARAM_INT);
            $taskname   = required_param('taskname', PARAM_TEXT);
            $duedate    = optional_param('duedate', '', PARAM_TEXT);
            $notes      = optional_param('notes', '', PARAM_TEXT);

            $maxorder = $DB->get_field_sql(
                'SELECT MAX(sortorder) FROM {local_workshops_tasks} WHERE workshopid = ?',
                [$workshopid]
            );
            $rec = (object)[
                'workshopid'    => $workshopid,
                'taskname'      => $taskname,
                'taskstatus'    => 'Pending',
                'assignedto'    => null,
                'duedate'       => $duedate ? strtotime($duedate) : null,
                'completeddate' => null,
                'notes'         => $notes,
                'sortorder'     => ($maxorder ?: 0) + 10,
            ];
            $newid = $DB->insert_record('local_workshops_tasks', $rec);
            echo json_encode(['success' => true, 'id' => $newid]);
            break;

        // ----------------------------------------
        // Delete_task
        // ----------------------------------------.
        case 'delete_task':
            require_capability('local/workshops:managetasks', $context);
            $taskid = required_param('taskid', PARAM_INT);
            $DB->delete_records('local_workshops_tasks', ['id' => $taskid]);
            echo json_encode(['success' => true]);
            break;

        // ----------------------------------------
        // Upload_document (non-AJAX, form POST)
        // ----------------------------------------.
        case 'upload_document':
            require_capability('local/workshops:managedocuments', $context);
            $workshopid   = required_param('workshopid', PARAM_INT);
            $documenttype = required_param('documenttype', PARAM_TEXT);

            if (!isset($_FILES['docfile']) || $_FILES['docfile']['error'] !== UPLOAD_ERR_OK) {
                throw new moodle_exception('errorupload', 'local_workshops');
            }

            $file     = $_FILES['docfile'];
            $filename = clean_filename($file['name']);
            $filesize = $file['size'];
            $tmppath  = $file['tmp_name'];

            // Store in Moodle file system.
            $fs = get_file_storage();
            $fileinfo = [
                'contextid' => $context->id,
                'component' => 'local_workshops',
                'filearea'  => 'documents',
                'itemid'    => $workshopid,
                'filepath'  => '/',
                'filename'  => $filename,
            ];
            // Remove old file with same name if exists.
            $existingfile = $fs->get_file(
                $fileinfo['contextid'],
                $fileinfo['component'],
                $fileinfo['filearea'],
                $fileinfo['itemid'],
                $fileinfo['filepath'],
                $fileinfo['filename']
            );
            if ($existingfile) {
                $existingfile->delete();
            }
            $storedfile = $fs->create_file_from_pathname($fileinfo, $tmppath);
            $fileurl = moodle_url::make_pluginfile_url(
                $context->id,
                'local_workshops',
                'documents',
                $workshopid,
                '/',
                $filename
            )->out();

            $rec = (object)[
                'workshopid'   => $workshopid,
                'filename'     => $filename,
                'filepath'     => $fileurl,
                'filesize'     => $filesize,
                'documenttype' => $documenttype,
                'uploadedby'   => $USER->id,
                'timecreated'  => time(),
            ];
            $DB->insert_record('local_workshops_documents', $rec);

            // Return JSON — cannot call redirect() from an AJAX_SCRIPT context.
            echo json_encode(['success' => true, 'message' => get_string('documentuploaded', 'local_workshops')]);
            break;

        // ----------------------------------------
        // Delete_document
        // ----------------------------------------.
        case 'delete_document':
            require_capability('local/workshops:managedocuments', $context);
            $docid = required_param('docid', PARAM_INT);
            $doc   = $DB->get_record('local_workshops_documents', ['id' => $docid], '*', MUST_EXIST);

            // Delete from file system.
            $fs = get_file_storage();
            $stored = $fs->get_file($context->id, 'local_workshops', 'documents', $doc->workshopid, '/', $doc->filename);
            if ($stored) {
                $stored->delete();
            }

            $DB->delete_records('local_workshops_documents', ['id' => $docid]);
            echo json_encode(['success' => true, 'message' => get_string('documentdeleted', 'local_workshops')]);
            break;

        // ----------------------------------------
        // Download_document
        // ----------------------------------------.
        case 'download_document':
            require_capability('local/workshops:view', $context);
            $docid = required_param('docid', PARAM_INT);
            $doc   = $DB->get_record('local_workshops_documents', ['id' => $docid], '*', MUST_EXIST);

            $fs     = get_file_storage();
            $stored = $fs->get_file($context->id, 'local_workshops', 'documents', $doc->workshopid, '/', $doc->filename);
            if (!$stored) {
                throw new moodle_exception('filenotfound');
            }
            send_stored_file($stored, 86400, 0, true);
            break;

        // ----------------------------------------
        // Export_participants
        // ----------------------------------------.
        case 'export_participants':
            require_capability('local/workshops:manageparticipants', $context);
            $workshopid = required_param('workshopid', PARAM_INT);
            $workshop   = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);

            $participants = $DB->get_records('local_workshops_participants', ['workshopid' => $workshopid], 'lastname, firstname');

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="participants_' . $workshop->workshopcode . '.csv"');
            $fh = fopen('php://output', 'w');
            fputcsv($fh, ['firstname', 'lastname', 'email', 'organisation', 'bookingstatus', 'bookingdate']);
            foreach ($participants as $p) {
                fputcsv($fh, array_map('local_workshops_csv_safe', [
                    $p->firstname,
                    $p->lastname,
                    $p->email,
                    $p->organisation,
                    $p->bookingstatus,
                    date('Y-m-d', $p->bookingdate),
                ]));
            }
            fclose($fh);
            exit;

        // ----------------------------------------
        // Get_groups — return Moodle groups for the workshop's linked course
        // ----------------------------------------.
        case 'get_groups':
            require_capability('local/workshops:manageparticipants', $context);
            $workshopid = required_param('workshopid', PARAM_INT);
            $workshop   = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);

            if (!$workshop->courseid) {
                echo json_encode(['success' => true, 'groups' => [], 'haslinkedcourse' => false]);
                break;
            }

            $groups = $DB->get_records('groups', ['courseid' => $workshop->courseid], 'name ASC', 'id, name');
            $result = [];
            foreach ($groups as $g) {
                $membercount = $DB->count_records('groups_members', ['groupid' => $g->id]);
                $result[] = ['id' => (int)$g->id, 'name' => $g->name, 'count' => $membercount];
            }
            echo json_encode(['success' => true, 'groups' => $result, 'haslinkedcourse' => true]);
            break;

        // ----------------------------------------
        // Enrol_group — enrol all members of a Moodle group as workshop participants
        // ----------------------------------------.
        case 'enrol_group':
            require_capability('local/workshops:manageparticipants', $context);
            $workshopid    = required_param('workshopid', PARAM_INT);
            $groupid       = required_param('groupid', PARAM_INT);
            $bookingstatus = optional_param('bookingstatus', 'Booked', PARAM_TEXT);
            $enrolcourse   = optional_param('enrolcourse', 1, PARAM_INT);

            $workshop = $DB->get_record('local_workshops', ['id' => $workshopid], '*', MUST_EXIST);
            $group    = $DB->get_record('groups', ['id' => $groupid], '*', MUST_EXIST);

            // Verify group belongs to the workshop's linked course.
            if ($workshop->courseid && (int)$group->courseid !== (int)$workshop->courseid) {
                throw new moodle_exception('invalidgroup', 'local_workshops');
            }

            // Get group members (active, non-deleted, non-suspended).
            $members = $DB->get_records_sql(
                "SELECT u.id, u.firstname, u.lastname, u.email
                 FROM {user} u
                 JOIN {groups_members} gm ON gm.userid = u.id
                 WHERE gm.groupid = :gid AND u.deleted = 0 AND u.suspended = 0",
                ['gid' => $groupid]
            );

            $added  = 0;
            $skipped = 0;
            $emailed = 0;
            $confirmedemailed = 0;
            $welcomeemailed = 0;
            $nolink = false;

            foreach ($members as $u) {
                // Skip if already a participant (by userid or by email).
                $existsbyuser = $DB->record_exists(
                    'local_workshops_participants',
                    ['workshopid' => $workshopid, 'userid' => $u->id]
                );
                $existsbyemail = !$existsbyuser && $DB->record_exists_sql(
                    "SELECT 1 FROM {local_workshops_participants} WHERE workshopid = :wid AND email = :email",
                    ['wid' => $workshopid, 'email' => $u->email]
                );
                if ($existsbyuser || $existsbyemail) {
                    $skipped++;
                    continue;
                }

                // Add as workshop participant.
                $prec = (object)[
                    'workshopid'    => $workshopid,
                    'userid'        => $u->id,
                    'firstname'     => $u->firstname,
                    'lastname'      => $u->lastname,
                    'email'         => $u->email,
                    'organisation'  => '',
                    'bookingstatus' => $bookingstatus,
                    'bookingdate'   => time(),
                    'notes'         => 'Auto-enrolled from group: ' . $group->name,
                ];
                $prec->id = $DB->insert_record('local_workshops_participants', $prec);
                $added++;

                // Enrol into the linked course + workshop group (+ attended group).
                if ($enrolcourse) {
                    local_workshops_sync_participant($workshop, $prec);
                }
                if ($enrolcourse && local_workshops_is_welcome_transition('', $bookingstatus)) {
                    $mail = local_workshops_send_booked_email($workshop, $prec);
                    if ($mail['code'] === 'sent') {
                        $welcomeemailed++;
                    }
                }
                if ($bookingstatus === 'Attended') {
                    $mail = local_workshops_send_attended_email($workshop, $prec);
                    if ($mail['code'] === 'sent') {
                        $emailed++;
                    }
                } else if ($bookingstatus === 'Confirmed') {
                    $mail = local_workshops_send_confirmed_email($workshop, $prec);
                    if ($mail['code'] === 'sent') {
                        $confirmedemailed++;
                    } else if ($mail['code'] === 'nolink') {
                        $nolink = true;
                    }
                }
            }

            $msg = $added . ' participant' . ($added !== 1 ? 's' : '') . ' added';
            if ($skipped > 0) {
                $msg .= ', ' . $skipped . ' already registered (skipped)';
            }
            if ($emailed > 0) {
                $msg .= ', course link emailed to ' . $emailed;
            }
            if ($welcomeemailed > 0) {
                $msg .= ', welcome email sent to ' . $welcomeemailed;
            } else if (!$enrolcourse && $added > 0 && get_config('local_workshops', 'bookedemail')) {
                $msg .= '. Welcome emails not sent - tick "Also enrol members into the linked Moodle course" to send them';
            }
            if ($confirmedemailed > 0) {
                $msg .= ', joining details emailed to ' . $confirmedemailed;
            }
            if ($nolink) {
                $msg .= '. Confirmation emails not sent - the workshop has no meeting link yet; '
                    . "add it, then use 'Email joining details'";
            }
            echo json_encode(['success' => true, 'added' => $added, 'skipped' => $skipped, 'message' => $msg . '.']);
            break;

        // ----------------------------------------
        // Get_workshops — return all workshops for the availability condition form
        // ----------------------------------------.
        case 'get_workshops':
            require_capability('local/workshops:view', $context);
            $workshops = $DB->get_records_sql(
                "SELECT id, workshopname, workshopcode, status, startdatetime
                   FROM {local_workshops}
                  ORDER BY workshopname ASC",
                []
            );
            $result = [];
            foreach ($workshops as $w) {
                $result[] = [
                    'id'           => (int) $w->id,
                    'workshopname' => $w->workshopname,
                    'workshopcode' => $w->workshopcode,
                    'status'       => $w->status,
                    'startdate'    => $w->startdatetime ? date('d M Y', $w->startdatetime) : '',
                ];
            }
            echo json_encode(['success' => true, 'workshops' => $result]);
            break;

        default:
            throw new moodle_exception('invalidaction', 'local_workshops');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
