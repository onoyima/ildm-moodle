<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/index.php');
helper::setup_page(get_string('controlcenter', 'local_ildm'), $url, 'local/ildm:view');

$canmanage = has_capability('local/ildm:manage', context_system::instance());
$primary = \local_ildm\branding::colour('primarycolour', '#0B4F6C');
$accent = \local_ildm\branding::colour('accentcolour', '#F4A261');

$cards = [];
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

echo $OUTPUT->header();
echo '<div class="ildm-accent mb-4">';
echo '<h2>' . s(get_string('controlcenter', 'local_ildm')) . '</h2>';
echo '<p class="ildm-tagline">' . s(\local_ildm\branding::tagline()) . '</p>';
echo '</div>';
echo '<div class="row">';
foreach ($cards as $card) {
    echo '<div class="col-md-4 mb-3">';
    echo '<div class="card h-100"><div class="card-body">';
    echo '<h5 class="card-title"><a href="' . s($card[0]) . '">' . s($card[1]) . '</a></h5>';
    echo '<p class="card-text">' . s($card[2]) . '</p>';
    echo '</div></div></div>';
}
echo '</div>';
echo '<div class="mt-4" style="display:flex;gap:.5rem;">';
echo '<span class="badge" style="background:' . s($primary) . ';">' . s($primary) . '</span>';
echo '<span class="badge" style="background:' . s($accent) . ';">' . s($accent) . '</span>';
echo '</div>';
echo $OUTPUT->footer();
