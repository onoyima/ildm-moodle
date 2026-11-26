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
$PAGE->requires->js(new moodle_url('/local/ildm/js/login_face.js'));

$form = new \local_ildm\form\login_face_form($url);
$errors = [];

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $binary = helper::decode_image($data->selfiedata);
    if ($binary === '') {
        $errors[] = get_string('invalidimagedetail', 'local_ildm',
            helper::image_failure_reason($data->selfiedata));
    } else {
        $result = helper::verify_face($data->selfiedata, (int)$USER->id);
        if ($result['status'] === 'verified') {
            $SESSION->ildm_loginfaceverified = time();
            redirect($return, get_string('faceverified', 'local_ildm'));
        }
        $errors[] = get_string('loginfacefailed', 'local_ildm');
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('loginfacedesc', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
