<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/index.php');
helper::setup_page(get_string('controlcenter', 'local_ildm'), $url, 'local/ildm:view');

$canmanage = has_capability('local/ildm:manage', context_system::instance());

$cards = [];
$cards[] = ['scope.php', get_string('scopemap', 'local_ildm'), get_string('scopemapdesc', 'local_ildm')];
if ($canmanage) {
    $cards[] = ['branding.php', get_string('branding', 'local_ildm'), get_string('brandingdesc', 'local_ildm')];
    $cards[] = ['features.php', get_string('features', 'local_ildm'), get_string('featuresdesc', 'local_ildm')];
    $cards[] = ['plugins.php', get_string('plugins', 'local_ildm'), get_string('pluginsdesc', 'local_ildm')];
    $cards[] = ['sessions.php', get_string('sessions', 'local_ildm'), get_string('sessionsdesc', 'local_ildm')];
    $cards[] = ['reports.php', get_string('reports', 'local_ildm'), get_string('reportsdesc', 'local_ildm')];
    $cards[] = ['migration.php', get_string('migration', 'local_ildm'), get_string('migrationdesc', 'local_ildm')];
    $cards[] = ['integrations.php', get_string('integrations', 'local_ildm'), get_string('integrationsdesc', 'local_ildm')];
    $cards[] = ['content.php', get_string('contentrepositorypage', 'local_ildm'), get_string('contentdesc', 'local_ildm')];
    $cards[] = ['rollout.php', get_string('rollout', 'local_ildm'), get_string('rolloutdesc', 'local_ildm')];
    $cards[] = ['venues.php', get_string('venues', 'local_ildm'), get_string('venuesdesc', 'local_ildm')];
}
if (helper::enabled('nominations')) {
    $cards[] = ['nominations.php', get_string('nominations', 'local_ildm'), get_string('nominationsdesc', 'local_ildm')];
}
if (helper::enabled('costs')) {
    $cards[] = ['costs.php', get_string('costs', 'local_ildm'), get_string('reporting', 'local_ildm')];
}
if (helper::enabled('checkin')) {
    $cards[] = ['checkin.php', get_string('checkin', 'local_ildm'), get_string('geospatialfacial', 'local_ildm')];
    $cards[] = ['face.php', get_string('faceenrolment', 'local_ildm'), get_string('faceenrolmentdesc', 'local_ildm')];
}
if (helper::enabled('dashboard')) {
    $cards[] = ['dashboard.php', get_string('dashboard', 'local_ildm'), get_string('dashboarddesc', 'local_ildm')];
}

\local_ildm\ui::header();
echo '<div class="ildm-section-heading">';
echo '<h2>' . s(get_string('controlcenter', 'local_ildm')) . '</h2>';
echo '<p>' . s(get_string('featuresdesc', 'local_ildm')) . '</p>';
echo '</div>';
echo '<div class="ildm-tile-grid">';
foreach ($cards as $card) {
    echo '<a class="ildm-tile" href="' . s($card[0]) . '">';
    echo '<span class="ildm-tile-mark" aria-hidden="true">&rarr;</span>';
    echo '<span class="ildm-tile-title">' . s($card[1]) . '</span>';
    echo '<span class="ildm-tile-desc">' . s($card[2]) . '</span>';
    echo '</a>';
}
echo '</div>';
\local_ildm\ui::footer();
