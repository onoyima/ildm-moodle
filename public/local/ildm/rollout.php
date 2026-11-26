<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$base = new moodle_url('/local/ildm/rollout.php');
$section = optional_param('section', 'training', PARAM_ALPHANUMEXT);
if (!in_array($section, ['training', 'support'], true)) {
    $section = 'training';
}
$url = new moodle_url($base, ['section' => $section]);
helper::setup_page(get_string('rollout', 'local_ildm'), $base, 'local/ildm:manage');

$table = $section === 'training' ? 'ildm_training' : 'ildm_support';
$formclass = $section === 'training' ? '\local_ildm\form\training_form' : '\local_ildm\form\support_form';

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $DB->delete_records($table, ['id' => $delete]);
    redirect($url, get_string('deleted'));
}

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $DB->get_record($table, ['id' => $edit], '*', MUST_EXIST) : null;
$form = new $formclass($url);
if ($existing) {
    $form->set_data($existing);
}

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    if ($section === 'training') {
        $record = (object)[
            'title' => trim($data->title),
            'audience' => trim((string)$data->audience),
            'url' => trim((string)$data->url),
            'notes' => trim((string)$data->notes),
            'status' => $data->status,
            'sortorder' => (int)$data->sortorder,
            'timecreated' => $existing ? $existing->timecreated : time(),
            'timemodified' => time(),
        ];
    } else {
        $record = (object)[
            'subject' => trim($data->subject),
            'status' => $data->status,
            'owner' => (int)$data->owner,
            'notes' => trim((string)$data->notes),
            'createdby' => $existing ? $existing->createdby : (int)$USER->id,
            'timecreated' => $existing ? $existing->timecreated : time(),
            'timemodified' => time(),
        ];
    }
    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record($table, $record);
    } else {
        $DB->insert_record($table, $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<div class="mb-3">';
echo '<a class="btn ' . ($section === 'training' ? 'btn-primary' : 'btn-outline-primary') . '" href="' .
    s((new moodle_url($base, ['section' => 'training']))->out()) . '">' . s(get_string('training', 'local_ildm')) . '</a> ';
echo '<a class="btn ' . ($section === 'support' ? 'btn-primary' : 'btn-outline-primary') . '" href="' .
    s((new moodle_url($base, ['section' => 'support']))->out()) . '">' . s(get_string('support', 'local_ildm')) . '</a>';
echo '</div>';
$form->display();

$items = $DB->get_records($table, null, $section === 'training' ? 'sortorder,title' : 'status,subject', '*', 0, 200);
if ($items) {
    echo '<table class="table table-striped"><thead><tr>';
    if ($section === 'training') {
        echo '<th>' . s(get_string('contenttitle', 'local_ildm')) . '</th>';
        echo '<th>' . s(get_string('audience', 'local_ildm')) . '</th>';
        echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    } else {
        echo '<th>' . s(get_string('subject', 'local_ildm')) . '</th>';
        echo '<th>' . s(get_string('owner', 'local_ildm')) . '</th>';
        echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    }
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($items as $item) {
        echo '<tr>';
        if ($section === 'training') {
            echo '<td>' . s($item->title);
            if ($item->url !== '') {
                echo ' <a href="' . s($item->url) . '" target="_blank" rel="noopener">' . s($item->url) . '</a>';
            }
            echo '</td><td>' . s($item->audience) . '</td>';
        } else {
            echo '<td>' . s($item->subject) . '</td><td>' . s(helper::user_name((int)$item->owner)) . '</td>';
        }
        echo '<td>' . s($item->status) . '</td>';
        echo '<td>';
        echo '<a href="' . s((new moodle_url($url, ['edit' => $item->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $item->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
