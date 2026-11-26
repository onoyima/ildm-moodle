<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('costs');
$url = new moodle_url('/local/ildm/costs.php');
helper::setup_page(get_string('costs', 'local_ildm'), $url, 'local/ildm:manage');

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $GLOBALS['DB']->get_record('ildm_budget', ['id' => $edit], '*', MUST_EXIST) : null;
$form = new \local_ildm\form\cost_form();
if ($existing) {
    $form->set_data($existing);
}
if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $category = trim($data->category);
    $year = trim($data->financialyear);
    $record = (object)[
        'category' => $category,
        'financialyear' => $year,
        'budget' => (float)$data->budget,
        'spent' => (float)$data->spent,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'timemodified' => time(),
        'usermodified' => $GLOBALS['USER']->id,
    ];
    $duplicate = $GLOBALS['DB']->get_record('ildm_budget', ['category' => $category, 'financialyear' => $year]);
    if ($duplicate && (!$existing || $duplicate->id != $existing->id)) {
        $record->id = $duplicate->id;
        $GLOBALS['DB']->update_record('ildm_budget', $record);
    } else if ($existing) {
        $record->id = $existing->id;
        $GLOBALS['DB']->update_record('ildm_budget', $record);
    } else {
        $GLOBALS['DB']->insert_record('ildm_budget', $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
$rows = $GLOBALS['DB']->get_records('ildm_budget', null, 'financialyear DESC, category');
$totalbudget = 0;
$totalspent = 0;
echo '<table class="table table-striped"><thead><tr>';
echo '<th>' . s(get_string('category', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('financialyear', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('budget', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('spent', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('remaining', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
echo '</tr></thead><tbody>';
foreach ($rows as $row) {
    $totalbudget += $row->budget;
    $totalspent += $row->spent;
    echo '<tr>';
    echo '<td>' . s($row->category) . '</td>';
    echo '<td>' . s($row->financialyear) . '</td>';
    echo '<td>' . s(helper::format_money($row->budget)) . '</td>';
    echo '<td>' . s(helper::format_money($row->spent)) . '</td>';
    echo '<td>' . s(helper::format_money($row->budget - $row->spent)) . '</td>';
    echo '<td><a href="' . s((new moodle_url($url, ['edit' => $row->id]))->out()) . '">' .
        s(get_string('editcost', 'local_ildm')) . '</a></td>';
    echo '</tr>';
}
echo '</tbody><tfoot><tr>';
echo '<th colspan="2">' . s(get_string('totalbudget', 'local_ildm')) . '</th>';
echo '<th>' . s(helper::format_money($totalbudget)) . '</th>';
echo '<th>' . s(helper::format_money($totalspent)) . '</th>';
echo '<th>' . s(helper::format_money($totalbudget - $totalspent)) . '</th>';
echo '<th></th></tr></tfoot></table>';
$form->display();
\local_ildm\ui::footer();
