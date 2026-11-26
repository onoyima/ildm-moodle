<?php
require(__DIR__ . '/../../config.php');

use local_ildm\helper;

$url = new moodle_url('/local/ildm/scope.php');
helper::setup_page(get_string('scopemap', 'local_ildm'), $url, 'local/ildm:view');

$context = context_system::instance();
$canmanage = has_capability('local/ildm:manage', $context);

$counts = [
    'nominations' => $DB->count_records('ildm_nomination'),
    'venues' => $DB->count_records('ildm_venue'),
    'sessions' => $DB->count_records('ildm_session'),
    'checkins' => $DB->count_records('ildm_checkin'),
    'budget' => $DB->count_records('ildm_budget'),
    'content' => $DB->count_records('ildm_content'),
    'reports' => $DB->count_records('ildm_report'),
    'migration' => $DB->count_records('ildm_migration'),
    'integrations' => $DB->count_records('ildm_integration'),
    'training' => $DB->count_records('ildm_training'),
    'support' => $DB->count_records('ildm_support'),
    'proctors' => $DB->count_records('ildm_quiz_proctor'),
    'profiles' => $DB->count_records_select('files',
        "component = 'local_ildm' AND filearea = 'facereference' AND filename <> '.'"),
];

$labels = [
    'branding.php' => 'branding',
    'features.php' => 'features',
    'proctoring.php' => 'proctoring',
    'plugins.php' => 'plugins',
    'nominations.php' => 'nominations',
    'sessions.php' => 'sessions',
    'venues.php' => 'venues',
    'checkin.php' => 'checkin',
    'face.php' => 'faceenrolment',
    'costs.php' => 'costs',
    'dashboard.php' => 'dashboard',
    'reports.php' => 'reports',
    'content.php' => 'contentrepositorypage',
    'migration.php' => 'migration',
    'integrations.php' => 'integrations',
    'rollout.php' => 'rollout',
];

/**
 * Render a small status badge.
 */
function ildm_scope_badge(string $status): string {
    $classes = [
        'scopeimplemented' => 'success',
        'scopepartial' => 'warning',
        'scopenotimplemented' => 'danger',
        'scopefeatureoff' => 'secondary',
    ];
    $class = $classes[$status] ?? 'secondary';
    return '<span class="badge ildm-badge ildm-badge-' . $class . '">' .
        s(get_string($status, 'local_ildm')) . '</span>';
}

