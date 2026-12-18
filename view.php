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
 * One workshop: information, participants, documents, checklist and Moodle course tabs.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

$id  = required_param('id', PARAM_INT);
$tab = optional_param('tab', 'info', PARAM_ALPHA);

// View.php renders with the 'admin' layout, so it is anchored under the 'Manage Workshops'
// node (otherwise Moodle collapses the navigation). This also runs require_login() and
// enforces local/workshops:view.
admin_externalpage_setup('local_workshops_manage');
require_login();

$context = context_system::instance();
require_capability('local/workshops:view', $context);

$tabs = ['info', 'participants', 'documents', 'checklist', 'moodle'];
if (!in_array($tab, $tabs, true)) {
    $tab = 'info';
}

$workshop = $DB->get_record('local_workshops', ['id' => $id], '*', MUST_EXIST);
$course   = $workshop->courseid ? $DB->get_record('course', ['id' => $workshop->courseid]) : null;
if (!$course) {
    $workshop->courseid = 0; // Linked course was deleted: treat as unlinked on this page.
}

$canedit    = has_capability('local/workshops:edit', $context);
$canmanpart = has_capability('local/workshops:manageparticipants', $context);
$canmandoc  = has_capability('local/workshops:managedocuments', $context);
$canmantask = has_capability('local/workshops:managetasks', $context);

$PAGE->set_url('/local/workshops/view.php', ['id' => $id, 'tab' => $tab]);
$PAGE->set_title(format_string($workshop->workshopname));
$PAGE->set_heading(format_string($workshop->workshopname));
$PAGE->requires->js_call_amd('local_workshops/workshops', 'initView', [$id]);

$empty = get_string('none', 'local_workshops');

