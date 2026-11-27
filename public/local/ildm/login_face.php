<?php
require(__DIR__ . '/../../config.php');

use local_ildm\capture_ui;
use local_ildm\helper;

$url = new moodle_url('/local/ildm/login_face.php');
helper::setup_page(helper::capture_string('loginfaceverify'), $url, 'local/ildm:view');

if (!helper::enabled('faceprofile')) {
    redirect(new moodle_url('/my/'));
}
if (isguestuser() || !$USER->id) {
    redirect(new moodle_url('/login/index.php'));
}
if (helper::reference_image((int)$USER->id) === '') {
    redirect(new moodle_url('/local/ildm/face.php', ['return' => '/local/ildm/login_face.php']));
}

$return = optional_param('return', '/my/', PARAM_LOCALURL);
if ($return === '') {
    $return = '/my/';
}
$PAGE->requires->js(new moodle_url('/local/ildm/js/face_capture.js'));

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_sesskey();

    $images = [];
    foreach (helper::face_capture_steps() as $step) {
        $value = trim((string)optional_param($step['field'], '', PARAM_RAW));
        if ($value === '' || helper::decode_image($value) === '') {
            $errors[] = helper::capture_string('faceposesrequired');
            break;
        }
        $images[] = ['pose' => $step['key'], 'image' => $value];
    }

    if (!$errors) {
        $result = helper::verify_faces($images, (int)$USER->id);
        if ($result['status'] === 'verified') {
            $SESSION->ildm_loginfaceverified = time();
            redirect($return, helper::capture_string('faceverified'));
        }
        $errorkey = 'loginfacefailed';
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

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
capture_ui::render($url, [
    'steps' => helper::face_capture_steps(),
    'faceenabled' => true,
    'geolocation' => false,
    'submitlabel' => helper::capture_string('loginfaceverify'),
    'cancelurl' => new moodle_url($return),
    'intro' => helper::capture_string('loginfacedesc'),
    'status' => helper::capture_string('facecapturestartprompt'),
]);
\local_ildm\ui::footer();