// [area, page, capability, feature gate, status string, demo data, what to check]
$rows = [
    ['Branding and theme', 'branding.php', 'local/ildm:manage', null, 'scopeimplemented',
        'Tagline and colours seeded; theme set to ILDM.',
        'Change a colour, save, reload the page, then restore it.'],
    ['Features and plugins', 'features.php', 'local/ildm:manage', null, 'scopeimplemented',
        'Nominations, costs, check-in and dashboard enabled.',
        'Toggle a feature off/on and watch the sidebar links change.'],
    ['Plugin readiness checklist', 'plugins.php', 'local/ildm:manage', null, 'scopeimplemented',
        'Required/recommended plugin catalogue.',
        'Review which deliverables are installed and which need a plugin.'],
    ['Training nominations and approvals', 'nominations.php', 'local/ildm:view', 'nominations', 'scopeimplemented',
        $counts['nominations'] . ' nominations: approved, pending, rejected.',
        'Open a pending nomination and approve or reject it; the status badge changes.'],
    ['Training sessions and calendar', 'sessions.php', 'local/ildm:manage', null, 'scopeimplemented',
        $counts['sessions'] . ' sessions with venue, trainer and capacity.',
        'Edit a session and save; a calendar event is created/updated.'],
    ['Attendance venues', 'venues.php', 'local/ildm:manage', 'checkin', 'scopeimplemented',
        $counts['venues'] . ' venues with coordinates and radius.',
        'Edit the Abuja venue radius, then use it in a check-in.'],
    ['Geofenced check-in', 'checkin.php', 'local/ildm:view', 'checkin', 'scopeimplemented',
        $counts['checkins'] . ' check-ins with distance and status.',
        'Choose a venue, click Capture, allow location and camera, then submit. Accuracy above the configured limit is rejected; browser location needs localhost or HTTPS.'],
    ['Face enrolment / image upload', 'face.php', 'local/ildm:view', null, 'scopeimplemented',
        $counts['profiles'] . ' saved reference images. Your account: ' .
        (helper::reference_image((int)$USER->id) === '' ? 'no image' : 'image saved') . '.',
        'Upload a JPG/PNG at least 96x96 px. After the first upload the image is locked until an administrator unlocks it globally or for you.'],
    ['Login identity face check', 'login_face.php', 'local/ildm:view', 'faceprofile', 'scopeimplemented',
        'Session-based six-pose webcam check against the saved profile image; administrators bypass the gate.',
        'Log in as a demo learner, work in a bright place, follow forward/left/right/up/down/blink poses, then confirm. Every pose is verified before Moodle continues.'],
    ['Per-quiz face and venue gate', 'proctoring.php', 'local/ildm:manage', null, 'scopeimplemented',
        $counts['proctors'] . ' configured quizzes; ' . $counts['venues'] . ' venues available.',
        'Tick face and/or venue checks for a quiz, then open the quiz URL directly. The captured poses and location are verified before the attempt starts.'],
    ['Passport photo sample and upload preview', 'face.php', 'local/ildm:view', null, 'scopeimplemented',
        'One fictional passport-style JPG is shown on the Face enrolment page.',
        'Compare the sample with your own selection; the selected file previews before you save. Use a real front-facing photo for reliable face matching.'],
    ['Enrolled course access identity gate', null, null, 'faceprofile', 'scopepartial',
        'Profile image and login face check run on dashboard, course and quiz entry pages.',
        'Open a course as a learner without a profile image or face check; you are redirected first. Venue geofencing is selected per quiz.'],
    ['Budget and cost tracking', 'costs.php', 'local/ildm:manage', 'costs', 'scopeimplemented',
        $counts['budget'] . ' budget lines with spend and remaining.',
        'Edit a budget line and confirm the totals recalculate.'],
    ['Reporting dashboard', 'dashboard.php', 'local/ildm:view', 'dashboard', 'scopeimplemented',
        'Live counts and approval/attendance percentages.',
        'Approve a nomination or add a check-in, then reload to see the numbers move.'],
    ['Saved reports and CSV export', 'reports.php', 'local/ildm:manage', null, 'scopeimplemented',
        $counts['reports'] . ' runnable demo reports.',
        'Click Run on a demo report, then click CSV to download it.'],
    ['Content repository', 'content.php', 'local/ildm:manage', null, 'scopepartial',
        $counts['content'] . ' inventory items.',
        'Add/edit an item. This is a link-based inventory, not a real content library.'],
    ['CSV data migration', 'mapping', 'local/ildm:manage', null, 'scopeimplemented',
        $counts['migration'] . ' demo mapping definition.',
        'Open the demo mapping to see headers mapped to ILDM fields; upload a CSV to import.'],
    ['External integrations', 'integrations.php', 'local/ildm:manage', null, 'scopepartial',
        $counts['integrations'] . ' disabled demo configs (HCM/PMS).',
        'REST CRUD, JSON mapping and OAuth2 client credentials work. Add tenant details before using Run.'],
    ['Training and support register', 'rollout.php', 'local/ildm:manage', null, 'scopepartial',
        $counts['training'] . ' training items, ' . $counts['support'] . ' support tickets.',
        'Add/edit a training item or support ticket. These are admin registers, not a full rollout workflow.'],
    ['Certificates', 'features.php', 'local/ildm:manage', 'certificates', 'scopepartial',
        'mod_customcert 5.3.5 is installed; ILDM certificate automation is not wired yet.',
        'Enable Certificates in Features, then add a Custom certificate activity in a course.'],
    ['Oracle HCM live sync', 'integrations.php', 'local/ildm:manage', null, 'scopepartial',
        'Generic REST/OAuth2 connector implemented; no tenant credentials are seeded.',
        'Create an HCM integration with token URL, client ID/secret, endpoint and field map, then click Run.'],
    ['PMS live sync', 'integrations.php', 'local/ildm:manage', null, 'scopepartial',
        'Generic REST/OAuth2 connector implemented; no tenant credentials are seeded.',
        'Create a PMS integration with token URL, client ID/secret, endpoint and field map, then click Run.'],
];

