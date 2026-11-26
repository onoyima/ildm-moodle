<?php
/**
 * ILDM demo data seeder.
 *
 * Seeds a small, self-contained demo dataset across the implemented ILDM
 * screens so the admin can verify the workflows and the modern UI. Safe to
 * re-run: natural keys are updated and demo nomination/check-in rows are
 * replaced instead of duplicated.
 *
 * Usage:
 *   php local/ildm/cli/seed_demo.php
 *   php local/ildm/cli/seed_demo.php --force
 */

define('CLI_SCRIPT', true);

$configcandidates = [
    __DIR__ . '/../../../../config.php',       // Moodle 5 public/ layout.
    __DIR__ . '/../../../config.php',          // Legacy root layout.
    __DIR__ . '/../../../../public/config.php', // Alternate public config location.
];
$configfound = '';
foreach ($configcandidates as $configfile) {
    if (file_exists($configfile)) {
        require_once($configfile);
        $configfound = $configfile;
        break;
    }
}
if (!isset($CFG) || $configfound === '') {
    fwrite(STDERR, "Could not locate Moodle config.php. Tried:\n" . implode("\n", $configcandidates) . "\n");
    exit(1);
}

require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/calendar/lib.php');

$force = in_array('--force', $argv ?? [], true);
$seedversion = '20261126-demo-3';

if (!$force && (string)get_config('local_ildm', 'demoseedversion') === $seedversion) {
    echo "ILDM demo data is already seeded. Use --force to refresh it.\n";
    exit(0);
}

/** Print a CLI line. */
function seed_line(string $message): void {
    echo $message . PHP_EOL;
}

/** Find or create a manual demo user and keep its profile fields current. */
function seed_user(string $username, string $firstname, string $lastname, string $email, string $password): \stdClass {
    global $DB, $CFG;

    $user = $DB->get_record('user', [
        'username' => $username,
        'mnethostid' => $CFG->mnet_localhost_id,
    ], '*', IGNORE_MISSING);

    if (!$user) {
        $user = create_user_record($username, $password, 'manual');
        seed_line("  created user {$username}");
    }

    $DB->update_record('user', (object)[
        'id' => $user->id,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => $email,
        'password' => hash_internal_user_password($password),
        'auth' => 'manual',
        'confirmed' => 1,
        'suspended' => 0,
        'deleted' => 0,
        'timemodified' => time(),
    ]);

    return $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
}

/** Find or create the demo course. */
function seed_course(): \stdClass {
    global $DB;

    $course = $DB->get_record('course', ['shortname' => 'ILDMDEMO'], '*', IGNORE_MISSING);
    if ($course) {
        return $course;
    }

    $categoryid = (int)$DB->get_field_sql('SELECT MIN(id) FROM {course_categories}');
    $course = create_course((object)[
        'fullname' => 'ILDM Demo - Leadership Development Programme',
        'shortname' => 'ILDMDEMO',
        'category' => $categoryid ?: 1,
        'summary' => 'Demo course created by the ILDM seed script. Used to show nominations and scheduled sessions in the admin UI.',
        'summaryformat' => FORMAT_PLAIN,
        'format' => 'topics',
        'visible' => 1,
    ]);
    seed_line('  created demo course ILDMDEMO');

    return $course;
}

/** Insert or update a record using a natural key. */
function seed_upsert(string $table, array $match, \stdClass $record): int {
    global $DB;

    $existing = $DB->get_record($table, $match);
    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record($table, $record);
        return (int)$existing->id;
    }
    return (int)$DB->insert_record($table, $record);
}

seed_line('Seeding ILDM demo data into ' . $CFG->wwwroot);

$admin = get_admin();
$adminid = (int)$admin->id;
$now = time();

/* Users and course ------------------------------------------------------- */
seed_line('Users and course:');
$trainer = seed_user('ildmtrainer', 'Amina', 'Yusuf', 'amina.yusuf@example.invalid', 'DemoPass2026!');
$learner1 = seed_user('ildmlearner1', 'Chidi', 'Okafor', 'chidi.okafor@example.invalid', 'DemoPass2026!');
$learner2 = seed_user('ildmlearner2', 'Zanele', 'Dlamini', 'zanele.dlamini@example.invalid', 'DemoPass2026!');
$learner3 = seed_user('ildmlearner3', 'Mpho', 'Nkosi', 'mpho.nkosi@example.invalid', 'DemoPass2026!');
$course = seed_course();

