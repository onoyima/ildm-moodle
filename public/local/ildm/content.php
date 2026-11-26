<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/content.php');
helper::setup_page(get_string('contentrepositorypage', 'local_ildm'), $url, 'local/ildm:manage');

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $DB->delete_records('ildm_content', ['id' => $delete]);
    redirect($url, get_string('deleted'));
}

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $DB->get_record('ildm_content', ['id' => $edit], '*', MUST_EXIST) : null;
$form = new \local_ildm\form\content_form($url);
if ($existing) {
    $form->set_data($existing);
}

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $record = (object)[
        'title' => trim($data->title),
        'courseid' => (int)$data->courseid,
        'category' => trim((string)$data->category),
        'type' => $data->type,
        'url' => trim((string)$data->url),
        'tags' => trim((string)$data->tags),
        'createdby' => $existing ? $existing->createdby : (int)$USER->id,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'timemodified' => time(),
    ];
    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('ildm_content', $record);
    } else {
        $DB->insert_record('ildm_content', $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
$form->display();
$items = $DB->get_records('ildm_content', null, 'title', '*', 0, 200);
if ($items) {
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('contenttitle', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('course', 'core')) . '</th>';
    echo '<th>' . s(get_string('contentcategory', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('contenttype', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($items as $item) {
        echo '<tr>';
        echo '<td>' . s($item->title);
        if ($item->url !== '') {
            echo ' <a href="' . s($item->url) . '" target="_blank" rel="noopener">' . s($item->url) . '</a>';
        }
        echo '</td>';
        echo '<td>' . s(helper::course_name((int)$item->courseid)) . '</td>';
        echo '<td>' . s($item->category) . '</td>';
        echo '<td>' . s($item->type) . '</td>';
        echo '<td>';
        echo '<a href="' . s((new moodle_url($url, ['edit' => $item->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $item->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
