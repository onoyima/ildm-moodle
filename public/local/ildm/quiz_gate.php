<?php
require(__DIR__ . '/../../config.php');

use local_ildm\capture_ui;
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

$geofenceenabled = !empty($config->geofenceenabled);
$venue = null;
if ($geofenceenabled) {
    $venue = empty($config->venueid) ? false :
        $DB->get_record('ildm_venue', ['id' => $config->venueid, 'enabled' => 1]);
    if (!$venue) {
        // Location check is on but no usable venue is set: say so instead of failing every attempt.
        throw new moodle_exception('proctorvenuenotset', 'local_ildm', $quizview);
    }
}

helper::setup_page(helper::capture_string('quizgate'), $gateurl, 'local/ildm:view');
$PAGE->set_context($modulecontext);
$PAGE->requires->js(new moodle_url('/local/ildm/js/face_capture.js'));

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_sesskey();

    if ((int)optional_param('cmid', 0, PARAM_INT) !== $cmid) {
        throw new moodle_exception('quiznotfound', 'local_ildm');
    }

    $latitude = 0.0;
    $longitude = 0.0;
    $distance = 0.0;
    $inside = true;
    if ($geofenceenabled) {
        $latitude = (float)optional_param('latitude', 0, PARAM_RAW);
        $longitude = (float)optional_param('longitude', 0, PARAM_RAW);
        $accuracy = (float)optional_param('accuracy', 0, PARAM_RAW);
        $maxaccuracy = (float)helper::config('maxlocationaccuracy', 100);

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            $errors[] = helper::capture_string('invalidcoords');
        }
        if ($accuracy <= 0 || $accuracy > $maxaccuracy) {
            $errors[] = helper::capture_string('locationaccuracyfailed') .
                ' (' . number_format($accuracy, 0) . ' m reported).';
        }
    }

    if ($venue && !$errors) {
        $distance = helper::distance_km($latitude, $longitude,
            (float)$venue->latitude, (float)$venue->longitude);
        $inside = ($distance * 1000) <= (int)$venue->radius;
        if (!$inside) {
            $errors[] = helper::capture_string('geofencefailed') .
                ' (' . number_format($distance, 2) . ' km from the venue).';
        }
    }

    $facestatus = 'pending';
    $facedistance = 0.0;
    $binary = '';
    if (!empty($config->faceenabled)) {
        $images = [];
        foreach (helper::face_capture_steps() as $step) {
            $value = trim((string)optional_param($step['field'], '', PARAM_RAW));
            if ($value === '' || helper::decode_image($value) === '') {
                $errors[] = helper::capture_string('faceposesrequired');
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
                $errors[] = helper::capture_string($errorkey);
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
        redirect($quizview, helper::capture_string('verificationpassed'));
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
$faceenabled = !empty($config->faceenabled);
capture_ui::render($gateurl, [
    'cmid' => $cmid,
    'steps' => $faceenabled ? helper::face_capture_steps() : [],
    'faceenabled' => $faceenabled,
    'geolocation' => $geofenceenabled,
    'maxaccuracy' => (int)helper::config('maxlocationaccuracy', 100),
    'submitlabel' => helper::capture_string('verifyandstart'),
    'cancelurl' => $quizview,
    'venue' => $venue,
    'intro' => get_string($geofenceenabled ? 'quizgatedesc' : 'quizgatedescfaceonly', 'local_ildm'),
    'status' => '',
]);
\local_ildm\ui::footer();