/* Replace demo-only rows so repeated runs cannot duplicate them. --------- */
$DB->delete_records_select('ildm_nomination', $DB->sql_like('justification', ':pattern'), ['pattern' => 'DEMO:%']);
$DB->delete_records_select('ildm_checkin', $DB->sql_like('sessionname', ':pattern'), ['pattern' => 'DEMO:%']);

/* Venues ---------------------------------------------------------------- */
seed_line('Venues:');
$abuja = seed_upsert('ildm_venue', ['name' => 'Demo - Abuja Conference Centre'], (object)[
    'name' => 'Demo - Abuja Conference Centre',
    'latitude' => 9.0765,
    'longitude' => 7.3986,
    'radius' => 250,
    'enabled' => 1,
    'timecreated' => $now - 86400 * 30,
    'usermodified' => $adminid,
]);
$lagos = seed_upsert('ildm_venue', ['name' => 'Demo - Lagos Learning Hub'], (object)[
    'name' => 'Demo - Lagos Learning Hub',
    'latitude' => 6.5244,
    'longitude' => 3.3792,
    'radius' => 180,
    'enabled' => 1,
    'timecreated' => $now - 86400 * 25,
    'usermodified' => $adminid,
]);
seed_line("  venues: {$abuja}, {$lagos}");

/* Sessions -------------------------------------------------------------- */
seed_line('Sessions:');
$sessiondata = [
    ['DEMO: Leadership Foundations (Abuja)', $abuja, '+7 days 09:00', '+7 days 16:00', 30, 'scheduled'],
    ['DEMO: Performance Management (Lagos)', $lagos, '+14 days 10:00', '+14 days 15:00', 24, 'scheduled'],
    ['DEMO: Effective Communication (Abuja)', $abuja, '-10 days 09:00', '-10 days 13:00', 20, 'completed'],
];
$sessionids = [];
foreach ($sessiondata as $index => $session) {
    [$name, $venueid, $start, $end, $capacity, $status] = $session;
    $starttime = strtotime($start);
    $endtime = strtotime($end);
    $existing = $DB->get_record('ildm_session', ['name' => $name]);
    $eventid = $existing ? (int)$existing->eventid : 0;

    $event = (object)[
        'name' => $name,
        'description' => 'Demo session created by the ILDM seed script.',
        'format' => FORMAT_PLAIN,
        'courseid' => $course->id,
        'groupid' => 0,
        'userid' => 0,
        'eventtype' => 'ildm',
        'timestart' => $starttime,
        'timeduration' => max(0, $endtime - $starttime),
        'visible' => 1,
    ];
    try {
        if ($eventid) {
            $oldevent = \calendar_event::load($eventid);
            if ($oldevent) {
                $oldevent->delete();
            }
        }
        $created = \calendar_event::create($event, false);
        $eventid = $created ? (int)$created->id : 0;
    } catch (\Throwable $e) {
        $eventid = 0;
        seed_line('  calendar event skipped for ' . $name);
    }

    $sessionids[] = seed_upsert('ildm_session', ['name' => $name], (object)[
        'name' => $name,
        'courseid' => $course->id,
        'venueid' => $venueid,
        'trainerid' => $trainer->id,
        'starttime' => $starttime,
        'endtime' => $endtime,
        'capacity' => $capacity,
        'status' => $status,
        'eventid' => $eventid,
        'createdby' => $adminid,
        'timecreated' => $now - 86400 * 5 + $index,
        'timemodified' => $now,
    ]);
}
seed_line('  sessions: ' . count($sessionids));

