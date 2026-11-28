<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/proctoring.php');
helper::setup_page(get_string('proctoring', 'local_ildm'), $url, 'local/ildm:manage');

$venues = $DB->get_records('ildm_venue', ['enabled' => 1], 'name', 'id,name');
$moduleid = helper::quiz_module_id();
$quizzes = [];
if ($moduleid) {
    foreach ($DB->get_records('quiz', null, 'name', 'id,course,name') as $quiz) {
        $cmid = helper::quiz_cmid((int)$quiz->id);
        if (!$cmid) {
            continue;
        }
        $quizzes[$cmid] = (object)[
            'quiz' => $quiz,
            'config' => helper::proctor_config($cmid),
        ];
    }
}

$userids = $DB->get_fieldset_sql(
    "SELECT DISTINCT userid FROM {files} WHERE component = 'local_ildm' " .
    "AND filearea = 'facereference' AND filename <> '.'"
);
$users = $userids ? $DB->get_records_list('user', 'id', $userids, 'lastname,firstname') : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    set_config('face_profile_unlock_all', !empty($_POST['unlockall']) ? 1 : 0, 'local_ildm');
    $lifetime = (int)($_POST['tokenlifetime'] ?? 900);
    set_config('proctor_token_lifetime', max(60, min(86400, $lifetime)), 'local_ildm');

    // Per-quiz checks are now set in each quiz's own settings form (ILDM identity checks).

    $unlocks = isset($_POST['unlockuser']) && is_array($_POST['unlockuser']) ? $_POST['unlockuser'] : [];
    foreach ($users as $user) {
        $unlocked = !empty($unlocks[$user->id]);
        helper::set_profile_lock((int)$user->id, !$unlocked, (int)$USER->id);
    }

    redirect($url, get_string('quizsettingssaved', 'local_ildm'));
}

\local_ildm\ui::header();
echo '<p>' . s(get_string('proctoringdesc', 'local_ildm')) . '</p>';
echo '<div class="alert alert-info">' . s(get_string('proctoringperquiz', 'local_ildm')) . '</div>';
echo '<form method="post" action="' . s($url->out()) . '">';
echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';

echo '<h2 class="ildm-section-heading">' . s(get_string('quizsettings', 'local_ildm')) . '</h2>';
if (!$quizzes) {
    echo '<div class="alert alert-info">' . s(get_string('noquizzes', 'local_ildm')) . '</div>';
} else {
    echo '<div class="ildm-table-scroll"><table class="table"><thead><tr>';
    echo '<th>' . s(get_string('quiz', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('course', 'core')) . '</th>';
    echo '<th>' . s(get_string('faceverification', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('locationverification', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('quizvenue', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($quizzes as $cmid => $item) {
        $config = $item->config;
        $face = $config ? !empty($config->faceenabled) : false;
        $geofence = $config ? !empty($config->geofenceenabled) : false;
        $venueid = $config ? (int)$config->venueid : 0;

        echo '<tr>';
        echo '<td><strong>' . s($item->quiz->name) . '</strong></td>';
        echo '<td>' . s(helper::course_name((int)$item->quiz->course)) . '</td>';
        $venuename = ($geofence && isset($venues[$venueid])) ? $venues[$venueid]->name : '-';
        $editurl = new moodle_url('/course/modedit.php', ['update' => $cmid, 'return' => 1]);
        echo '<td>' . s(get_string($face ? 'yes' : 'no')) . '</td>';
        echo '<td>' . s(get_string($geofence ? 'yes' : 'no')) . '</td>';
        echo '<td>' . s($venuename) . ' <a class="ms-2" href="' . s($editurl->out(false)) . '">' .
            s(get_string('editquizchecks', 'local_ildm')) . '</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

echo '<div class="ildm-box">';
echo '<label for="tokenlifetime">' . s(get_string('proctortokenlifetime', 'local_ildm')) . '</label>';
echo '<input type="number" id="tokenlifetime" name="tokenlifetime" class="form-control" min="60" max="86400" value="' .
    (int)helper::config('proctor_token_lifetime', 900) . '">';
echo '</div>';

echo '<h2 class="ildm-section-heading">' . s(get_string('profilelocks', 'local_ildm')) . '</h2>';
echo '<p>' . s(get_string('profilelocksdesc', 'local_ildm')) . '</p>';
echo '<div class="ildm-box">';
echo '<label><input type="checkbox" class="form-check-input" name="unlockall"' .
    ((int)helper::config('face_profile_unlock_all', 0) === 1 ? ' checked' : '') . '> ' .
    s(get_string('unlockallprofiles', 'local_ildm')) . '</label>';
echo '</div>';

if (!$users) {
    echo '<div class="alert alert-info">' . s(get_string('noprofiles', 'local_ildm')) . '</div>';
} else {
    echo '<div class="ildm-table-scroll"><table class="table"><thead><tr>';
    echo '<th>' . s(get_string('person', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('unlocked', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($users as $user) {
        $locked = helper::profile_locked((int)$user->id);
        $name = trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
        echo '<tr>';
        echo '<td><strong>' . s($name) . '</strong></td>';
        echo '<td>' . s(get_string($locked ? 'locked' : 'unlocked', 'local_ildm')) . '</td>';
        echo '<td><input type="checkbox" class="form-check-input" name="unlockuser[' . $user->id . ']"' .
            (!$locked ? ' checked' : '') . ' aria-label="' . s(get_string('unlocked', 'local_ildm')) . '"></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

echo '<div class="form-actions"><button type="submit" class="btn btn-primary">' .
    s(get_string('savechanges')) . '</button></div>';
echo '</form>';
\local_ildm\ui::footer();
