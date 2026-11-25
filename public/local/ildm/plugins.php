<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/plugins.php');
helper::setup_page(get_string('plugins', 'local_ildm'), $url, 'local/ildm:manage');

$plugins = [
    ['local_ildm', 'Local', true, 'Bundled with this repository', get_string('controlcenter', 'local_ildm')],
    ['theme_ildm', 'Theme', true, 'Bundled with this repository', get_string('branding', 'local_ildm')],
    ['mod_customcert', 'Activity', true,
        'https://marketplace.moodle.com/plugins/mod_customcert', get_string('featurecertificates', 'local_ildm')],
    ['mod_attendance', 'Activity', false,
        'https://marketplace.moodle.com/plugins/mod_attendance', get_string('geospatialfacial', 'local_ildm')],
    ['mod_checkin', 'Activity', false,
        'https://marketplace.moodle.com/plugins/4193', get_string('geospatialfacial', 'local_ildm')],
    ['enrol_lti', 'Enrolment', false, 'Core plugin in Moodle 5.3', get_string('integration', 'local_ildm')],
];

echo $OUTPUT->header();
echo '<p>' . s(get_string('pluginsdesc', 'local_ildm')) . '</p>';
echo '<table class="table table-striped"><thead><tr>';
echo '<th>' . s(get_string('pluginnameheader', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('plugintype', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('pluginaction', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('reporting', 'local_ildm')) . '</th>';
echo '<th>' . s(get_string('installcmd', 'local_ildm')) . '</th>';
echo '</tr></thead><tbody>';
foreach ($plugins as $plugin) {
    [$component, $type, $required, $install, $deliverable] = $plugin;
    $installed = helper::plugin_installed($component);
    echo '<tr>';
    echo '<td>' . s($component) . '<br><small>' .
        s(get_string($required ? 'required' : 'recommended', 'local_ildm')) . '</small></td>';
    echo '<td>' . s($type) . '</td>';
    echo '<td>' . helper::status_badge($installed ? 'verified' : 'pending') . ' ' .
        s(get_string($installed ? 'plugininstalled' : 'pluginmissing', 'local_ildm')) . '</td>';
    echo '<td>' . s($deliverable) . '</td>';
    echo '<td>' . (strpos($install, 'http') === 0 ?
        '<a href="' . s($install) . '" target="_blank" rel="noopener">' . s($install) . '</a>' : s($install)) . '</td>';
    echo '</tr>';
}
echo '</tbody></table>';
echo '<p>' . s(get_string('requiredpluginsdesc', 'local_ildm')) . '</p>';
echo $OUTPUT->footer();
