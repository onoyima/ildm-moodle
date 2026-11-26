<?php
require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/calendar/lib.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/sessions.php');
helper::setup_page(get_string('sessions', 'local_ildm'), $url, 'local/ildm:manage');
$context = context_system::instance();

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $session = $DB->get_record('ildm_session', ['id' => $delete], '*', MUST_EXIST);
    if ($session->eventid) {
        $event = calendar_event::load($session->eventid);
        if ($event) {
            $event->delete();
        }
    }
    $DB->delete_records('ildm_session', ['id' => $delete]);
    redirect($url, get_string('deleted'));
}

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $DB->get_record('ildm_session', ['id' => $edit], '*', MUST_EXIST) : null;
$form = new \local_ildm\form\session_form($url);
if ($existing) {
    $form->set_data($existing);
}

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $record = (object)[
        'name' => trim($data->name),
        'courseid' => (int)$data->courseid,
        'venueid' => (int)$data->venueid,
        'trainerid' => (int)$data->trainerid,
        'starttime' => (int)$data->starttime,
        'endtime' => (int)$data->endtime,
        'capacity' => (int)$data->capacity,
        'status' => $data->status,
        'createdby' => $existing ? $existing->createdby : (int)$USER->id,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'timemodified' => time(),
        'eventid' => 0,
    ];

    $event = (object)[
        'name' => $record->name,
        'description' => get_string('sessionname', 'local_ildm') . ': ' . $record->name,
        'format' => FORMAT_PLAIN,
        'courseid' => $record->courseid,
        'groupid' => 0,
        'userid' => 0,
        'eventtype' => 'ildm',
        'timestart' => $record->starttime,
        'timeduration' => max(0, $record->endtime - $record->starttime),
        'visible' => 1,
    ];
    if ($existing && $existing->eventid) {
        $oldevent = calendar_event::load($existing->eventid);
        if ($oldevent) {
            $oldevent->delete();
        }
    }
    $created = calendar_event::create($event, false);
    $record->eventid = $created ? $created->id : 0;

    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('ildm_session', $record);
    } else {
        $DB->insert_record('ildm_session', $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
$form->display();
$rows = $DB->get_records('ildm_session', null, 'starttime DESC', '*', 0, 200);
if ($rows) {
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('sessionname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('course', 'core')) . '</th>';
    echo '<th>' . s(get_string('venue', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('starttime', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        echo '<td>' . s($row->name) . '</td>';
        echo '<td>' . s(helper::course_name((int)$row->courseid)) . '</td>';
        echo '<td>' . s($DB->get_field('ildm_venue', 'name', ['id' => $row->venueid])) . '</td>';
        echo '<td>' . s(userdate($row->starttime)) . '</td>';
        echo '<td>' . helper::status_badge($row->status === 'completed' ? 'verified' : 'pending') . ' ' . s($row->status) . '</td>';
        echo '<td><a href="' . s((new moodle_url($url, ['edit' => $row->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $row->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