/* Nominations ------------------------------------------------------------ */
seed_line('Nominations:');
$nominations = [
    [$learner1, 'approved', 185000, 'Succession planning for the operations team.', 'Approved for the current financial year.', '+20 days'],
    [$learner2, 'approved', 142500, 'Performance management refresher.', 'Budget confirmed by L&D.', '+27 days'],
    [$learner3, 'pending', 96000, 'Communication skills for new team leads.', '', '+34 days'],
    [$learner1, 'pending', 78000, 'Digital collaboration tools.', '', '+41 days'],
    [$learner2, 'rejected', 120000, 'Advanced data analytics.', 'Deferred to next financial year.', '+48 days'],
];
foreach ($nominations as $index => $nomination) {
    [$user, $status, $cost, $justification, $note, $plannedend] = $nomination;
    $DB->insert_record('ildm_nomination', (object)[
        'userid' => $adminid,
        'nomineeid' => $user->id,
        'courseid' => $course->id,
        'status' => $status,
        'plannedstart' => strtotime('+' . (13 + $index * 7) . ' days'),
        'plannedend' => strtotime($plannedend),
        'estimatedcost' => $cost,
        'justification' => 'DEMO: ' . $justification,
        'decisionnote' => $note === '' ? null : $note,
        'decidedby' => $status === 'pending' ? 0 : $adminid,
        'timecreated' => $now - 86400 * (12 - $index),
        'timemodified' => $now,
        'usermodified' => $adminid,
    ]);
}
seed_line('  nominations: ' . count($nominations));

/* Budget ---------------------------------------------------------------- */
seed_line('Budget lines:');
$budgets = [
    ['Leadership development', '2026/27', 750000, 327500],
    ['Compliance training', '2026/27', 420000, 188000],
    ['Digital skills', '2026/27', 300000, 96000],
    ['Venue and logistics', '2026/27', 250000, 143500],
];
foreach ($budgets as $budget) {
    [$category, $year, $amount, $spent] = $budget;
    seed_upsert('ildm_budget', ['category' => $category, 'financialyear' => $year], (object)[
        'category' => $category,
        'financialyear' => $year,
        'budget' => $amount,
        'spent' => $spent,
        'timecreated' => $now - 86400 * 40,
        'timemodified' => $now,
        'usermodified' => $adminid,
    ]);
}
seed_line('  budget lines: ' . count($budgets));

/* Check-ins ------------------------------------------------------------- */
seed_line('Check-ins:');
$checkins = [
    [$learner1, $abuja, 'DEMO: Leadership Foundations (Abuja)', 0.04, 'verified', 'verified', 0.28],
    [$learner2, $lagos, 'DEMO: Performance Management (Lagos)', 0.09, 'verified', 'verified', 0.34],
    [$learner3, $abuja, 'DEMO: Effective Communication (Abuja)', 0.31, 'verified', 'pending', 0],
    [$learner1, $lagos, 'DEMO: Performance Management (Lagos)', 1.82, 'failed', 'failed', 0.62],
];
foreach ($checkins as $index => $checkin) {
    [$user, $venue, $sessionname, $distance, $status, $facestatus, $facedistance] = $checkin;
    $DB->insert_record('ildm_checkin', (object)[
        'userid' => $user->id,
        'venueid' => $venue,
        'courseid' => $course->id,
        'sessionname' => $sessionname,
        'latitude' => $venue == $abuja ? 9.0768 : 6.5247,
        'longitude' => $venue == $abuja ? 7.3989 : 3.3795,
        'distance' => $distance,
        'status' => $status,
        'facestatus' => $facestatus,
        'facedistance' => $facedistance,
        'selfiefilename' => null,
        'timecreated' => $now - 86400 * 3 + $index * 3600,
    ]);
}
seed_line('  check-ins: ' . count($checkins));

/* Content repository ---------------------------------------------------- */
seed_line('Content repository:');
$content = [
    ['DEMO: Leadership Essentials Playbook', 'Leadership', 'Document', 'https://moodle.org/', 'leadership,playbook'],
    ['DEMO: Performance Management Microlearning', 'Performance', 'Video', 'https://moodle.org/', 'pms,review'],
    ['DEMO: Data Protection Essentials', 'Compliance', 'SCORM', 'https://moodle.org/', 'compliance,privacy'],
    ['DEMO: Collaboration Tools Guide', 'Digital', 'Link', 'https://moodle.org/', 'digital,tools'],
];
foreach ($content as $item) {
    [$title, $category, $type, $url, $tags] = $item;
    seed_upsert('ildm_content', ['title' => $title], (object)[
        'title' => $title,
        'courseid' => $course->id,
        'category' => $category,
        'type' => $type,
        'url' => $url,
        'tags' => $tags,
        'createdby' => $adminid,
        'timecreated' => $now - 86400 * 20,
        'timemodified' => $now,
    ]);
}
seed_line('  content items: ' . count($content));

