<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('nominations');
$url = new moodle_url('/local/ildm/nominations.php');
helper::setup_page(get_string('nominations', 'local_ildm'), $url, 'local/ildm:view');

$canapprove = has_capability('local/ildm:approve', context_system::instance());
$canseeall = $canapprove || has_capability('local/ildm:manage', context_system::instance());
if ($canseeall) {
    $records = $GLOBALS['DB']->get_records('ildm_nomination', null, 'timecreated DESC', '*', 0, 200);
} else {
    // Ordinary users only see nominations they made or that name them.
    $records = $GLOBALS['DB']->get_records_select('ildm_nomination', 'userid = :u1 OR nomineeid = :u2',
        ['u1' => $USER->id, 'u2' => $USER->id], 'timecreated DESC', '*', 0, 200);
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('nominationsdesc', 'local_ildm')) . '</p>';
if (has_capability('local/ildm:submit', context_system::instance())) {
    echo '<p><a class="btn btn-primary" href="' . s((new moodle_url('/local/ildm/nomination_edit.php'))->out()) .
        '">' . s(get_string('newnomination', 'local_ildm')) . '</a></p>';
}
if (!$records) {
    echo '<div class="alert alert-info">' . s(get_string('nonomination', 'local_ildm')) . '</div>';
} else {
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('nominee', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('course', 'core')) . '</th>';
    echo '<th>' . s(get_string('date', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('estimatedcost', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $record) {
        echo '<tr>';
        echo '<td>' . s(helper::user_name((int)$record->nomineeid)) . '</td>';
        echo '<td>' . s(helper::course_name((int)$record->courseid)) . '</td>';
        echo '<td>' . s(userdate($record->plannedstart)) . ' - ' . s(userdate($record->plannedend)) . '</td>';
        echo '<td>' . s(helper::format_money($record->estimatedcost)) . '</td>';
        echo '<td>' . helper::status_badge($record->status) . '</td>';
        echo '<td><a href="' . s((new moodle_url('/local/ildm/nomination_view.php', ['id' => $record->id]))->out()) . '">' .
            s(get_string('viewnomination', 'local_ildm')) . '</a>';
        if ($canapprove && $record->status === 'pending' && !helper::is_own_nomination($record)) {
            echo ' | <a href="' . s((new moodle_url('/local/ildm/nomination_view.php',
                ['id' => $record->id, 'decide' => 1]))->out()) . '">' . s(get_string('approve_nomination', 'local_ildm')) . '</a>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
