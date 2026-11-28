<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('nominations');
$id = required_param('id', PARAM_INT);
$decide = optional_param('decide', 0, PARAM_BOOL);
$url = new moodle_url('/local/ildm/nomination_view.php', ['id' => $id, 'decide' => $decide]);
helper::setup_page(get_string('viewnomination', 'local_ildm'), $url, 'local/ildm:view');

$record = $GLOBALS['DB']->get_record('ildm_nomination', ['id' => $id], '*', MUST_EXIST);
$canapprove = has_capability('local/ildm:approve', context_system::instance());
$canseeall = $canapprove || has_capability('local/ildm:manage', context_system::instance());
if (!$canseeall && !helper::is_own_nomination($record)) {
    throw new required_capability_exception(context_system::instance(), 'local/ildm:approve', 'nopermission', '');
}

if ($decide && !$canapprove) {
    throw new required_capability_exception(context_system::instance(), 'local/ildm:approve', 'nopermission', '');
}
if ($decide && helper::is_own_nomination($record)) {
    // Separation of duties: nobody approves a nomination they raised or that names them.
    throw new moodle_exception('cannotdecideown', 'local_ildm');
}

$form = null;
if ($decide && $record->status === 'pending') {
    $form = new \local_ildm\form\nomination_form(null, ['mode' => 'decide']);
    $form->set_data(['id' => $id, 'status' => 'approved', 'decisionnote' => $record->decisionnote]);
    if ($form->is_cancelled()) {
        redirect(new moodle_url('/local/ildm/nomination_view.php', ['id' => $id]));
    } else if (($data = $form->get_data()) && in_array($data->status, ['approved', 'rejected'], true)) {
        $GLOBALS['DB']->update_record('ildm_nomination', (object)[
            'id' => $id,
            'status' => $data->status,
            'decisionnote' => $data->decisionnote,
            'decidedby' => $GLOBALS['USER']->id,
            'timemodified' => time(),
            'usermodified' => $GLOBALS['USER']->id,
        ]);
        \local_ildm\event\nomination_decided::create_from_id($id, $data->status)->trigger();
        redirect(new moodle_url('/local/ildm/nomination_view.php', ['id' => $id]), get_string('saved', 'local_ildm'));
    }
}

\local_ildm\ui::header();
echo '<table class="table table-bordered">';
echo '<tr><th>' . s(get_string('nominee', 'local_ildm')) . '</th><td>' . s(helper::user_name((int)$record->nomineeid)) . '</td></tr>';
echo '<tr><th>' . s(get_string('course', 'core')) . '</th><td>' . s(helper::course_name((int)$record->courseid)) . '</td></tr>';
echo '<tr><th>' . s(get_string('date', 'local_ildm')) . '</th><td>' .
    s(userdate($record->plannedstart)) . ' - ' . s(userdate($record->plannedend)) . '</td></tr>';
echo '<tr><th>' . s(get_string('estimatedcost', 'local_ildm')) . '</th><td>' .
    s(helper::format_money($record->estimatedcost)) . '</td></tr>';
echo '<tr><th>' . s(get_string('justification', 'local_ildm')) . '</th><td>' . s($record->justification) . '</td></tr>';
echo '<tr><th>' . s(get_string('status', 'local_ildm')) . '</th><td>' . helper::status_badge($record->status) . '</td></tr>';
echo '<tr><th>' . s(get_string('decidedby', 'local_ildm')) . '</th><td>' .
    s($record->decidedby ? helper::user_name((int)$record->decidedby) : '-') . '</td></tr>';
echo '<tr><th>' . s(get_string('decisionnote', 'local_ildm')) . '</th><td>' . s($record->decisionnote) . '</td></tr>';
echo '</table>';
if ($form) {
    $form->display();
}
echo '<p><a href="' . s((new moodle_url('/local/ildm/nominations.php'))->out()) . '">' .
    s(get_string('goback', 'local_ildm')) . '</a></p>';
\local_ildm\ui::footer();
