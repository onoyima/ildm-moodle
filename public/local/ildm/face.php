<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/face.php');
helper::setup_page(get_string('faceenrolment', 'local_ildm'), $url, 'local/ildm:view');

$userid = (int)$USER->id;
$context = \context_user::instance($userid);
$fs = get_file_storage();
$draftid = file_get_submitted_draft_itemid('image');
file_prepare_draft_area($draftid, $context->id, 'local_ildm', 'faceupload', 0, ['subdirs' => 0, 'maxfiles' => 1]);
$form = new \local_ildm\form\face_enrolment_form($url);
$errors = [];

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/ildm/index.php'));
} else if ($data = $form->get_data()) {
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
        redirect($url, get_string('facereferenceuploaded', 'local_ildm'));
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
echo '<p>' . s(get_string('faceenrolmentdesc', 'local_ildm')) . '</p>';
echo '<p>' . s(get_string(helper::reference_image($userid) === ''
    ? 'facereferencemissing' : 'facereferenceexists', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
