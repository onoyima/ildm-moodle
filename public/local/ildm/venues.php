<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('checkin');
$url = new moodle_url('/local/ildm/venues.php');
helper::setup_page(get_string('venues', 'local_ildm'), $url, 'local/ildm:manage');

$edit = optional_param('edit', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
if ($delete) {
    require_sesskey();
    $GLOBALS['DB']->delete_records('ildm_venue', ['id' => $delete]);
    redirect($url, get_string('saved', 'local_ildm'));
}

$existing = $edit ? $GLOBALS['DB']->get_record('ildm_venue', ['id' => $edit], '*', MUST_EXIST) : null;
$form = new \local_ildm\form\venue_form();
if ($existing) {
    $form->set_data($existing);
}
if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $record = (object)[
        'name' => $data->name,
        'latitude' => (float)$data->latitude,
        'longitude' => (float)$data->longitude,
        'radius' => (int)$data->radius,
        'enabled' => empty($data->enabled) ? 0 : 1,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'usermodified' => $GLOBALS['USER']->id,
    ];
    if ($existing) {
        $record->id = $existing->id;
        $GLOBALS['DB']->update_record('ildm_venue', $record);
    } else {
        $GLOBALS['DB']->insert_record('ildm_venue', $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('venuesdesc', 'local_ildm')) . '</p>';
$venues = $GLOBALS['DB']->get_records('ildm_venue', null, 'name');
echo '<table class="table table-striped"><thead><tr>';
echo '<th>' . s(get_string('venue', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('latitude', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('longitude', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('venueradius', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
echo '</tr></thead><tbody>';
foreach ($venues as $venue) {
    echo '<tr>';
    echo '<td>' . s($venue->name) . '</td>';
    echo '<td>' . s($venue->latitude) . '</td>';
    echo '<td>' . s($venue->longitude) . '</td>';
    echo '<td>' . s($venue->radius) . '</td>';
    echo '<td><a href="' . s((new moodle_url($url, ['edit' => $venue->id]))->out()) . '">' .
        s(get_string('editvenue', 'local_ildm')) . '</a> | ';
    echo '<a href="' . s((new moodle_url($url, ['delete' => $venue->id, 'sesskey' => sesskey()]))->out()) . '">' .
        s(get_string('delete', 'core')) . '</a></td>';
    echo '</tr>';
}
echo '</tbody></table>';
$form->display();
\local_ildm\ui::footer();
