<?php
require(__DIR__ . '/../../config.php');

use local_ildm\dynamic;
use local_ildm\helper;

$url = new moodle_url('/local/ildm/plugins.php');
helper::setup_page(get_string('plugins', 'local_ildm'), $url, 'local/ildm:manage');

$defaults = [];
foreach (dynamic::default_plugins() as $plugin) {
    $plugin['displayname'] = $plugin['component'];
    $plugin['required'] = !empty($plugin['required']) ? 1 : 0;
    $defaults[$plugin['component']] = $plugin;
}

$raw = get_config('local_ildm', 'plugincatalogue');
if ($raw === false || trim((string)$raw) === '') {
    $plugins = $defaults;
    set_config('plugincatalogue', dynamic::encode_json(array_values($plugins)), 'local_ildm');
} else {
    $stored = dynamic::decode_json($raw, []);
    $plugins = [];
    foreach ($stored as $plugin) {
        if (!is_array($plugin) || empty($plugin['component'])) {
            continue;
        }
        $component = (string)$plugin['component'];
        $plugins[$component] = [
            'component' => $component,
            'displayname' => trim((string)($plugin['displayname'] ?? $component)) ?: $component,
            'type' => trim((string)($plugin['type'] ?? 'Other')),
            'required' => empty($plugin['required']) ? 0 : 1,
            'source' => trim((string)($plugin['source'] ?? '')),
            'deliverable' => trim((string)($plugin['deliverable'] ?? '')),
        ];
    }
}

$reset = optional_param('reset', 0, PARAM_INT);
if ($reset && confirm_sesskey()) {
    set_config('plugincatalogue', dynamic::encode_json(array_values($defaults)), 'local_ildm');
    redirect($url, get_string('saved', 'local_ildm'));
}

$delete = optional_param('delete', '', PARAM_TEXT);
if ($delete !== '' && confirm_sesskey()) {
    unset($plugins[$delete]);
    set_config('plugincatalogue', dynamic::encode_json(array_values($plugins)), 'local_ildm');
    redirect($url, get_string('saved', 'local_ildm'));
}

$edit = optional_param('edit', '', PARAM_TEXT);
$existing = $edit !== '' && isset($plugins[$edit]) ? $plugins[$edit] : null;
$form = new \local_ildm\form\plugin_catalogue_form($url);
if ($existing) {
    $form->set_data($existing);
}

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $component = trim($data->component);
    $original = $edit !== '' ? $edit : $component;
    unset($plugins[$original]);
    $plugins[$component] = [
        'component' => $component,
        'displayname' => trim($data->displayname) ?: $component,
        'type' => trim($data->type),
        'required' => empty($data->required) ? 0 : 1,
        'source' => trim((string)$data->source),
        'deliverable' => trim((string)$data->deliverable),
    ];
    set_config('plugincatalogue', dynamic::encode_json(array_values($plugins)), 'local_ildm');
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('pluginsdesc', 'local_ildm')) . '</p>';
$form->display();
echo '<table class="table table-striped"><thead><tr>';
echo '<th>' . s(get_string('pluginnameheader', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('plugintype', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('pluginaction', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('plugindeliverable', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('pluginsource', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
echo '</tr></thead><tbody>';
foreach ($plugins as $plugin) {
    $installed = helper::plugin_installed($plugin['component']);
    echo '<tr>';
    echo '<td>' . s($plugin['displayname']) . '<br><small>' . s($plugin['component']) . '</small><br><small>' .
        s(get_string($plugin['required'] ? 'required' : 'recommended', 'local_ildm')) . '</small></td>';
    echo '<td>' . s($plugin['type']) . '</td>';
    echo '<td>' . helper::status_badge($installed ? 'verified' : 'pending') . ' ' .
        s(get_string($installed ? 'plugininstalled' : 'pluginmissing', 'local_ildm')) . '</td>';
    echo '<td>' . s($plugin['deliverable']) . '</td>';
    echo '<td>' . (strpos($plugin['source'], 'http') === 0 ?
        '<a href="' . s($plugin['source']) . '" target="_blank" rel="noopener">' . s($plugin['source']) . '</a>' :
        s($plugin['source'])) . '</td>';
    echo '<td>';
    echo '<a href="' . s((new moodle_url($url, ['edit' => $plugin['component']]))->out()) . '">' .
        s(get_string('edit', 'local_ildm')) . '</a>';
    echo ' | <a href="' . s((new moodle_url($url, ['delete' => $plugin['component'], 'sesskey' => sesskey()]))->out()) . '">' .
        s(get_string('delete', 'local_ildm')) . '</a>';
    echo '</td></tr>';
}
echo '</tbody></table>';
echo '<p><a class="btn btn-outline-secondary" href="' .
    s((new moodle_url($url, ['reset' => 1, 'sesskey' => sesskey()]))->out()) . '">' .
    s(get_string('pluginreset', 'local_ildm')) . '</a></p>';
echo '<p>' . s(get_string('requiredpluginsdesc', 'local_ildm')) . '</p>';
\local_ildm\ui::footer();
