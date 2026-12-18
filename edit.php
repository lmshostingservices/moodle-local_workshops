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
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

$id     = optional_param('id', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);

// CRITICAL: anchor this page in the admin tree. Without admin_externalpage_setup() a page
// using the 'admin' layout is unlocated in the tree and Moodle collapses BOTH the primary
// and secondary navigation. This also runs require_login() and enforces the node capability.
//
// ROLE-ACCESS (v1.0.5): pick the node by mode. EDIT mode (id present) anchors to the
// 'Manage' node (cap local/workshops:view) so editingteacher / coursecreator — who hold
// :view + :edit but NOT :create — can reach it; the explicit require_capability(':edit')
// below still enforces edit rights. CREATE mode anchors to the 'Create' node
// (cap local/workshops:create, manager-only).
admin_externalpage_setup($id ? 'local_workshops_manage' : 'local_workshops_create');
$context = context_system::instance();

if ($id) {
    require_capability('local/workshops:edit', $context);
    $workshop = $DB->get_record('local_workshops', ['id' => $id], '*', MUST_EXIST);
} else {
    require_capability('local/workshops:create', $context);
    $workshop = null;
}

// Handle delete.
if ($delete && $id && confirm_sesskey()) {
    require_capability('local/workshops:delete', $context);
    $DB->delete_records('local_workshops_tasks', ['workshopid' => $id]);
    $DB->delete_records('local_workshops_participants', ['workshopid' => $id]);
    // Delete stored files for documents.
    $docs = $DB->get_records('local_workshops_documents', ['workshopid' => $id]);
    $fs = get_file_storage();
    foreach ($docs as $doc) {
        $files = $fs->get_area_files($context->id, 'local_workshops', 'documents', $id);
        foreach ($files as $f) {
            $f->delete();
        }
    }
    $DB->delete_records('local_workshops_documents', ['workshopid' => $id]);
    $DB->delete_records('local_workshops_sessions', ['workshopid' => $id]);
    $DB->delete_records('local_workshops', ['id' => $id]);
    redirect(
        new moodle_url('/local/workshops/manage.php'),
        get_string('workshopdeleted', 'local_workshops'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Form definition
// =====================.
/**
 * Local workshops edit form.
 *
 * @package    local_workshops
 */
class local_workshops_edit_form extends moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        global $CFG, $DB;
        $mform = $this->_form;
        $workshop = $this->_customdata['workshop'];

        $mform->addElement('header', 'workshopinfo', get_string('workshopinformation', 'local_workshops'));

        // Workshop Name.
        $mform->addElement('text', 'workshopname', get_string('workshopname', 'local_workshops'), ['size' => 60]);
        $mform->setType('workshopname', PARAM_TEXT);
        $mform->addRule('workshopname', null, 'required', null, 'client');

        // Program.
        $programs = local_workshops_get_programs();
        $programopts = ['' => get_string('allprograms', 'local_workshops')];
        foreach ($programs as $p) {
            $programopts[$p] = $p;
        }
        $mform->addElement('select', 'program', get_string('program', 'local_workshops'), $programopts);
        $mform->setType('program', PARAM_TEXT);

        // Linked Moodle Course.
        $courses = $DB->get_records_menu('course', null, 'fullname ASC', 'id, fullname');
        $courseopts = [0 => get_string('nocourse', 'local_workshops')] + $courses;
        $mform->addElement('select', 'courseid', get_string('linkedcourse', 'local_workshops'), $courseopts);
        $mform->setType('courseid', PARAM_INT);

        // Trainers (multi-select).
        // Select every name field fullname() needs (alternate and phonetic names too).
        $namefields = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        $trainers = $DB->get_records_sql(
            "SELECT id, $namefields
               FROM {user}
              WHERE deleted = 0 AND suspended = 0 AND id <> :guestid
           ORDER BY lastname, firstname",
            ['guestid' => $CFG->siteguest],
            0,
            500
        );
        $traineropts = [];
        foreach ($trainers as $t) {
            $traineropts[$t->id] = fullname($t);
        }
        $mform->addElement(
            'autocomplete',
            'trainerids',
            get_string('trainers', 'local_workshops'),
            $traineropts,
            ['multiple' => true, 'noselectionstring' => get_string('alltrainers', 'local_workshops')]
        );
        $mform->setType('trainerids', PARAM_INT);

        // Delivery Type.
        $deliveries = local_workshops_get_delivery_types();
        $deliveryopts = local_workshops_value_options('delivery', $deliveries);
        $mform->addElement('select', 'deliverytype', get_string('deliverytype', 'local_workshops'), $deliveryopts);
        $mform->setType('deliverytype', PARAM_TEXT);
        $mform->setDefault('deliverytype', 'Face-to-Face');

        // Status.
        $statuses = local_workshops_get_statuses();
        $statusopts = local_workshops_value_options('status', $statuses);
        $mform->addElement('select', 'status', get_string('status', 'local_workshops'), $statusopts);
        $mform->setType('status', PARAM_TEXT);
        $mform->setDefault('status', 'Draft');

        // Dates.
        $mform->addElement(
            'date_time_selector',
            'startdatetime',
            get_string('startdatetime', 'local_workshops'),
            ['optional' => true]
        );
        $mform->addElement('date_time_selector', 'enddatetime', get_string('enddatetime', 'local_workshops'), ['optional' => true]);

        // Webinar Connection Details section — hidden for Face-to-Face.
        $mform->addElement('header', 'webinarinfo', get_string('webinarinfo', 'local_workshops'));
        $mform->addElement('text', 'teamslink', get_string('teamslink', 'local_workshops'), ['size' => 80]);
        // Not PARAM_URL: it silently blanks anything it rejects (e.g. a stray space copied
        // from Teams). PARAM_TEXT keeps the value so validation() can normalise it and show
        // an error instead of saving an empty link.
        $mform->setType('teamslink', PARAM_TEXT);
        $mform->addElement('text', 'webinarplatform', get_string('webinarplatform', 'local_workshops'), ['size' => 60]);
        $mform->setType('webinarplatform', PARAM_TEXT);
        $mform->addElement('text', 'webinarmeetingid', get_string('webinarmeetingid', 'local_workshops'), ['size' => 40]);
        $mform->setType('webinarmeetingid', PARAM_TEXT);
        $mform->addElement('text', 'webinarpasscode', get_string('webinarpasscode', 'local_workshops'), ['size' => 40]);
        $mform->setType('webinarpasscode', PARAM_TEXT);
        $mform->addElement('static', 'webinarhelp', '', get_string('webinarhelp', 'local_workshops'));
        // Hide the entire Webinar section when Face-to-Face is selected.
        $mform->hideIf('webinarinfo', 'deliverytype', 'eq', 'Face-to-Face');
        $mform->hideIf('teamslink', 'deliverytype', 'eq', 'Face-to-Face');
        $mform->hideIf('webinarplatform', 'deliverytype', 'eq', 'Face-to-Face');
        $mform->hideIf('webinarmeetingid', 'deliverytype', 'eq', 'Face-to-Face');
        $mform->hideIf('webinarpasscode', 'deliverytype', 'eq', 'Face-to-Face');
        $mform->hideIf('webinarhelp', 'deliverytype', 'eq', 'Face-to-Face');

        // Additional sessions (2 and 3) for multi-day webinars — hidden for Face-to-Face.
        $mform->addElement('header', 'sessionsinfo', get_string('additionalsessions', 'local_workshops'));
        $mform->addElement('static', 'sessionshelp', '', get_string('additionalsessions_help', 'local_workshops'));
        $mform->hideIf('sessionsinfo', 'deliverytype', 'eq', 'Face-to-Face');
        for ($n = 2; $n <= LOCAL_WORKSHOPS_MAX_SESSIONS; $n++) {
            $a = $n;
            $mform->addElement('static', "s{$n}heading", '', html_writer::tag(
                'h5',
                get_string('sessionn', 'local_workshops', $a),
                ['class' => 'mt-3 mb-0']
            ));
            $mform->addElement(
                'date_time_selector',
                "s{$n}start",
                get_string('sessionstart', 'local_workshops'),
                ['optional' => true]
            );
            $mform->addElement('date_time_selector', "s{$n}end", get_string('sessionend', 'local_workshops'), ['optional' => true]);
            $mform->addElement('text', "s{$n}url", get_string('teamslink', 'local_workshops'), ['size' => 80]);
            $mform->setType("s{$n}url", PARAM_TEXT);
            $mform->addElement('text', "s{$n}platform", get_string('webinarplatform', 'local_workshops'), ['size' => 60]);
            $mform->setType("s{$n}platform", PARAM_TEXT);
            $mform->addElement('text', "s{$n}meetingid", get_string('webinarmeetingid', 'local_workshops'), ['size' => 40]);
            $mform->setType("s{$n}meetingid", PARAM_TEXT);
            $mform->addElement('text', "s{$n}passcode", get_string('webinarpasscode', 'local_workshops'), ['size' => 40]);
            $mform->setType("s{$n}passcode", PARAM_TEXT);
            foreach (['heading', 'start', 'end', 'url', 'platform', 'meetingid', 'passcode'] as $f) {
                $mform->hideIf("s{$n}{$f}", 'deliverytype', 'eq', 'Face-to-Face');
            }
        }
        if (!empty($this->_customdata['workshop']) && $this->_customdata['workshop']->deliverytype !== 'Face-to-Face') {
            // Open the section when the workshop already has extra sessions.
            global $DB;
            if ($DB->record_exists('local_workshops_sessions', ['workshopid' => $this->_customdata['workshop']->id])) {
                $mform->setExpanded('sessionsinfo', true);
            }
        }

        // Location & Logistics section — hidden for Webinar.
        $mform->addElement('header', 'locationinfo', get_string('locationinfo', 'local_workshops'));
        $mform->addElement('text', 'venue', get_string('venue', 'local_workshops'), ['size' => 60]);
        $mform->setType('venue', PARAM_TEXT);
        $mform->addElement('text', 'room', get_string('room', 'local_workshops'), ['size' => 40]);
        $mform->setType('room', PARAM_TEXT);
        $mform->addElement('textarea', 'address', get_string('address', 'local_workshops'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('address', PARAM_TEXT);
        // Hide the entire Location section for Webinar-only delivery.
        $mform->hideIf('locationinfo', 'deliverytype', 'eq', 'Webinar');
        $mform->hideIf('venue', 'deliverytype', 'eq', 'Webinar');
        $mform->hideIf('room', 'deliverytype', 'eq', 'Webinar');
        $mform->hideIf('address', 'deliverytype', 'eq', 'Webinar');

        // Catering.
        $mform->addElement('checkbox', 'cateringrequired', get_string('cateringrequired', 'local_workshops'));
        $mform->addElement(
            'textarea',
            'cateringnotes',
            get_string('cateringnotes', 'local_workshops'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('cateringnotes', PARAM_TEXT);
        $mform->disabledIf('cateringnotes', 'cateringrequired');

        // Customer.
        $mform->addElement('header', 'customerinfo', get_string('customerinfo', 'local_workshops'));
        $mform->addElement('text', 'customername', get_string('customername', 'local_workshops'), ['size' => 60]);
        $mform->setType('customername', PARAM_TEXT);
        $mform->addElement('text', 'customercontact', get_string('customercontact', 'local_workshops'), ['size' => 60]);
        $mform->setType('customercontact', PARAM_TEXT);

        // Capacity.
        $mform->addElement('text', 'capacity', get_string('capacity', 'local_workshops'), ['size' => 8]);
        $mform->setType('capacity', PARAM_INT);

        // Notes.
        $mform->addElement('header', 'otherinfo', get_string('otherinfo', 'local_workshops'));
        $mform->addElement(
            'textarea',
            'specialrequirements',
            get_string('specialrequirements', 'local_workshops'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('specialrequirements', PARAM_TEXT);
        $mform->addElement('textarea', 'notes', get_string('notes', 'local_workshops'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('notes', PARAM_TEXT);

        // Hidden id.
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $this->add_action_buttons(true, get_string('save', 'local_workshops'));
    }

    /**
     * Validation.
     *
     * @param \stdClass $data
     * @param mixed $files
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['workshopname'])) {
            $errors['workshopname'] = get_string('required');
        }
        if (local_workshops_normalise_meeting_url((string)($data['teamslink'] ?? '')) === null) {
            $errors['teamslink'] = get_string('invalidmeetingurl', 'local_workshops');
        }
        if (!empty($data['startdatetime']) && !empty($data['enddatetime']) && $data['enddatetime'] < $data['startdatetime']) {
            $errors['enddatetime'] = get_string('endbeforestart', 'local_workshops');
        }
        if (($data['deliverytype'] ?? '') !== 'Face-to-Face') {
            $anyextra = false;
            $prevstart = (int)($data['startdatetime'] ?? 0);
            for ($n = 2; $n <= LOCAL_WORKSHOPS_MAX_SESSIONS; $n++) {
                $start = (int)($data["s{$n}start"] ?? 0);
                $end   = (int)($data["s{$n}end"] ?? 0);
                $other = trim(($data["s{$n}url"] ?? '') . ($data["s{$n}platform"] ?? '')
                    . ($data["s{$n}meetingid"] ?? '') . ($data["s{$n}passcode"] ?? ''));
                if (!$start && ($end || $other !== '')) {
                    $errors["s{$n}start"] = get_string('sessionneedsstart', 'local_workshops');
                }
                if ($start && $end && $end < $start) {
                    $errors["s{$n}end"] = get_string('endbeforestart', 'local_workshops');
                }
                if ($start && $prevstart && $start <= $prevstart) {
                    $errors["s{$n}start"] = get_string('sessionorder', 'local_workshops');
                }
                if (local_workshops_normalise_meeting_url((string)($data["s{$n}url"] ?? '')) === null) {
                    $errors["s{$n}url"] = get_string('invalidmeetingurl', 'local_workshops');
                }
                if ($start) {
                    $anyextra = true;
                    $prevstart = $start;
                }
            }
            if ($anyextra && empty($data['startdatetime'])) {
                $errors['startdatetime'] = get_string('session1needsstart', 'local_workshops');
            }
        }
        return $errors;
    }
}

$mform = new local_workshops_edit_form(null, ['workshop' => $workshop]);

// Set existing data.
if ($workshop) {
    $formdata = (array)$workshop;
    // Load trainer IDs from junction table.
    $formdata['trainerids'] = $DB->get_fieldset_select(
        'local_workshops_trainers',
        'userid',
        'workshopid = :wid',
        ['wid' => $workshop->id]
    );
    foreach ($DB->get_records('local_workshops_sessions', ['workshopid' => $workshop->id]) as $sess) {
        $n = (int)$sess->sessionno;
        $formdata["s{$n}start"]     = (int)$sess->startdatetime;
        $formdata["s{$n}end"]       = (int)$sess->enddatetime;
        $formdata["s{$n}url"]       = $sess->meetingurl;
        $formdata["s{$n}platform"]  = $sess->platform;
        $formdata["s{$n}meetingid"] = $sess->meetingid;
        $formdata["s{$n}passcode"]  = $sess->passcode;
    }
    $mform->set_data($formdata);
}

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/workshops/manage.php'));
} else if ($data = $mform->get_data()) {
    $now = time();
    $isnew = empty($data->id);

    // Fields in hidden or disabled form sections are not submitted (for example the webinar
    // fields of a Face-to-Face workshop, or catering notes when catering is off), so every
    // optional field is read with a default: the value already saved, or empty.
    $text = function (string $field) use ($data, $workshop): string {
        return trim((string)($data->{$field} ?? ($workshop->{$field} ?? '')));
    };
    $record = new stdClass();
    $record->workshopname       = $data->workshopname;
    $record->program            = $text('program');
    $record->courseid           = !empty($data->courseid) ? (int)$data->courseid : null;
    $record->status             = $data->status;
    $record->deliverytype       = $data->deliverytype;
    $record->startdatetime      = !empty($data->startdatetime) ? $data->startdatetime : null;
    $record->enddatetime        = !empty($data->enddatetime) ? $data->enddatetime : null;
    $record->venue              = $text('venue');
    $record->room               = $text('room');
    $record->address            = $text('address');
    $record->teamslink          = (string)local_workshops_normalise_meeting_url($text('teamslink'));
    $record->webinarplatform    = $text('webinarplatform');
    $record->webinarmeetingid   = $text('webinarmeetingid');
    $record->webinarpasscode    = $text('webinarpasscode');
    $record->cateringrequired   = !empty($data->cateringrequired) ? 1 : 0;
    $record->cateringnotes      = $text('cateringnotes');
    $record->customername       = $text('customername');
    $record->customercontact    = $text('customercontact');
    $record->specialrequirements = $text('specialrequirements');
    $record->notes              = $text('notes');
    $record->capacity           = !empty($data->capacity) ? (int)$data->capacity : null;
    $record->timemodified       = $now;

    if ($isnew) {
        $record->workshopcode  = local_workshops_generate_code();
        $record->timecreated   = $now;
        $record->id = $DB->insert_record('local_workshops', $record);
        local_workshops_create_default_tasks($record->id);
    } else {
        $record->id = $data->id;
        $DB->update_record('local_workshops', $record);
    }

    // Save sessions 2 and 3 (kept, but ignored, if the workshop is switched to Face-to-Face).
    for ($n = 2; $n <= LOCAL_WORKSHOPS_MAX_SESSIONS; $n++) {
        $existing = $DB->get_record('local_workshops_sessions', ['workshopid' => $record->id, 'sessionno' => $n]);
        $start = !empty($data->{"s{$n}start"}) ? (int)$data->{"s{$n}start"} : 0;
        if (!$start) {
            if ($existing && $data->deliverytype !== 'Face-to-Face') {
                $DB->delete_records('local_workshops_sessions', ['id' => $existing->id]);
            }
            continue;
        }
        $srec = (object)[
            'workshopid'    => $record->id,
            'sessionno'     => $n,
            'startdatetime' => $start,
            'enddatetime'   => !empty($data->{"s{$n}end"}) ? (int)$data->{"s{$n}end"} : null,
            'meetingurl'    => (string)local_workshops_normalise_meeting_url($text("s{$n}url")),
            'platform'      => $text("s{$n}platform"),
            'meetingid'     => $text("s{$n}meetingid"),
            'passcode'      => $text("s{$n}passcode"),
            'timemodified'  => $now,
        ];
        if ($existing) {
            $srec->id = $existing->id;
            $DB->update_record('local_workshops_sessions', $srec);
        } else {
            $DB->insert_record('local_workshops_sessions', $srec);
        }
    }

    // Save trainers to junction table.
    $DB->delete_records('local_workshops_trainers', ['workshopid' => $record->id]);
    if (!empty($data->trainerids)) {
        foreach ((array)$data->trainerids as $tid) {
            $tid = (int)$tid;
            if ($tid > 0) {
                $DB->insert_record('local_workshops_trainers', ['workshopid' => $record->id, 'userid' => $tid]);
            }
        }
    }

    redirect(
        new moodle_url('/local/workshops/view.php', ['id' => $record->id]),
        get_string('workshopsaved', 'local_workshops'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Admin_externalpage_setup() anchored this page in the admin tree (the 'Manage' node in
// edit mode, the 'Create' node in create mode) and set the 'admin' layout. Override
// URL/title/heading so an EDIT (id present) reads correctly.
$PAGE->set_url('/local/workshops/edit.php', $id ? ['id' => $id] : []);
$PAGE->set_title($id ? get_string('editworkshop', 'local_workshops') : get_string('createworkshop', 'local_workshops'));
$PAGE->set_heading($id ? get_string('editworkshop', 'local_workshops') : get_string('createworkshop', 'local_workshops'));
$PAGE->requires->js_call_amd('local_workshops/editform', 'init');
echo $OUTPUT->header();
echo html_writer::start_div('lw-container');
echo html_writer::start_div('lw-form-page');
$mform->display();
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
