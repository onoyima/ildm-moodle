<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

helper::require_feature('checkin');
$url = new moodle_url('/local/ildm/checkin.php');
helper::setup_page(get_string('checkin', 'local_ildm'), $url, 'local/ildm:view');
$PAGE->requires->js(new moodle_url('/local/ildm/js/checkin.js'));

$errors = [];
$form = new \local_ildm\form\checkin_form();
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/ildm/index.php'));
} else if ($data = $form->get_data()) {
    $latitude = (float)($data->latitude ?? 0);
    $longitude = (float)($data->longitude ?? 0);
    $accuracy = (float)($data->accuracy ?? 0);
    $maxaccuracy = (float)helper::config('maxlocationaccuracy', 100);

    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        $errors[] = get_string('invalidcoords', 'local_ildm');
    }
    if ($accuracy <= 0 || $accuracy > $maxaccuracy) {
        $errors[] = get_string('locationaccuracyfailed', 'local_ildm', number_format($accuracy, 0));
    }

    if (!$errors) {
        $venue = $GLOBALS['DB']->get_record('ildm_venue', ['id' => $data->venueid, 'enabled' => 1], '*', MUST_EXIST);
        $distance = helper::distance_km($latitude, $longitude, (float)$venue->latitude, (float)$venue->longitude);
        $inside = ($distance * 1000) <= (int)$venue->radius;

        $binary = helper::decode_image($data->selfiedata);
        if ($binary === '') {
            $errors[] = get_string('invalidimagedetail', 'local_ildm',
                helper::image_failure_reason($data->selfiedata));
        } else {
            $now = time();
            $id = $GLOBALS['DB']->insert_record('ildm_checkin', (object)[
                'userid' => $GLOBALS['USER']->id,
                'venueid' => $venue->id,
                'courseid' => (int)$data->courseid,
                'sessionname' => $data->sessionname,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance' => $distance,
                'status' => $inside ? 'verified' : 'failed',
                'facestatus' => 'pending',
                'selfiefilename' => '',
                'timecreated' => $now,
            ]);

            $filename = 'selfie_' . $GLOBALS['USER']->id . '_' . $id . '.jpg';
            $usercontext = context_user::instance($GLOBALS['USER']->id);
            get_file_storage()->create_file_from_string([
                'contextid' => $usercontext->id,
                'component' => 'local_ildm',
                'filearea' => 'selfie',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $GLOBALS['USER']->id,
            ], $binary);

            $facestatus = 'pending';
            $facedistance = 0.0;
            if (helper::enabled('faceapi')) {
                $result = helper::verify_face($data->selfiedata, (int)$GLOBALS['USER']->id);
                $facestatus = $result['status'];
                $facedistance = $result['distance'];
            }
            $GLOBALS['DB']->update_record('ildm_checkin', (object)[
                'id' => $id,
                'selfiefilename' => $filename,
                'facestatus' => $facestatus,
                'facedistance' => $facedistance,
            ]);
            \local_ildm\event\checkin_recorded::create_from_id($id, $inside ? 'verified' : 'failed')->trigger();
            redirect($url, get_string($inside ? 'geofencepassed' : 'geofencefailed', 'local_ildm',
                number_format($distance, 2)));
        }
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('geospatialfacial', 'local_ildm')) . '</p>';
$form->display();

$canmanage = has_capability('local/ildm:manage', context_system::instance());
$conditions = $canmanage ? [] : ['userid' => $GLOBALS['USER']->id];
$records = $GLOBALS['DB']->get_records('ildm_checkin', $conditions, 'timecreated DESC', '*', 0, 50);
if ($records) {
    echo '<h3>' . s(get_string('checkins', 'local_ildm')) . '</h3>';
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('date', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('sessionname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('venue', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('distance', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('geospatialfacial', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $record) {
        $venue = $GLOBALS['DB']->get_field('ildm_venue', 'name', ['id' => $record->venueid]);
        echo '<tr>';
        echo '<td>' . s(userdate($record->timecreated)) . '</td>';
        echo '<td>' . s($record->sessionname) . '</td>';
        echo '<td>' . s($venue) . '</td>';
        echo '<td>' . s(number_format((float)$record->distance, 3)) . '</td>';
        echo '<td>' . helper::status_badge($record->status) . '</td>';
        echo '<td>' . helper::status_badge($record->facestatus) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
