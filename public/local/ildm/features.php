<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/features.php');
helper::setup_page(get_string('features', 'local_ildm'), $url, 'local/ildm:manage');

$form = new \local_ildm\form\features_form();
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/ildm/index.php'));
} else if ($data = $form->get_data()) {
    foreach (['nominations', 'costs', 'checkin', 'dashboard', 'certificates', 'hcm', 'faceapi', 'faceprofile'] as $feature) {
        $name = 'feature_' . $feature;
        set_config($name, empty($data->{$name}) ? 0 : 1, 'local_ildm');
    }
    foreach (['currency', 'venue_lat', 'venue_lng', 'venue_radius', 'maxlocationaccuracy', 'checkin_early_minutes', 'face_api_url', 'face_api_token', 'face_tolerance'] as $key) {
        set_config($key, trim((string)($data->{$key} ?? '')), 'local_ildm');
    }
    helper::apply_picture_lock(!empty($data->feature_faceprofile));
    theme_reset_all_caches();
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('featuresdesc', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
