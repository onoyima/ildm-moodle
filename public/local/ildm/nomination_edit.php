<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('nominations');
$url = new moodle_url('/local/ildm/nomination_edit.php');
helper::setup_page(get_string('newnomination', 'local_ildm'), $url, 'local/ildm:submit');

$form = new \local_ildm\form\nomination_form(null, ['mode' => 'create']);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/ildm/nominations.php'));
} else if ($data = $form->get_data()) {
    $now = time();
    $id = $GLOBALS['DB']->insert_record('ildm_nomination', (object)[
        'userid' => $GLOBALS['USER']->id,
        'nomineeid' => (int)$data->nomineeid,
        'courseid' => (int)$data->courseid,
        'status' => 'pending',
        'plannedstart' => (int)$data->plannedstart,
        'plannedend' => (int)$data->plannedend,
        'estimatedcost' => (float)$data->estimatedcost,
        'justification' => $data->justification,
        'decisionnote' => '',
        'decidedby' => 0,
        'timecreated' => $now,
        'timemodified' => $now,
        'usermodified' => $GLOBALS['USER']->id,
    ]);
    \local_ildm\event\nomination_created::create_from_id($id, (int)$data->nomineeid)->trigger();
    redirect(new moodle_url('/local/ildm/nominations.php'), get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
$form->display();
\local_ildm\ui::footer();
