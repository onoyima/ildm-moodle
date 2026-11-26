<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/login_face.php');
helper::setup_page(get_string('loginfaceverify', 'local_ildm'), $url, 'local/ildm:view');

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

$form = new \local_ildm\form\login_face_form($url);
$errors = [];

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $images = [];
    foreach (helper::face_capture_steps() as $step) {
        $value = trim((string)($data->{$step['field']} ?? ''));
        if ($value === '' || helper::decode_image($value) === '') {
            $errors[] = get_string('faceposesrequired', 'local_ildm');
            break;
        }
        $images[] = ['pose' => $step['key'], 'image' => $value];
    }

    if (!$errors) {
        $result = helper::verify_faces($images, (int)$USER->id);
        if ($result['status'] === 'verified') {
            $SESSION->ildm_loginfaceverified = time();
            redirect($return, get_string('faceverified', 'local_ildm'));
        }
        $errorkey = 'loginfacefailed';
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

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('loginfacedesc', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
