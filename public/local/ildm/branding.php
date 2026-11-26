<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/branding.php');
helper::setup_page(get_string('branding', 'local_ildm'), $url, 'local/ildm:manage');

$form = new \local_ildm\form\branding_form(null, ['context' => context_system::instance()]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/ildm/index.php'));
} else if ($data = $form->get_data()) {
    set_config('sitename', trim($data->sitename));
    foreach (['tagline', 'primarycolour', 'secondarycolour', 'accentcolour', 'footertext'] as $key) {
        set_config($key, trim($data->{$key}), 'local_ildm');
    }
    set_config('showfooter', empty($data->showfooter) ? 0 : 1, 'local_ildm');

    $context = context_system::instance();
    $fs = get_file_storage();
    $areas = [
        'logo' => ['.png', '.jpg', '.jpeg'],
        'logocompact' => ['.png', '.jpg', '.jpeg'],
        'favicon' => ['image'],
    ];
    foreach ($areas as $area => $accepted) {
        $draftid = file_get_submitted_draft_itemid($area);
        file_save_draft_area_files($draftid, $context->id, 'core_admin', $area, 0,
            ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => $accepted]);
        $files = $fs->get_area_files($context->id, 'core_admin', $area, 0,
            'sortorder,filepath,filename', false);
        if ($files) {
            $file = reset($files);
            set_config($area, $file->get_filepath() . $file->get_filename(), 'core_admin');
        }
    }
    theme_reset_all_caches();
    redirect($url, get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('brandingdesc', 'local_ildm')) . '</p>';
$form->display();
\local_ildm\ui::footer();