/* Saved reports --------------------------------------------------------- */
seed_line('Saved reports:');
$reports = [
    ['DEMO: Approved nominations', 'ildm_nomination', '{"field":"status","value":"approved"}', '["nomineeid","courseid","status","estimatedcost"]'],
    ['DEMO: Verified attendance', 'ildm_checkin', '{"field":"status","value":"verified"}', '["userid","venueid","sessionname","distance"]'],
];
foreach ($reports as $report) {
    [$name, $target, $filters, $fields] = $report;
    seed_upsert('ildm_report', ['name' => $name], (object)[
        'name' => $name,
        'targettable' => $target,
        'filters' => $filters,
        'fields' => $fields,
        'ispublic' => 1,
        'createdby' => $adminid,
        'timecreated' => $now - 86400 * 10,
        'timemodified' => $now,
    ]);
}
seed_line('  reports: ' . count($reports));

/* Migration definition -------------------------------------------------- */
seed_line('Migration definition:');
seed_upsert('ildm_migration', ['name' => 'DEMO: Nominee CSV mapping'], (object)[
    'name' => 'DEMO: Nominee CSV mapping',
    'targettable' => 'ildm_nomination',
    'headers' => '["username","courseid","plannedstart","plannedend","estimatedcost","justification"]',
    'mapping' => '{"0":"nomineeid","1":"courseid","2":"plannedstart","3":"plannedend","4":"estimatedcost","5":"justification"}',
    'status' => 'draft',
    'processed' => 0,
    'errors' => null,
    'createdby' => $adminid,
    'timecreated' => $now - 86400 * 8,
    'timemodified' => $now,
]);
seed_line('  migration mappings: 1');

/* Integrations ---------------------------------------------------------- */
seed_line('Integrations:');
$integrations = [
    [
        'DEMO: Oracle HCM (not connected)', 'hcm',
        'https://hcm.example.invalid/api/employees',
        'Generic REST/OAuth2 connector available; add tenant URL and credentials, then enable.',
    ],
    [
        'DEMO: PMS (not connected)', 'pms',
        'https://pms.example.invalid/api/reviews',
        'Generic REST/OAuth2 connector available; add tenant URL and credentials, then enable.',
    ],
];
foreach ($integrations as $integration) {
    [$name, $type, $endpoint, $note] = $integration;
    $existing = $DB->get_record('ildm_integration', ['name' => $name]);
    $record = (object)[
        'name' => $name,
        'type' => $type,
        'endpoint' => $endpoint,
        'token' => null,
        'authmethod' => 'none',
        'tokenurl' => '',
        'clientid' => '',
        'clientsecret' => '',
        'oauthscope' => '',
        'method' => 'GET',
        'headers' => '["Accept: application/json"]',
        'payloadtemplate' => null,
        'recordspath' => 'records',
        'externalpath' => 'id',
        'successpath' => '',
        'fieldmap' => '{"username":"username","email":"email"}',
        'enabled' => 0,
        'interval' => 3600,
        'lasterror' => $note,
        'lastsync' => 0,
        'nextrun' => 0,
        'createdby' => $adminid,
        'timecreated' => $now - 86400 * 15,
        'timemodified' => $now,
    ];
    if ($existing) {
        $record->id = $existing->id;
    }
    try {
        \local_ildm\dynamic::save_integration($record);
    } catch (\Throwable $e) {
        seed_line('  ERROR saving integration "' . $name . '":');
        seed_line('    message:  ' . $e->getMessage());
        if (isset($e->debuginfo) && $e->debuginfo !== '') {
            seed_line('    debug:    ' . $e->debuginfo);
        }
        if (isset($e->errorcode) && $e->errorcode !== '') {
            seed_line('    code:     ' . $e->errorcode);
        }
        if (isset($e->a) && is_scalar($e->a)) {
            seed_line('    detail:   ' . (string)$e->a);
        }
        seed_line('    file:     ' . $e->getFile() . ':' . $e->getLine());
        seed_line('    trace:    ' . str_replace("\n", "\n              ", $e->getTraceAsString()));
        exit(1);
    }
}
seed_line('  integration configs: ' . count($integrations));

