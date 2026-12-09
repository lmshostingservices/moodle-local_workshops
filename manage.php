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

echo $OUTPUT->header();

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
$trainerrows = $DB->get_records_sql(
    "SELECT DISTINCT u.id, u.firstname, u.lastname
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
        "SELECT wt.workshopid, u.firstname, u.lastname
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
echo '<div class="lw-container">' . "\n";
echo '<!-- Page header -->' . "\n";
echo '<div class="lw-page-header">' . "\n";
echo '    <h2>';

echo get_string('manageworkshops', 'local_workshops');
echo '</h2>' . "\n";
echo '    <div class="lw-page-header-actions">' . "\n";

if ($cancreate) {
    echo '        <a href="';

    echo (new moodle_url('/local/workshops/edit.php'))->out();
    echo '" class="btn btn-primary">' . "\n";
    echo '            + ';

    echo get_string('createworkshop', 'local_workshops');
    echo '        </a>' . "\n";
}

if (is_siteadmin()) {
    echo '        <a href="';

    echo (new moodle_url('/admin/settings.php', ['section' => 'local_workshops_settings']))->out();
    echo '"' . "\n";
    echo '           class="btn btn-outline-secondary lw-settings-btn" title="';

    echo get_string('settings', 'local_workshops');
    echo '">' . "\n";
    echo '            &#9881; ';

    echo get_string('settings', 'local_workshops');
    echo '        </a>' . "\n";
}
echo '    </div>' . "\n";
echo '</div>' . "\n";
echo '<!-- Filters -->' . "\n";
echo '<div class="lw-filters card">' . "\n";
echo '    <form method="get" action="';

echo (new moodle_url('/local/workshops/manage.php'))->out(false);
echo '" id="lw-filter-form">' . "\n";
echo '    <div class="lw-filter-grid">' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filtersearch">';

echo get_string('filtersearch', 'local_workshops');
echo '</label>' . "\n";
echo '            <input type="text" id="filtersearch" name="filtersearch" class="form-control"' . "\n";
echo '                   placeholder="Name, code, customer..." value="';

echo s($filtersearch);
echo '">' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filterprogram">';

echo get_string('filterprogram', 'local_workshops');
echo '</label>' . "\n";
echo '            <select id="filterprogram" name="filterprogram" class="form-control">' . "\n";
echo '                <option value="">';

echo get_string('allprograms', 'local_workshops');
echo '</option>' . "\n";

foreach ($programs as $prog) {
    echo '                <option value="';

    echo s($prog);
    echo '" ';

    echo $filterprogram === $prog ? 'selected' : '';
    echo '>' . "\n";

    echo s($prog);
    echo '                </option>' . "\n";
}
echo '            </select>' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filterstatus">';

echo get_string('filterstatus', 'local_workshops');
echo '</label>' . "\n";
echo '            <select id="filterstatus" name="filterstatus" class="form-control">' . "\n";
echo '                <option value="">';

echo get_string('allstatuses', 'local_workshops');
echo '</option>' . "\n";

foreach ($statuses as $st) {
    echo '                <option value="';

    echo s($st);
    echo '" ';

    echo $filterstatus === $st ? 'selected' : '';
    echo '>' . "\n";

    echo s($st);
    echo '                </option>' . "\n";
}
echo '            </select>' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filterdelivery">';

echo get_string('filterdelivery', 'local_workshops');
echo '</label>' . "\n";
echo '            <select id="filterdelivery" name="filterdelivery" class="form-control">' . "\n";
echo '                <option value="">';

echo get_string('alldeliverytypes', 'local_workshops');
echo '</option>' . "\n";

foreach ($deliveries as $dt) {
    echo '                <option value="';

    echo s($dt);
    echo '" ';

    echo $filterdelivery === $dt ? 'selected' : '';
    echo '>' . "\n";

    echo s($dt);
    echo '                </option>' . "\n";
}
echo '            </select>' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filtertrainer">';

echo get_string('filtertrainer', 'local_workshops');
echo '</label>' . "\n";
echo '            <select id="filtertrainer" name="filtertrainer" class="form-control">' . "\n";
echo '                <option value="0">';

echo get_string('alltrainers', 'local_workshops');
echo '</option>' . "\n";

foreach ($trainerrows as $tr) {
    echo '                <option value="';

    echo $tr->id;
    echo '" ';

    echo $filtertrainer == $tr->id ? 'selected' : '';
    echo '>' . "\n";

    echo s(fullname($tr));
    echo '                </option>' . "\n";
}
echo '            </select>' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filterdatefrom">';

echo get_string('filterdatefrom', 'local_workshops');
echo '</label>' . "\n";
echo '            <input type="date" id="filterdatefrom" name="filterdatefrom" class="form-control"' . "\n";
echo '                   value="';

echo s($filterdatefrom);
echo '">' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filterdateto">';

echo get_string('filterdateto', 'local_workshops');
echo '</label>' . "\n";
echo '            <input type="date" id="filterdateto" name="filterdateto" class="form-control"' . "\n";
echo '                   value="';

echo s($filterdateto);
echo '">' . "\n";
echo '        </div>' . "\n";
echo '        <div class="lw-filter-field">' . "\n";
echo '            <label for="filtercustomer">';

echo get_string('filtercustomer', 'local_workshops');
echo '</label>' . "\n";
echo '            <input type="text" id="filtercustomer" name="filtercustomer" class="form-control"' . "\n";
echo '                   placeholder="Customer name..." value="';

echo s($filtercustomer);
echo '">' . "\n";
echo '        </div>' . "\n";
echo '    </div>' . "\n";
echo '    <div class="lw-filter-actions">' . "\n";
echo '        <button type="submit" class="btn btn-primary btn-sm">' . "\n";

echo get_string('applyfilters', 'local_workshops');
echo '        </button>' . "\n";
echo '        <a href="';

echo (new moodle_url('/local/workshops/manage.php'))->out();
echo '" class="btn btn-secondary btn-sm">' . "\n";

echo get_string('clearfilters', 'local_workshops');
echo '        </a>' . "\n";
echo '    </div>' . "\n";
echo '    </form>' . "\n";
echo '</div>' . "\n";
echo '<!-- Results count -->' . "\n";
echo '<p class="lw-results-count">' . "\n";

echo $total;
echo ' workshop';

echo $total !== 1 ? 's' : '';
echo ' found' . "\n";
echo '</p>' . "\n";
echo '<!-- Table -->' . "\n";

if (empty($workshops)) {
    echo '<div class="lw-empty">' . "\n";
    echo '    <p>';

    echo get_string(
        'noworkshops',
        'local_workshops',
        $cancreate ? '<a href="' . (new moodle_url('/local/workshops/edit.php'))->out() . '">'
            . get_string('createfirst', 'local_workshops') . '</a>' : ''
    );
    echo '</p>' . "\n";
    echo '</div>' . "\n";
} else {
    echo '<div class="lw-table-wrap">' . "\n";
    echo '<table class="lw-table table table-hover">' . "\n";
    echo '    <thead>' . "\n";
    echo '        <tr>' . "\n";
    echo '            <th>';

    echo get_string('workshopcode', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('workshopname', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('program', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('linkedcourse', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('trainer', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('date', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('status', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('deliverytype', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('participantcount', 'local_workshops');
    echo '</th>' . "\n";
    echo '            <th>';

    echo get_string('actions', 'local_workshops');
    echo '</th>' . "\n";
    echo '        </tr>' . "\n";
    echo '    </thead>' . "\n";
    echo '    <tbody>' . "\n";

    foreach ($workshops as $w) {
        $cnt   = isset($participantcounts[$w->id]) ? $participantcounts[$w->id] : 0;
        $start = $w->startdatetime ? userdate($w->startdatetime, '%d %b %Y') : '—';
        $trainer = !empty($workshoptrainers[$w->id])
            ? htmlspecialchars(implode(', ', $workshoptrainers[$w->id]))
            : '—';
        $canedit = has_capability('local/workshops:edit', $context);
        $candel  = has_capability('local/workshops:delete', $context);
        echo '        <tr>' . "\n";
        echo '            <td><span class="lw-code">';

        echo s($w->workshopcode);
        echo '</span></td>' . "\n";
        echo '            <td>' . "\n";
        echo '                <a href="';

        echo (new moodle_url('/local/workshops/view.php', ['id' => $w->id]))->out();
        echo '">' . "\n";

        echo s($w->workshopname);
        echo '                </a>' . "\n";
        echo '            </td>' . "\n";
        echo '            <td>';

        echo $w->program ? s($w->program) : '—';
        echo '</td>' . "\n";
        echo '            <td>';

        echo $w->coursefullname ? '<span title="' . s($w->coursefullname) . '">' . s(shorten_text($w->coursefullname, 30))
            . '</span>' : '—';
        echo '</td>' . "\n";
        echo '            <td>';

        echo $trainer;
        echo '</td>' . "\n";
        echo '            <td>';

        echo $start;
        echo '</td>' . "\n";
        echo '            <td>';

        echo local_workshops_status_badge($w->status);
        echo '</td>' . "\n";
        echo '            <td>';

        echo local_workshops_delivery_badge($w->deliverytype);
        echo '</td>' . "\n";
        echo '            <td><span class="badge badge-secondary">';

        echo $cnt;
        echo '</span></td>' . "\n";
        echo '            <td class="lw-actions">' . "\n";
        echo '                <a href="';

        echo (new moodle_url('/local/workshops/view.php', ['id' => $w->id]))->out();
        echo '"' . "\n";
        echo '                   class="btn btn-xs btn-outline-secondary" title="View">View</a>' . "\n";

        if ($canedit) {
            echo '                <a href="';

            echo (new moodle_url('/local/workshops/edit.php', ['id' => $w->id]))->out();
            echo '"' . "\n";
            echo '                   class="btn btn-xs btn-outline-primary" title="Edit">Edit</a>' . "\n";
        }

        if ($candel) {
            echo '                <a href="';

            echo (new moodle_url('/local/workshops/edit.php', ['id' => $w->id, 'delete' => 1, 'sesskey' => sesskey()]))->out();
            echo '"' . "\n";
            echo '                   class="btn btn-xs btn-outline-danger lw-confirm-delete" title="Delete"' . "\n";
            echo '                   data-confirm="';

            echo s(get_string('confirmdeleteworkshop', 'local_workshops'));
            echo '">Delete</a>' . "\n";
        }
        echo '            </td>' . "\n";
        echo '        </tr>' . "\n";
    }
    echo '    </tbody>' . "\n";
    echo '</table>' . "\n";
    echo '</div>' . "\n";

    // Pagination.
    if ($total > $perpage) {
        $purl = new moodle_url('/local/workshops/manage.php', $filterparams);
        echo $OUTPUT->paging_bar($total, $page, $perpage, $purl);
    }
}
echo '</div>' . "\n";

echo $OUTPUT->footer();
