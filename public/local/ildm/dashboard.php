<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('dashboard');
$url = new moodle_url('/local/ildm/dashboard.php');
helper::setup_page(get_string('dashboard', 'local_ildm'), $url, 'local/ildm:view');

$DB = $GLOBALS['DB'];
// Budget and cost figures are for L&D managers only.
$canmanage = has_capability('local/ildm:manage', context_system::instance());
$nominations = $DB->count_records('ildm_nomination');
$pending = $DB->count_records('ildm_nomination', ['status' => 'pending']);
$approved = $DB->count_records('ildm_nomination', ['status' => 'approved']);
$rejected = $DB->count_records('ildm_nomination', ['status' => 'rejected']);
$nominationcost = (float)$DB->get_field_sql('SELECT COALESCE(SUM(estimatedcost),0) FROM {ildm_nomination}');
$budget = (float)$DB->get_field_sql('SELECT COALESCE(SUM(budget),0) FROM {ildm_budget}');
$spent = (float)$DB->get_field_sql('SELECT COALESCE(SUM(spent),0) FROM {ildm_budget}');
$venues = $DB->count_records('ildm_venue', ['enabled' => 1]);
$checkins = $DB->count_records('ildm_checkin');
$verified = $DB->count_records('ildm_checkin', ['status' => 'verified']);
$faces = $DB->count_records('ildm_checkin', ['facestatus' => 'verified']);

$cards = [
    [get_string('nomination', 'local_ildm'), $nominations, get_string('pendingnominations', 'local_ildm'), $pending],
    [get_string('approvednominations', 'local_ildm'), $approved, get_string('rejectednominations', 'local_ildm'), $rejected],
    [get_string('venuescount', 'local_ildm'), $venues, get_string('checkins', 'local_ildm'), $checkins],
    [get_string('verified', 'local_ildm'), $verified, get_string('geospatialfacial', 'local_ildm'), $faces],
];
if ($canmanage) {
    array_splice($cards, 2, 0, [
        [get_string('totalnominationcost', 'local_ildm'), helper::format_money($nominationcost),
            get_string('totalbudget', 'local_ildm'), helper::format_money($budget)],
        [get_string('totalspent', 'local_ildm'), helper::format_money($spent),
            get_string('remaining', 'local_ildm'), helper::format_money($budget - $spent)],
    ]);
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('dashboarddesc', 'local_ildm')) . '</p>';
echo '<div class="ildm-tile-grid">';
foreach ($cards as $card) {
    echo '<div class="ildm-tile">';
    echo '<h5 class="ildm-tile-title mb-0">' . s($card[0]) . '</h5>';
    echo '<p class="ildm-tile-desc display-6">' . s($card[1]) . '</p>';
    echo '<small class="ildm-tile-desc">' . s($card[2]) . ': ' . s($card[3]) . '</small>';
    echo '</div>';
}
echo '</div>';

$percent = $nominations ? round(($approved / $nominations) * 100, 1) : 0;
$attendance = $checkins ? round(($verified / $checkins) * 100, 1) : 0;
echo '<h3>' . s(get_string('reporting', 'local_ildm')) . '</h3>';
echo '<p>' . s(get_string('approvednominations', 'local_ildm')) . ': ' . s($percent) . '%</p>';
echo '<div class="progress mb-3"><div class="progress-bar bg-success" style="width:' . $percent . '%"></div></div>';
echo '<p>' . s(get_string('verified', 'local_ildm')) . ': ' . s($attendance) . '%</p>';
echo '<div class="progress mb-3"><div class="progress-bar bg-primary" style="width:' . $attendance . '%"></div></div>';

$rows = !$canmanage ? [] : $DB->get_records_sql('SELECT category, financialyear, SUM(budget) AS budget, SUM(spent) AS spent
    FROM {ildm_budget} GROUP BY category, financialyear ORDER BY financialyear DESC, category');
if ($rows) {
    echo '<h3>' . s(get_string('budget', 'local_ildm')) . '</h3>';
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('category', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('financialyear', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('budget', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('spent', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('budgetused', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $used = $row->budget > 0 ? round(($row->spent / $row->budget) * 100, 1) : 0;
        echo '<tr>';
        echo '<td>' . s($row->category) . '</td>';
        echo '<td>' . s($row->financialyear) . '</td>';
        echo '<td>' . s(helper::format_money($row->budget)) . '</td>';
        echo '<td>' . s(helper::format_money($row->spent)) . '</td>';
        echo '<td>' . s($used) . '%</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
