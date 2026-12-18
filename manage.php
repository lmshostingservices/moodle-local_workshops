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
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/workshops/lib.php');

// CRITICAL: this page is an admin_externalpage node ('local_workshops_manage', registered
// in settings.php) and renders with the 'admin' page layout. It MUST anchor itself in the
// admin tree via admin_externalpage_setup(). Calling set_pagelayout('admin') WITHOUT this
// leaves the page unlocated in the admin tree, which makes Moodle collapse BOTH the primary
// and secondary navigation. admin_externalpage_setup() also performs require_login() and
// enforces the node capability (local/workshops:view).
admin_externalpage_setup('local_workshops_manage');

$context = context_system::instance();

// Filters.
$filterprogram  = optional_param('filterprogram', '', PARAM_TEXT);
$filtertrainer  = optional_param('filtertrainer', 0, PARAM_INT);
$filterstatus   = optional_param('filterstatus', '', PARAM_TEXT);
$filterdatefrom = optional_param('filterdatefrom', '', PARAM_TEXT);
$filterdateto   = optional_param('filterdateto', '', PARAM_TEXT);
$filterdelivery = optional_param('filterdelivery', '', PARAM_TEXT);
$filtercustomer = optional_param('filtercustomer', '', PARAM_TEXT);
$filtersearch   = optional_param('filtersearch', '', PARAM_TEXT);
$page           = optional_param('page', 0, PARAM_INT);
$perpage        = 25;

// Admin_externalpage_setup() already set the context, URL, title, heading and the 'admin'
// page layout from the registered node — only the page-specific assets remain.
$PAGE->requires->js_call_amd('local_workshops/workshops', 'init');

// Can create?
$cancreate = has_capability('local/workshops:create', $context);

// Build query.
$params = [];
$where = ['1=1'];

if ($filterprogram !== '') {
    $where[] = 'w.program = :program';
    $params['program'] = $filterprogram;
}
if ($filtertrainer > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM {local_workshops_trainers} wt WHERE wt.workshopid = w.id AND wt.userid = :trainerid)';
    $params['trainerid'] = $filtertrainer;
}
if ($filterstatus !== '') {
    $where[] = 'w.status = :status';
    $params['status'] = $filterstatus;
}
if ($filterdatefrom !== '') {
    $ts = strtotime($filterdatefrom);
    if ($ts) {
        $where[] = 'w.startdatetime >= :datefrom';
        $params['datefrom'] = $ts;
    }
}
if ($filterdateto !== '') {
    $ts = strtotime($filterdateto . ' 23:59:59');
    if ($ts) {
        $where[] = 'w.startdatetime <= :dateto';
        $params['dateto'] = $ts;
    }
}
if ($filterdelivery !== '') {
    $where[] = 'w.deliverytype = :deliverytype';
    $params['deliverytype'] = $filterdelivery;
}
if ($filtercustomer !== '') {
    $where[] = $DB->sql_like('w.customername', ':customer', false);
    $params['customer'] = '%' . $DB->sql_like_escape($filtercustomer) . '%';
}
if ($filtersearch !== '') {
    $where[] = '(' . $DB->sql_like('w.workshopname', ':s1', false) . ' OR ' . $DB->sql_like('w.workshopcode', ':s2', false)
        . ' OR ' . $DB->sql_like('w.customername', ':s3', false) . ')';
    $esc = '%' . $DB->sql_like_escape($filtersearch) . '%';
    $params['s1'] = $esc;
    $params['s2'] = $esc;
    $params['s3'] = $esc;
}

$wheresql = implode(' AND ', $where);

$total = $DB->count_records_sql(
    "SELECT COUNT(*) FROM {local_workshops} w WHERE $wheresql",
    $params
);

$workshops = $DB->get_records_sql(
    "SELECT w.*, c.fullname AS coursefullname
     FROM {local_workshops} w
     LEFT JOIN {course} c ON c.id = w.courseid
     WHERE $wheresql
     ORDER BY w.startdatetime DESC, w.id DESC",
    $params,
    $page * $perpage,
    $perpage
);

// Get trainers for filter dropdown (all users assigned to any workshop).
$namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$trainerrows = $DB->get_records_sql(
    "SELECT DISTINCT u.id, $namefields
     FROM {local_workshops_trainers} wt
     JOIN {user} u ON u.id = wt.userid
     ORDER BY u.lastname, u.firstname"
);

