<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/face.php');
helper::setup_page(get_string('faceenrolment', 'local_ildm'), $url, 'local/ildm:view');
$PAGE->requires->js(new moodle_url('/local/ildm/js/face_preview.js'));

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

$previewurl = '';
foreach ($fs->get_area_files($context->id, 'user', 'draft', $draftid, 'filename', false) as $draftfile) {
    if ($draftfile->is_directory() || !in_array($draftfile->get_mimetype(), ['image/jpeg', 'image/png'], true)) {
        continue;
    }
    $previewurl = new moodle_url('/draftfile.php/' . $context->id . '/user/draft/' . $draftid . '/' .
        rawurlencode($draftfile->get_filename()));
    break;
}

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
        helper::sync_profile_picture($userid, $binary);
        redirect($return, get_string('facereferenceuploaded', 'local_ildm'));
    }
}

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

$samplefile = __DIR__ . '/samples/sample-passport.jpg';
if (file_exists($samplefile)) {
    $sampleurl = new moodle_url('/local/ildm/samples/sample-passport.jpg');
    echo '<section class="ildm-face-media-card">';
    echo '<h2 class="ildm-section-heading">' . s(get_string('passportphotosample', 'local_ildm')) . '</h2>';
    echo '<p>' . s(get_string('passportphotosampledesc', 'local_ildm')) . '</p>';
    echo '<img class="ildm-passport-sample-img" src="' . s($sampleurl->out()) . '" alt="' .
        s(get_string('passportphotoalt', 'local_ildm')) . '">';
    echo '</section>';
}

echo '<div id="ildm-face-form-wrap">';
$form->display();
echo '</div>';

echo '<section class="ildm-face-media-card">';
echo '<h2 class="ildm-section-heading">' . s(get_string('yourphotopreview', 'local_ildm')) . '</h2>';
echo '<p>' . s(get_string('yourphotopreviewdesc', 'local_ildm')) . '</p>';
echo '<img id="ildm-face-preview-image" class="ildm-upload-preview-img" alt="' .
    s(get_string('yourphotopreviewalt', 'local_ildm')) . '" src="' .
    ($previewurl === '' ? '' : s($previewurl->out())) . '"' . ($previewurl === '' ? ' hidden' : '') . '>';
echo '<p id="ildm-face-preview-empty" class="ildm-preview-empty"' . ($previewurl === '' ? '' : ' hidden') . '>' .
    s(get_string('yourphotopreviewempty', 'local_ildm')) . '</p>';
echo '</section>';

\local_ildm\ui::footer();
