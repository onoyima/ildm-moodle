<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

// Links learning to performance: verified attendance, approved nominations, course
// completions and certificates next to each person's latest appraisal.
$url = new moodle_url('/local/ildm/performance.php');
helper::setup_page(get_string('performance', 'local_ildm'), $url, 'local/ildm:manage');

$appraisals = $DB->get_records('ildm_appraisal', null, 'timemodified DESC, id DESC', '*', 0, 5000);
$latest = [];
foreach ($appraisals as $appraisal) {
    if (!isset($latest[$appraisal->userid])) {
        $latest[$appraisal->userid] = $appraisal;
    }
}

function local_ildm_counts(string $sql, array $params = []): array {
    global $DB;
    $counts = [];
    foreach ($DB->get_records_sql($sql, $params) as $row) {
        $counts[(int)$row->userid] = (int)$row->total;
    }
    return $counts;
}
$attended = local_ildm_counts("SELECT userid, COUNT(DISTINCT sessionid) AS total FROM {ildm_checkin}
    WHERE status = 'verified' AND sessionid > 0 GROUP BY userid");
$nominated = local_ildm_counts("SELECT nomineeid AS userid, COUNT(1) AS total FROM {ildm_nomination}
    WHERE status = 'approved' GROUP BY nomineeid");
$completed = local_ildm_counts("SELECT userid, COUNT(1) AS total FROM {course_completions}
    WHERE timecompleted > 0 GROUP BY userid");
$certificates = $DB->get_manager()->table_exists('customcert_issues')
    ? local_ildm_counts("SELECT userid, COUNT(1) AS total FROM {customcert_issues} GROUP BY userid") : [];

$trained = [];
$untrained = [];
foreach ($latest as $userid => $appraisal) {
    if (!empty($attended[$userid]) || !empty($completed[$userid])) {
        $trained[] = (float)$appraisal->score;
    } else {
        $untrained[] = (float)$appraisal->score;
    }
}
$average = function(array $values): string {
    return $values ? number_format(array_sum($values) / count($values), 2) . ' (' . count($values) . ')' : '-';
};

\local_ildm\ui::header();
echo '<p>' . s(get_string('performancedesc', 'local_ildm')) . '</p>';
if (!$latest) {
    echo '<div class="alert alert-info">' . s(get_string('noappraisals', 'local_ildm')) . '</div>';
    \local_ildm\ui::footer();
    exit;
}

echo '<div class="ildm-tile-grid mb-3">';
foreach ([['avgscoretrained', $average($trained)], ['avgscoreuntrained', $average($untrained)]] as $tile) {
    echo '<div class="ildm-tile"><h3 class="ildm-tile-title mb-0">' . s(get_string($tile[0], 'local_ildm')) . '</h3>';
    echo '<p class="ildm-tile-desc display-6">' . s($tile[1]) . '</p></div>';
}
echo '</div>';

echo '<table class="table table-striped"><thead><tr>';
foreach (['person', 'appraisalperiod', 'appraisalrating', 'appraisalscore', 'verifiedattendance',
        'approvedtraining', 'completedcourses', 'certificatesissued'] as $key) {
    echo '<th>' . s(get_string($key, 'local_ildm')) . '</th>';
}
echo '</tr></thead><tbody>';
foreach ($latest as $userid => $appraisal) {
    echo '<tr>';
    echo '<td>' . s(helper::user_name((int)$userid)) . '</td>';
    echo '<td>' . s($appraisal->period) . '</td>';
    echo '<td>' . s($appraisal->rating) . '</td>';
    echo '<td>' . s(number_format((float)$appraisal->score, 2)) . '</td>';
    echo '<td>' . (int)($attended[$userid] ?? 0) . '</td>';
    echo '<td>' . (int)($nominated[$userid] ?? 0) . '</td>';
    echo '<td>' . (int)($completed[$userid] ?? 0) . '</td>';
    echo '<td>' . (int)($certificates[$userid] ?? 0) . '</td>';
    echo '</tr>';
}
echo '</tbody></table>';
\local_ildm\ui::footer();
