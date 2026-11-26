<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/face.php');
helper::setup_page(get_string('faceenrolment', 'local_ildm'), $url, 'local/ildm:view');

$userid = (int)$USER->id;
$return = optional_param('return', '/local/ildm/login_face.php', PARAM_LOCALURL);
if ($return === '' || strpos($return, '/local/ildm/face.php') === 0) {
    $return = '/local/ildm/login_face.php';
}

$hasreference = helper::reference_image($userid) !== '';
$locked = $hasreference && helper::profile_locked($userid);

$context = \context_user::instance($userid);
$fs = get_file_storage();
$draftid = file_get_submitted_draft_itemid('image');
file_prepare_draft_area($draftid, $context->id, 'local_ildm', 'faceupload', 0, ['subdirs' => 0, 'maxfiles' => 1]);
$form = new \local_ildm\form\face_enrolment_form($url, ['return' => $return]);
$errors = [];

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    if ($locked) {
        redirect($url, get_string('profilelocked', 'local_ildm'), null, 'error');
    }

    file_save_draft_area_files($data->image, $context->id, 'local_ildm', 'faceupload', 0,
        ['subdirs' => 0, 'maxfiles' => 1]);
    $binary = '';
    $rawimage = '';
    foreach ($fs->get_area_files($context->id, 'local_ildm', 'faceupload', 0, 'itemid', false) as $file) {
        if ($file->is_directory()) {
            continue;
        }
        $content = $file->get_content();
        $candidate = helper::decode_image($content);
        if ($candidate !== '') {
            $binary = helper::normalise_jpeg($candidate);
            break;
        }
        if ($rawimage === '') {
            $rawimage = $content;
        }
    }
    if ($binary === '') {
        $reason = $rawimage === '' ? 'no file was found' : helper::image_failure_reason($rawimage);
        $errors[] = get_string('invalidimagedetail', 'local_ildm', $reason);
    } else {
        $fs->delete_area_files($context->id, 'local_ildm', 'facereference', 0);
        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_ildm',
            'filearea' => 'facereference',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'face_' . $userid . '.jpg',
            'userid' => $userid,
        ], $binary);
        $fs->delete_area_files($context->id, 'local_ildm', 'faceupload', 0);
        helper::set_profile_lock($userid, true, (int)$USER->id);
        redirect($return, get_string('facereferenceuploaded', 'local_ildm'));
    }
}

$samples = [
    'sample-trainer.jpg' => 'Trainer',
    'sample-learner1.jpg' => 'Learner 1',
    'sample-learner2.jpg' => 'Learner 2',
    'sample-learner3.jpg' => 'Learner 3',
];
$sampledir = __DIR__ . '/samples';

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('faceenrolmentdesc', 'local_ildm')) . '</p>';

if ($locked) {
    echo '<div class="alert alert-warning">' . s(get_string('profilelocked', 'local_ildm')) . '</div>';
} else if ($hasreference) {
    echo '<div class="alert alert-info">' . s(get_string('profileunlocked', 'local_ildm')) . '</div>';
} else {
    echo '<p>' . s(get_string('facereferencemissing', 'local_ildm')) . '</p>';
}

$form->display();

echo '<h2 class="ildm-section-heading">' . s(get_string('sampleimages', 'local_ildm')) . '</h2>';
echo '<p>' . s(get_string('sampleimagesdesc', 'local_ildm')) . '</p>';
echo '<div class="ildm-tile-grid">';
foreach ($samples as $filename => $label) {
    if (!file_exists($sampledir . '/' . $filename)) {
        continue;
    }
    $sampleurl = new moodle_url('/local/ildm/samples/' . $filename);
    echo '<div class="ildm-tile">';
    echo '<span class="ildm-tile-title">' . s($label) . '</span>';
    echo '<a class="btn btn-outline-primary btn-sm" href="' . s($sampleurl->out()) . '" download>' .
        s(get_string('downloadsample', 'local_ildm', $label)) . '</a>';
    echo '</div>';
}
echo '</div>';
\local_ildm\ui::footer();