// Documents tab upload form (handled before any output so it can redirect).
$uploadform = null;
if ($tab === 'documents' && $canmandoc) {
    $uploadform = new \local_workshops\form\upload_document(
        new moodle_url('/local/workshops/view.php', ['id' => $id, 'tab' => 'documents']),
        ['workshopid' => $id]
    );
    if ($data = $uploadform->get_data()) {
        $filename = clean_filename($uploadform->get_new_filename('docfile'));
        $fs = get_file_storage();
        $existing = $fs->get_file($context->id, 'local_workshops', 'documents', $id, '/', $filename);
        if ($existing) {
            $existing->delete();
            $DB->delete_records('local_workshops_documents', ['workshopid' => $id, 'filename' => $filename]);
        }
        $stored = $uploadform->save_stored_file('docfile', $context->id, 'local_workshops', 'documents', $id, '/', $filename, true);
        if (!$stored) {
            throw new moodle_exception('errorupload', 'local_workshops');
        }
        $DB->insert_record('local_workshops_documents', (object)[
            'workshopid'   => $id,
            'filename'     => $stored->get_filename(),
            'filepath'     => moodle_url::make_pluginfile_url(
                $context->id,
                'local_workshops',
                'documents',
                $id,
                '/',
                $stored->get_filename()
            )->out(false),
            'filesize'     => $stored->get_filesize(),
            'documenttype' => $data->documenttype,
            'uploadedby'   => $USER->id,
            'timecreated'  => time(),
        ]);
        redirect(
            new moodle_url('/local/workshops/view.php', ['id' => $id, 'tab' => 'documents']),
            get_string('documentuploaded', 'local_workshops'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

$templatedata = [
    'id' => $id,
    'backurl' => (new moodle_url('/local/workshops/manage.php'))->out(false),
    'code' => $workshop->workshopcode,
    'name' => format_string($workshop->workshopname),
    'statusbadge' => local_workshops_badge('status', (string)$workshop->status),
    'deliverybadge' => local_workshops_badge('delivery', (string)$workshop->deliverytype),
    'editurl' => $canedit ? (new moodle_url('/local/workshops/edit.php', ['id' => $id]))->out(false) : '',
    'settingsurl' => is_siteadmin()
        ? (new moodle_url('/admin/settings.php', ['section' => 'local_workshops_settings']))->out(false) : '',
    'tabs' => [],
];
foreach ($tabs as $key) {
    $templatedata['tabs'][] = [
        'url' => (new moodle_url('/local/workshops/view.php', ['id' => $id, 'tab' => $key]))->out(false),
        'label' => get_string('tab' . $key, 'local_workshops'),
        'active' => $tab === $key,
    ];
}

if ($tab === 'info') {
    $trainers = $DB->get_records_sql(
        "SELECT u.id, " . \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects . "
           FROM {local_workshops_trainers} wt
           JOIN {user} u ON u.id = wt.userid
          WHERE wt.workshopid = :wid
       ORDER BY u.lastname, u.firstname",
        ['wid' => $id]
    );
    $trainernames = array_map('fullname', $trainers);

    $dateformat = get_string('strftimedatetime', 'langconfig');
    $dt = $workshop->deliverytype ?? 'Face-to-Face';
    $fields = [];
    $add = function (string $key, string $html) use (&$fields) {
        $fields[] = ['label' => get_string($key, 'local_workshops'), 'value' => $html];
    };
    $joinlink = function (string $url): string {
        return html_writer::link($url, get_string('joinmeeting', 'local_workshops'), ['target' => '_blank']);
    };

    $add('workshopcode', s($workshop->workshopcode));
    $add('workshopname', format_string($workshop->workshopname));
    $add('program', local_workshops_view_text($workshop->program));
    $add('linkedcourseinfo', $course
        ? html_writer::link(new moodle_url('/course/view.php', ['id' => $course->id]), format_string($course->fullname))
        : $empty);
    $add('trainers', $trainernames ? s(implode(', ', $trainernames)) : $empty);
    $add('status', local_workshops_status_badge($workshop->status));
    $add('deliverytype', local_workshops_delivery_badge($workshop->deliverytype));
    $add('startdatetime', $workshop->startdatetime ? userdate($workshop->startdatetime, $dateformat) : $empty);
    $add('enddatetime', $workshop->enddatetime ? userdate($workshop->enddatetime, $dateformat) : $empty);

    if ($dt !== 'Webinar') {
        $add('venue', local_workshops_view_text($workshop->venue));
        $add('room', local_workshops_view_text($workshop->room));
        $add('address', local_workshops_view_text($workshop->address, true));
    }
    if ($dt !== 'Face-to-Face') {
        $add('teamslink', $workshop->teamslink ? $joinlink($workshop->teamslink) : $empty);
        $add('webinarplatform', local_workshops_view_text($workshop->webinarplatform ?? ''));
        $add('webinarmeetingid', local_workshops_view_text($workshop->webinarmeetingid ?? ''));
        $add('webinarpasscode', local_workshops_view_text($workshop->webinarpasscode ?? ''));

        // Sessions 2 and 3 (multi-day webinars).
        $allsessions = local_workshops_get_sessions($workshop);
        if (count($allsessions) > 1) {
            $tz = core_date::get_user_timezone();
            foreach ($allsessions as $i => $sess) {
                $html = s(local_workshops_format_when($sess->startdatetime, $sess->enddatetime, $tz, false)) ?: $empty;
                if ($i > 0) {
                    $conn = [];
                    if ($sess->meetingurl !== '') {
                        $conn[] = $joinlink($sess->meetingurl) . ($sess->meetingurl === (string)$workshop->teamslink
                            ? ' ' . get_string('sameassession1', 'local_workshops') : '');
                    }
                    $details = [
                        'webinarplatform' => $sess->platform,
                        'webinarmeetingid' => $sess->meetingid,
                        'webinarpasscode' => $sess->passcode,
                    ];
                    foreach ($details as $key => $val) {
                        if ($val !== '') {
                            $conn[] = get_string('labelvalue', 'local_workshops', (object)[
                                'label' => get_string($key, 'local_workshops'),
                                'value' => s($val),
                            ]);
                        }
                    }
                    if ($conn) {
                        $html .= '<br>' . implode('<br>', $conn);
                    }
                }
                $fields[] = [
                    'label' => get_string('sessionnofm', 'local_workshops', (object)['n' => $i + 1, 'm' => count($allsessions)]),
                    'value' => $html,
                ];
            }
        }
    }

    $add('capacity', $workshop->capacity
        ? get_string('participantcountlabel', 'local_workshops', (int)$workshop->capacity) : $empty);
    $add('cateringrequired', $workshop->cateringrequired ? get_string('yes') : get_string('no'));
    $add('cateringnotes', local_workshops_view_text($workshop->cateringnotes, true));
    $add('customername', local_workshops_view_text($workshop->customername));
    $add('customercontact', local_workshops_view_text($workshop->customercontact));
    $add('specialrequirements', local_workshops_view_text($workshop->specialrequirements, true));
    $add('notes', local_workshops_view_text($workshop->notes, true));
    $add('created', userdate($workshop->timecreated, get_string('strftimedate', 'langconfig')));
    $add('lastmodified', userdate($workshop->timemodified, get_string('strftimedate', 'langconfig')));

    $templatedata['info'] = ['fields' => $fields];
}

if ($tab === 'participants') {
    $participants = $DB->get_records(
        'local_workshops_participants',
        ['workshopid' => $id],
        'lastname, firstname'
    );

    $coursecontext = null;
    $attendedmembers = [];
    if ($workshop->courseid) {
        $coursecontext = context_course::instance($workshop->courseid);
        $attgroupid = $DB->get_field(
            'groups',
            'id',
            ['courseid' => $workshop->courseid, 'idnumber' => LOCAL_WORKSHOPS_ATTENDED_IDNUMBER]
        );
        if ($attgroupid) {
            $attendedmembers = $DB->get_records_menu('groups_members', ['groupid' => $attgroupid], '', 'userid, id');
        }
    }

    $rows = [];
    $attrows = [];
    foreach ($participants as $p) {
        $name = trim($p->firstname . ' ' . $p->lastname);
        $row = [
            'id' => (int)$p->id,
            'name' => $name,
            'firstname' => $p->firstname,
            'lastname' => $p->lastname,
            'email' => $p->email,
            'organisation' => (string)$p->organisation,
            'status' => $p->bookingstatus,
            'badge' => local_workshops_badge('booking', (string)$p->bookingstatus),
            'bookingdate' => userdate($p->bookingdate, get_string('strftimedate', 'langconfig')),
            'userurl' => $p->userid ? (new moodle_url('/user/view.php', ['id' => $p->userid]))->out(false) : '',
            'attended' => $p->bookingstatus === 'Attended',
            'search' => core_text::strtolower($name . ' ' . $p->email . ' ' . $p->organisation),
        ];
        if ($workshop->courseid) {
            $row['noaccount'] = !$p->userid;
            $row['enrolled'] = $p->userid && is_enrolled($coursecontext, $p->userid, '', true);
            $row['notenrolled'] = $p->userid && !$row['enrolled'];
            $row['unlocked'] = $row['enrolled'] && isset($attendedmembers[$p->userid]);
        }
        $rows[] = $row;
        if ($p->bookingstatus !== 'Cancelled') {
            $attrows[] = $row;
        }
    }
    $cancelled = count($rows) - count($attrows);
    $statusoptions = local_workshops_template_options(
        local_workshops_value_options('booking', local_workshops_get_booking_statuses()),
        'Booked'
    );

    $templatedata['participants'] = [
        'canmanage' => $canmanpart,
        'hascourse' => (bool)$workshop->courseid,
        'hasparticipants' => !empty($rows),
        'rows' => $rows,
        'importurl' => (new moodle_url('/local/workshops/import.php', ['workshopid' => $id]))->out(false),
        'syncurl' => (new moodle_url('/local/workshops/sync.php'))->out(false),
        'sendurl' => (new moodle_url('/local/workshops/sendconfirmation.php'))->out(false),
        'exporturl' => (new moodle_url('/local/workshops/export.php', ['workshopid' => $id, 'sesskey' => sesskey()]))->out(false),
        'sesskey' => sesskey(),
        'statusoptions' => $statusoptions,
        'attrows' => $attrows,
        'hasattrows' => !empty($attrows),
        'cancellednote' => $cancelled ? get_string('attendance_cancellednote', 'local_workshops', $cancelled) : '',
        'showattendedemail' => $workshop->courseid && get_config('local_workshops', 'attendedemail'),
    ];
}

if ($tab === 'documents') {
    $documents = $DB->get_records('local_workshops_documents', ['workshopid' => $id], 'timecreated DESC');
    $uploaderids = array_unique(array_map(function ($d) {
        return (int)$d->uploadedby;
    }, $documents));
    $uploaders = $uploaderids ? $DB->get_records_list('user', 'id', $uploaderids) : [];
    $docs = [];
    foreach ($documents as $doc) {
        $docs[] = [
            'id' => (int)$doc->id,
            'badge' => local_workshops_badge('doctype', (string)$doc->documenttype),
            'filename' => $doc->filename,
            'size' => display_size((int)$doc->filesize),
            'uploadedby' => isset($uploaders[$doc->uploadedby]) ? fullname($uploaders[$doc->uploadedby]) : '',
            'date' => userdate($doc->timecreated, get_string('strftimedate', 'langconfig')),
            'downloadurl' => moodle_url::make_pluginfile_url(
                $context->id,
                'local_workshops',
                'documents',
                $id,
                '/',
                $doc->filename,
                true
            )->out(false),
        ];
    }
    $templatedata['documents'] = [
        'canmanage' => $canmandoc,
        'uploadform' => $uploadform ? $uploadform->render() : '',
        'hasdocuments' => !empty($docs),
        'documents' => $docs,
    ];
}

if ($tab === 'checklist') {
    $tasks = $DB->get_records('local_workshops_tasks', ['workshopid' => $id], 'sortorder, id');
    $assigneeids = array_filter(array_map(function ($t) {
        return (int)$t->assignedto;
    }, $tasks));
    $assignees = $assigneeids ? $DB->get_records_list('user', 'id', array_unique($assigneeids)) : [];
    $items = [];
    $completed = 0;
    foreach ($tasks as $t) {
        $iscomplete = $t->taskstatus === 'Complete';
        $completed += $iscomplete ? 1 : 0;
        $items[] = [
            'id' => (int)$t->id,
            'name' => $t->taskname,
            'complete' => $iscomplete,
            'assigned' => isset($assignees[$t->assignedto]) ? fullname($assignees[$t->assignedto]) : '',
            'due' => $t->duedate ? userdate($t->duedate, get_string('strftimedate', 'langconfig')) : '',
            'badge' => local_workshops_badge('task', (string)$t->taskstatus),
        ];
    }
    $total = count($items);
    $pct = $total ? (int)round($completed / $total * 100) : 0;
    $templatedata['checklist'] = [
        'canmanage' => $canmantask,
        'hastasks' => $total > 0,
        'tasks' => $items,
        'percent' => $pct,
        'progress' => get_string('taskprogress', 'local_workshops', (object)[
            'done' => $completed, 'total' => $total, 'percent' => $pct,
        ]),
    ];
}

if ($tab === 'moodle') {
    $moodle = ['hascourse' => (bool)$course];
    if ($course) {
        $dbman = $DB->get_manager();
        $enrolcount = $DB->count_records_sql(
            "SELECT COUNT(DISTINCT ue.userid)
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :cid AND ue.status = 0",
            ['cid' => $course->id]
        );
        $completioncount = $DB->count_records_select(
            'course_completions',
            'course = :cid AND timecompleted > 0',
            ['cid' => $course->id]
        );
        if ($dbman->table_exists('attendance_sessions')) {
            $attendance = number_format($DB->count_records_sql(
                "SELECT COUNT(s.id)
                   FROM {attendance_sessions} s
                   JOIN {attendance} a ON a.id = s.attendanceid
                  WHERE a.course = :cid",
                ['cid' => $course->id]
            ));
        } else {
            $attendance = get_string('attendancenotinstalled', 'local_workshops');
        }
        if ($dbman->table_exists('customcert_issues')) {
            $certs = number_format($DB->count_records_sql(
                "SELECT COUNT(ci.id)
                   FROM {customcert_issues} ci
                   JOIN {customcert} c ON c.id = ci.customcertid
                  WHERE c.course = :cid",
                ['cid' => $course->id]
            ));
        } else if ($dbman->table_exists('certificate_issues')) {
            $certs = number_format($DB->count_records_sql(
                "SELECT COUNT(ci.id)
                   FROM {certificate_issues} ci
                   JOIN {certificate} c ON c.id = ci.certificateid
                  WHERE c.course = :cid",
                ['cid' => $course->id]
            ));
        } else {
            $certs = get_string('certificatenotinstalled', 'local_workshops');
        }
        $courseurl = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $moodle += [
            'courseurl' => $courseurl,
            'coursename' => format_string($course->fullname),
            'cards' => [
                ['icon' => 'i/course', 'label' => get_string('activeenrolments', 'local_workshops'),
                    'value' => number_format($enrolcount)],
                ['icon' => 'i/completion-auto-y', 'label' => get_string('completioncount', 'local_workshops'),
                    'value' => number_format($completioncount)],
                ['icon' => 'i/calendar', 'label' => get_string('attendancesessions', 'local_workshops'), 'value' => $attendance],
                ['icon' => 'i/badge', 'label' => get_string('certificatecount', 'local_workshops'), 'value' => $certs],
            ],
        ];
    }
    $templatedata['moodle'] = $moodle;
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_workshops/view', $templatedata);
echo $OUTPUT->footer();
