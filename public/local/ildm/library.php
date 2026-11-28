<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

// Content library for all staff: browse and search training materials, programmes and reports.
$url = new moodle_url('/local/ildm/library.php');
helper::setup_page(get_string('library', 'local_ildm'), $url, 'local/ildm:view');
$context = context_system::instance();

$q = trim(optional_param('q', '', PARAM_TEXT));
$category = trim(optional_param('category', '', PARAM_TEXT));
$type = trim(optional_param('type', '', PARAM_ALPHANUMEXT));

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(' . $DB->sql_like('title', ':q1', false) . ' OR ' . $DB->sql_like('tags', ':q2', false) . ' OR ' .
        $DB->sql_like('category', ':q3', false) . ')';
    $like = '%' . $DB->sql_like_escape($q) . '%';
    $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
}
if ($category !== '') {
    $where[] = 'category = :category';
    $params['category'] = $category;
}
if ($type !== '') {
    $where[] = 'type = :type';
    $params['type'] = $type;
}
$items = $DB->get_records_select('ildm_content', implode(' AND ', $where), $params, 'category, title', '*', 0, 500);
$categories = $DB->get_fieldset_sql("SELECT DISTINCT category FROM {ildm_content} WHERE category <> '' ORDER BY category");
$types = $DB->get_fieldset_sql("SELECT DISTINCT type FROM {ildm_content} WHERE type <> '' ORDER BY type");
$fs = get_file_storage();

\local_ildm\ui::header();
echo '<p>' . s(get_string('librarydesc', 'local_ildm')) . '</p>';

echo '<form class="ildm-box d-flex flex-wrap gap-2 align-items-end mb-3" method="get" action="' . s($url->out(false)) . '">';
echo '<div class="flex-grow-1"><label class="form-label" for="ildm-q">' . s(get_string('search')) . '</label>';
echo '<input class="form-control" id="ildm-q" type="search" name="q" value="' . s($q) . '"></div>';
echo '<div><label class="form-label" for="ildm-cat">' . s(get_string('contentcategory', 'local_ildm')) . '</label>';
echo '<select class="form-select" id="ildm-cat" name="category"><option value="">' . s(get_string('all')) . '</option>';
foreach ($categories as $option) {
    echo '<option value="' . s($option) . '"' . ($option === $category ? ' selected' : '') . '>' . s($option) . '</option>';
}
echo '</select></div>';
echo '<div><label class="form-label" for="ildm-type">' . s(get_string('contenttype', 'local_ildm')) . '</label>';
echo '<select class="form-select" id="ildm-type" name="type"><option value="">' . s(get_string('all')) . '</option>';
foreach ($types as $option) {
    echo '<option value="' . s($option) . '"' . ($option === $type ? ' selected' : '') . '>' . s(ucfirst($option)) . '</option>';
}
echo '</select></div>';
echo '<div><button class="btn btn-primary" type="submit">' . s(get_string('search')) . '</button></div>';
echo '</form>';

if (!$items) {
    echo '<div class="alert alert-info">' . s(get_string('librarynoitems', 'local_ildm')) . '</div>';
} else {
    echo '<div class="ildm-tile-grid">';
    foreach ($items as $item) {
        echo '<div class="ildm-tile">';
        echo '<h3 class="ildm-tile-title mb-0">' . s($item->title) . '</h3>';
        $meta = array_filter([$item->category, $item->type ? ucfirst($item->type) : '']);
        if ($meta) {
            echo '<small class="ildm-tile-desc">' . s(implode(' · ', $meta)) . '</small>';
        }
        if ($item->tags !== '' && $item->tags !== null) {
            echo '<small class="ildm-tile-desc">' . s($item->tags) . '</small>';
        }
        echo '<div class="d-flex flex-wrap gap-2 mt-1">';
        if ($item->courseid && $DB->record_exists('course', ['id' => $item->courseid])) {
            echo '<a class="btn btn-sm btn-outline-secondary" href="' .
                s((new moodle_url('/course/view.php', ['id' => $item->courseid]))->out(false)) . '">' .
                s(helper::course_name((int)$item->courseid)) . '</a>';
        }
        if (!empty($item->url)) {
            echo '<a class="btn btn-sm btn-outline-secondary" href="' . s($item->url) .
                '" target="_blank" rel="noopener">' . s(get_string('libraryopenlink', 'local_ildm')) . '</a>';
        }
        foreach ($fs->get_area_files($context->id, 'local_ildm', 'content', $item->id, 'filename', false) as $file) {
            $fileurl = moodle_url::make_pluginfile_url($context->id, 'local_ildm', 'content', $item->id, '/',
                $file->get_filename(), true);
            echo '<a class="btn btn-sm btn-outline-primary" href="' . s($fileurl->out(false)) . '">' .
                s($file->get_filename()) . '</a>';
        }
        echo '</div></div>';
    }
    echo '</div>';
}
\local_ildm\ui::footer();
