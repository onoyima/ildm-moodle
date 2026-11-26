<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$cmid = required_param('cmid', PARAM_INT);
$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, true, $cm);
$modulecontext = context_module::instance($cm->id);
require_capability('mod/quiz:attempt', $modulecontext);

$config = helper::proctor_config($cmid);
$quizview = new moodle_url('/mod/quiz/view.php', ['id' => $cmid]);
if (!$config || (empty($config->faceenabled) && empty($config->geofenceenabled))) {
    redirect($quizview);
}

$gateurl = new moodle_url('/local/ildm/quiz_gate.php', ['cmid' => $cmid]);
$userid = (int)$USER->id;

if (helper::enabled('faceprofile')) {
    if (helper::reference_image($userid) === '') {
        redirect(new moodle_url('/local/ildm/face.php', ['return' => $gateurl->out(false)]));
    }
    if (empty($SESSION->ildm_loginfaceverified)) {
        redirect(new moodle_url('/local/ildm/login_face.php', ['return' => $gateurl->out(false)]));
    }
}

$venue = null;
if (!empty($config->geofenceenabled) && !empty($config->venueid)) {
    $venue = $DB->get_record('ildm_venue', ['id' => $config->venueid, 'enabled' => 1]);
    if (!$venue) {
        throw new moodle_exception('venuerequired', 'local_ildm');
    }
}

helper::setup_page(get_string('quizgate', 'local_ildm'), $gateurl, 'local/ildm:view');
$PAGE->set_context($modulecontext);
$PAGE->requires->js(new moodle_url('/local/ildm/js/face_capture.js'));

$form = new \local_ildm\form\proctor_gate_form($gateurl, ['config' => $config, 'venue' => $venue]);
$errors = [];

if ($form->is_cancelled()) {
    redirect($quizview);
} else if ($data = $form->get_data()) {
    if ((int)$data->cmid !== $cmid) {
        throw new moodle_exception('quiznotfound', 'local_ildm');
    }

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

    $distance = 0.0;
    $inside = true;
    if ($venue) {
        $distance = helper::distance_km($latitude, $longitude,
            (float)$venue->latitude, (float)$venue->longitude);
        $inside = ($distance * 1000) <= (int)$venue->radius;
        if (!$inside) {
            $errors[] = get_string('geofencefailed', 'local_ildm', number_format($distance, 2));
        }
    }

    $facestatus = 'pending';
    $facedistance = 0.0;
    $binary = '';
    if (!empty($config->faceenabled)) {
        $images = [];
        foreach (helper::face_capture_steps() as $step) {
            $value = trim((string)($data->{$step['field']} ?? ''));
            if ($value === '' || helper::decode_image($value) === '') {
                $errors[] = get_string('faceposesrequired', 'local_ildm');
                break;
            }
            if ($step['key'] === 'front') {
                $binary = helper::decode_image($value);
            }
            $images[] = ['pose' => $step['key'], 'image' => $value];
        }

        if (!$errors) {
            $result = helper::verify_faces($images, $userid);
            $facestatus = $result['status'];
            $facedistance = $result['distance'];
            if ($facestatus !== 'verified') {
                $errorkey = 'facefailed';
                if (strpos((string)($result['error'] ?? ''), 'no_face') === 0) {
                    $errorkey = 'faceerrornoface';
                } else if (($result['error'] ?? '') === 'blink_not_detected') {
                    $errorkey = 'faceerrorblink';
                } else if (($result['error'] ?? '') === 'duplicate_capture') {
                    $errorkey = 'faceerrorduplicate';
                }
                $errors[] = get_string($errorkey, 'local_ildm');
            }
        }
    }

    if (!$errors) {
        $quizname = (string)$DB->get_field('quiz', 'name', ['id' => $cm->instance]);
        $status = $inside ? 'verified' : 'failed';
        $now = time();
        $checkinid = $DB->insert_record('ildm_checkin', (object)[
            'userid' => $userid,
            'venueid' => $venue ? $venue->id : 0,
            'courseid' => (int)$course->id,
            'cmid' => $cmid,
            'sessionname' => $quizname,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'distance' => $distance,
            'status' => $status,
            'facestatus' => $facestatus,
            'facedistance' => $facedistance,
            'selfiefilename' => '',
            'timecreated' => $now,
        ]);

        if ($binary !== '') {
            $filename = 'quizface_' . $userid . '_' . $checkinid . '.jpg';
            $usercontext = context_user::instance($userid);
            get_file_storage()->create_file_from_string([
                'contextid' => $usercontext->id,
                'component' => 'local_ildm',
                'filearea' => 'selfie',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $userid,
            ], $binary);
            $DB->set_field('ildm_checkin', 'selfiefilename', $filename, ['id' => $checkinid]);
        }

        \local_ildm\event\checkin_recorded::create_from_id($checkinid, $status)->trigger();
        helper::mark_proctor_token($cmid);
        redirect($quizview, get_string('verificationpassed', 'local_ildm'));
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('quizgatedesc', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