$statuscounts = [
    'scopeimplemented' => 0,
    'scopepartial' => 0,
    'scopenotimplemented' => 0,
    'scopefeatureoff' => 0,
];
foreach ($rows as $row) {
    $statuscounts[$row[4]] = ($statuscounts[$row[4]] ?? 0) + 1;
}

\local_ildm\ui::header();
echo '<p class="lead">' . s(get_string('scopemapdesc', 'local_ildm')) . '</p>';

echo '<h2 class="ildm-section-heading">' . s(get_string('scopeddemoheading', 'local_ildm')) . '</h2>';
echo '<div class="ildm-tile-grid">';
$summary = [
    ['Nominations', $counts['nominations']],
    ['Venues', $counts['venues']],
    ['Sessions', $counts['sessions']],
    ['Check-ins', $counts['checkins']],
    ['Budget lines', $counts['budget']],
    ['Reports', $counts['reports']],
    ['Proctored quizzes', $counts['proctors']],
    ['Profile images', $counts['profiles']],
];
foreach ($summary as $item) {
    echo '<div class="ildm-tile"><span class="ildm-tile-title">' . s($item[0]) . '</span>';
    echo '<span class="ildm-tile-desc display-6">' . s($item[1]) . '</span></div>';
}
echo '</div>';

echo '<h2 class="ildm-section-heading">' . s(get_string('scopemap', 'local_ildm')) . '</h2>';
echo '<div class="ildm-scope-legend">';
foreach ($statuscounts as $status => $count) {
    echo '<span class="ildm-scope-legend-item">' . ildm_scope_badge($status) .
        '<strong>' . (int)$count . '</strong></span>';
}
echo '</div>';

echo '<div class="ildm-card-grid ildm-scope-grid">';
foreach ($rows as $row) {
    [$area, $page, $capability, $feature, $status, $data, $check] = $row;

    if ($page === 'mapping') {
        $pagehtml = s(get_string('migration', 'local_ildm')) . ' / ' . s(get_string('preview', 'local_ildm'));
    } else if ($page !== null && ($capability === null || has_capability($capability, $context)) &&
        ($feature === null || helper::enabled($feature))) {
        $link = new moodle_url('/local/ildm/' . $page);
        $pagehtml = '<a href="' . s($link->out()) . '">' .
            s(get_string($labels[$page], 'local_ildm')) . '</a>';
    } else if ($page !== null && $feature !== null && !helper::enabled($feature)) {
        $pagehtml = s(get_string('scopefeatureoff', 'local_ildm'));
    } else {
        $pagehtml = '-';
    }

    echo '<article class="ildm-card ildm-scope-card">';
    echo '<div class="ildm-scope-card-head">';
    echo '<h3 class="ildm-scope-card-title">' . s($area) . '</h3>';
    echo ildm_scope_badge($status);
    echo '</div>';
    echo '<div class="ildm-scope-card-link">' . s(get_string('scopepage', 'local_ildm')) . ': ' .
        $pagehtml . '</div>';
    echo '<dl class="ildm-scope-card-meta">';
    echo '<dt>' . s(get_string('scopedata', 'local_ildm')) . '</dt><dd>' . s($data) . '</dd>';
    echo '<dt>' . s(get_string('scopehowtotest', 'local_ildm')) . '</dt><dd>' . s($check) . '</dd>';
    echo '</dl>';
    echo '</article>';
}
echo '</div>';
\local_ildm\ui::footer();