/* Training and support -------------------------------------------------- */
seed_line('Training and support:');
$training = [
    ['DEMO: Admin orientation to ILDM', 'Administrators', 'https://moodle.org/', 'Show the control centre, features and branding.', 'ready', 1],
    ['DEMO: Submitting a nomination', 'Managers and staff', 'https://moodle.org/', 'Walk through nomination submission and approval.', 'ready', 2],
    ['DEMO: Geofenced check-in guide', 'Trainers', 'https://moodle.org/', 'Explain venue radius, selfie and face matching.', 'planned', 3],
];
foreach ($training as $item) {
    [$title, $audience, $url, $notes, $status, $sortorder] = $item;
    seed_upsert('ildm_training', ['title' => $title], (object)[
        'title' => $title,
        'audience' => $audience,
        'url' => $url,
        'notes' => $notes,
        'status' => $status,
        'sortorder' => $sortorder,
        'timecreated' => $now - 86400 * 18,
        'timemodified' => $now,
    ]);
}
seed_line('  training items: ' . count($training));

$support = [
    ['DEMO: navigator cannot see ILDM menu', 'open', $adminid, 'Check local/ildm:view capability.'],
    ['DEMO: check-in pending face review', 'progress', $adminid, 'Reference image not uploaded for the learner.'],
    ['DEMO: branding colours applied', 'closed', $adminid, 'Theme switched to ILDM and caches purged.'],
];
foreach ($support as $ticket) {
    [$subject, $status, $owner, $notes] = $ticket;
    seed_upsert('ildm_support', ['subject' => $subject], (object)[
        'subject' => $subject,
        'status' => $status,
        'owner' => $owner,
        'notes' => $notes,
        'createdby' => $adminid,
        'timecreated' => $now - 86400 * 6,
        'timemodified' => $now,
    ]);
}
seed_line('  support tickets: ' . count($support));

/* Settings -------------------------------------------------------------- */
seed_line('Settings and theme:');
$settings = [
    'tagline' => 'Integrated Learning & Development Management',
    'footertext' => 'ILDM demo workspace - seeded for testing. Not a production deployment.',
    'showfooter' => 1,
    'currency' => 'NGN',
    'primarycolour' => '#0B4F6C',
    'secondarycolour' => '#123C4D',
    'accentcolour' => '#F4A261',
    'venue_lat' => 9.0765,
    'venue_lng' => 7.3986,
    'venue_radius' => 250,
    'venuelat' => 9.0765,
    'venuelng' => 7.3986,
    'venueradius' => 250,
    'feature_nominations' => 1,
    'feature_costs' => 1,
    'feature_checkin' => 1,
    'feature_dashboard' => 1,
];
foreach ($settings as $name => $value) {
    set_config($name, $value, 'local_ildm');
}
set_config('theme', 'ildm');
set_config('demoseedversion', $seedversion, 'local_ildm');
seed_line('  theme: ildm');
seed_line('  features: nominations, costs, check-in, dashboard enabled');

/* Summary --------------------------------------------------------------- */
seed_line('');
seed_line('ILDM demo seed complete. Counts now visible in admin:');
seed_line('  nominations: ' . $DB->count_records('ildm_nomination'));
seed_line('  venues:      ' . $DB->count_records('ildm_venue'));
seed_line('  sessions:    ' . $DB->count_records('ildm_session'));
seed_line('  check-ins:   ' . $DB->count_records('ildm_checkin'));
seed_line('  budget lines:' . $DB->count_records('ildm_budget'));
seed_line('  content:     ' . $DB->count_records('ildm_content'));
seed_line('  reports:     ' . $DB->count_records('ildm_report'));
seed_line('  training:    ' . $DB->count_records('ildm_training'));
seed_line('  support:     ' . $DB->count_records('ildm_support'));

purge_all_caches();
seed_line('  caches purged');
