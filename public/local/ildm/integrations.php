<?php
require(__DIR__ . '/../../config.php');

use local_ildm\dynamic;
use local_ildm\helper;

$url = new moodle_url('/local/ildm/integrations.php');
helper::setup_page(get_string('integrations', 'local_ildm'), $url, 'local/ildm:manage');

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $DB->delete_records('ildm_integration', ['id' => $delete]);
    $DB->delete_records('ildm_integration_record', ['integrationid' => $delete]);
    redirect($url, get_string('deleted'));
}

$run = optional_param('run', 0, PARAM_INT);
if ($run && confirm_sesskey()) {
    $integration = $DB->get_record('ildm_integration', ['id' => $run], '*', MUST_EXIST);
    try {
        dynamic::run_integration($integration);
        redirect($url, get_string('saved', 'local_ildm'));
    } catch (Throwable $e) {
        $DB->set_field('ildm_integration', 'lasterror', $e->getMessage(), ['id' => $run]);
        redirect($url, get_string('integrationrequestfailed', 'local_ildm', $e->getMessage()),
            null, \core\output\notification::NOTIFY_ERROR);
    }
}

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $DB->get_record('ildm_integration', ['id' => $edit], '*', MUST_EXIST) : null;
$form = new \local_ildm\form\integration_form($url);
if ($existing) {
    $form->set_data($existing);
}
if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $record = (object)[
        'name' => trim($data->name),
        'type' => $data->type,
        'endpoint' => trim($data->endpoint),
        'token' => trim((string)$data->token),
        'authmethod' => $data->authmethod ?? 'none',
        'tokenurl' => trim((string)($data->tokenurl ?? '')),
        'clientid' => trim((string)($data->clientid ?? '')),
        'clientsecret' => trim((string)($data->clientsecret ?? '')),
        'oauthscope' => trim((string)($data->oauthscope ?? '')),
        'method' => $data->method,
        'headers' => trim((string)$data->headers),
        'payloadtemplate' => trim((string)$data->payloadtemplate),
        'recordspath' => trim((string)$data->recordspath),
        'externalpath' => trim((string)$data->externalpath),
        'successpath' => trim((string)$data->successpath),
        'fieldmap' => trim((string)$data->fieldmap),
        'enabled' => empty($data->enabled) ? 0 : 1,
        'interval' => (int)$data->interval,
        'createdby' => $existing ? $existing->createdby : (int)$USER->id,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'timemodified' => time(),
        'lasterror' => $existing ? $existing->lasterror : '',
        'lastsync' => $existing ? $existing->lastsync : 0,
        'nextrun' => time(),
    ];
    if ($existing) {
        $record->id = $existing->id;
    }
    dynamic::save_integration($record);
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
$form->display();
$items = $DB->get_records('ildm_integration', null, 'name', '*', 0, 200);
if ($items) {
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('integrationname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('integrationtype', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('lastsync', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($items as $item) {
        echo '<tr>';
        echo '<td>' . s($item->name) . '</td><td>' . s($item->type) . '</td>';
        echo '<td>' . helper::status_badge($item->enabled ? 'verified' : 'pending') . '</td>';
        echo '<td>' . ($item->lastsync ? s(userdate($item->lastsync)) : '-') . '</td>';
        echo '<td>';
        echo '<a href="' . s((new moodle_url($url, ['run' => $item->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('run', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['edit' => $item->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $item->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a>';
        if ($item->lasterror !== '') {
            echo '<div class="text-danger"><small>' . s($item->lasterror) . '</small></div>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