// Get participant counts and trainer names per workshop in bulk queries.
$workshopids = array_keys($workshops);
$participantcounts = [];
$workshoptrainers  = [];
if (!empty($workshopids)) {
    [$insql, $inparams] = $DB->get_in_or_equal($workshopids, SQL_PARAMS_NAMED, 'wid');

    $rows = $DB->get_records_sql(
        "SELECT workshopid, COUNT(*) AS cnt FROM {local_workshops_participants} WHERE workshopid $insql GROUP BY workshopid",
        $inparams
    );
    foreach ($rows as $r) {
        $participantcounts[$r->workshopid] = $r->cnt;
    }

    [$tinsql, $tinparams] = $DB->get_in_or_equal($workshopids, SQL_PARAMS_NAMED, 'tw');
    $trainerrowsall = $DB->get_records_sql(
        "SELECT wt.id, wt.workshopid, $namefields
         FROM {local_workshops_trainers} wt
         JOIN {user} u ON u.id = wt.userid
         WHERE wt.workshopid $tinsql
         ORDER BY u.lastname, u.firstname",
        $tinparams
    );
    foreach ($trainerrowsall as $tr) {
        $workshoptrainers[$tr->workshopid][] = fullname($tr);
    }
}

$programs   = local_workshops_get_programs();
$statuses   = local_workshops_get_statuses();
$deliveries = local_workshops_get_delivery_types();

// Current filter URL params for pagination links.
$filterparams = [
    'filterprogram'  => $filterprogram,
    'filtertrainer'  => $filtertrainer,
    'filterstatus'   => $filterstatus,
    'filterdatefrom' => $filterdatefrom,
    'filterdateto'   => $filterdateto,
    'filterdelivery' => $filterdelivery,
    'filtercustomer' => $filtercustomer,
    'filtersearch'   => $filtersearch,
];
$canedit = has_capability('local/workshops:edit', $context);
$candelete = has_capability('local/workshops:delete', $context);
$rows = [];
foreach ($workshops as $w) {
    $rows[] = [
        'code' => $w->workshopcode,
        'name' => format_string($w->workshopname),
        'viewurl' => (new moodle_url('/local/workshops/view.php', ['id' => $w->id]))->out(false),
        'editurl' => $canedit ? (new moodle_url('/local/workshops/edit.php', ['id' => $w->id]))->out(false) : '',
        'deleteurl' => $candelete
            ? (new moodle_url('/local/workshops/edit.php', ['id' => $w->id, 'delete' => 1, 'sesskey' => sesskey()]))->out(false)
            : '',
        'program' => (string)$w->program,
        'course' => $w->coursefullname ? format_string($w->coursefullname) : '',
        'courseshort' => $w->coursefullname ? shorten_text(format_string($w->coursefullname), 30) : '',
        'trainers' => !empty($workshoptrainers[$w->id]) ? implode(', ', $workshoptrainers[$w->id]) : '',
        'date' => $w->startdatetime ? userdate($w->startdatetime, get_string('strftimedate', 'langconfig')) : '',
        'statusbadge' => local_workshops_badge('status', (string)$w->status),
        'deliverybadge' => local_workshops_badge('delivery', (string)$w->deliverytype),
        'count' => (int)($participantcounts[$w->id] ?? 0),
    ];
}
$traineroptions = [0 => get_string('alltrainers', 'local_workshops')];
foreach ($trainerrows as $tr) {
    $traineroptions[$tr->id] = fullname($tr);
}

$templatedata = [
    'createurl' => $cancreate ? (new moodle_url('/local/workshops/edit.php'))->out(false) : '',
    'settingsurl' => is_siteadmin()
        ? (new moodle_url('/admin/settings.php', ['section' => 'local_workshops_settings']))->out(false) : '',
    'actionurl' => (new moodle_url('/local/workshops/manage.php'))->out(false),
    'filtersearch' => $filtersearch,
    'filtercustomer' => $filtercustomer,
    'filterdatefrom' => $filterdatefrom,
    'filterdateto' => $filterdateto,
    'programoptions' => local_workshops_template_options(
        ['' => get_string('allprograms', 'local_workshops')] + array_combine($programs, $programs),
        $filterprogram
    ),
    'statusoptions' => local_workshops_template_options(
        ['' => get_string('allstatuses', 'local_workshops')] + local_workshops_value_options('status', $statuses),
        $filterstatus
    ),
    'deliveryoptions' => local_workshops_template_options(
        ['' => get_string('alldeliverytypes', 'local_workshops')] + local_workshops_value_options('delivery', $deliveries),
        $filterdelivery
    ),
    'traineroptions' => local_workshops_template_options($traineroptions, (string)$filtertrainer),
    'resultcount' => get_string('workshopsfound', 'local_workshops', $total),
    'hasworkshops' => !empty($rows),
    'workshops' => $rows,
    'confirmdelete' => get_string('confirmdeleteworkshop', 'local_workshops'),
    'pagingbar' => $total > $perpage
        ? $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/local/workshops/manage.php', $filterparams))
        : '',
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_workshops/manage', $templatedata);
echo $OUTPUT->footer();
