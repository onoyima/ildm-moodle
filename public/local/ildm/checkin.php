<?php
require(__DIR__ . '/../../config.php');

use local_ildm\capture_ui;
use local_ildm\helper;

// Geo-facial attendance: a person checks in to a scheduled session only while it is open,
// only from inside the session's venue, and (when the face check is on) only after the
// same live multi-pose face check used for quizzes matches their locked profile photo.

helper::require_feature('checkin');
$sessionid = optional_param('sessionid', 0, PARAM_INT);
$url = new moodle_url('/local/ildm/checkin.php');
$pageurl = $sessionid ? new moodle_url($url, ['sessionid' => $sessionid]) : $url;
helper::setup_page(get_string('checkin', 'local_ildm'), $pageurl, 'local/ildm:view');

$userid = (int)$USER->id;
$canmanage = has_capability('local/ildm:manage', context_system::instance());
$faceenabled = helper::enabled('faceapi');
$open = helper::open_sessions($userid);

$session = null;
$venue = null;
$already = false;
if ($sessionid) {
    if (!isset($open[$sessionid])) {
        redirect($url, get_string('sessionnotopen', 'local_ildm'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $session = $open[$sessionid];
    $venue = $DB->get_record('ildm_venue', ['id' => $session->venueid, 'enabled' => 1]);
    if (!$venue) {
        redirect($url, get_string('sessionnovenue', 'local_ildm'), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($faceenabled && helper::reference_image($userid) === '') {
        redirect(new moodle_url('/local/ildm/face.php', ['return' => $pageurl->out_as_local_url(false)]));
    }
    $already = $DB->record_exists('ildm_checkin', ['userid' => $userid, 'sessionid' => $sessionid, 'status' => 'verified']);
    $PAGE->requires->js(new moodle_url('/local/ildm/js/face_capture.js'));
}

$errors = [];
if ($session && !$already && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_sesskey();

    $latitude = (float)optional_param('latitude', 0, PARAM_RAW);
    $longitude = (float)optional_param('longitude', 0, PARAM_RAW);
    $accuracy = (float)optional_param('accuracy', 0, PARAM_RAW);
    $maxaccuracy = (float)helper::config('maxlocationaccuracy', 100);
    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 || ($latitude == 0 && $longitude == 0)) {
        $errors[] = helper::capture_string('invalidcoords');
    }
    if ($accuracy <= 0 || $accuracy > $maxaccuracy) {
        $errors[] = helper::capture_string('locationaccuracyfailed') . ' (' . number_format($accuracy, 0) . ' m reported).';
    }

    $images = [];
    $binary = '';
    if ($faceenabled) {
        foreach (helper::face_capture_steps() as $step) {
            $value = trim((string)optional_param($step['field'], '', PARAM_RAW));
            if ($value === '' || helper::decode_image($value) === '') {
                $errors[] = helper::capture_string('faceposesrequired');
                break;
            }
            if ($step['key'] === 'front') {
                $binary = helper::decode_image($value);
            }
            $images[] = ['pose' => $step['key'], 'image' => $value];
        }
    }

    if (!$errors) {
        $distance = helper::distance_km($latitude, $longitude, (float)$venue->latitude, (float)$venue->longitude);
        $inside = ($distance * 1000) <= (int)$venue->radius;

        $facestatus = 'notrequired';
        $facedistance = 0.0;
        $faceerror = '';
        if ($faceenabled) {
            $result = helper::verify_faces($images, $userid);
            $facestatus = $result['status'];
            $facedistance = (float)$result['distance'];
            $faceerror = (string)($result['error'] ?? '');
        }
        $facepassed = !$faceenabled || $facestatus === 'verified';
        $status = ($inside && $facepassed) ? 'verified' : 'failed';

        // Every genuine attempt is kept, pass or fail, so attendance records can be audited.
        $checkinid = $DB->insert_record('ildm_checkin', (object)[
            'userid' => $userid,
            'venueid' => (int)$venue->id,
            'courseid' => (int)$session->courseid,
            'cmid' => 0,
            'sessionid' => (int)$session->id,
            'sessionname' => substr($session->name, 0, 100),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'distance' => $distance,
            'status' => $status,
            'facestatus' => $facestatus,
            'facedistance' => $facedistance,
            'selfiefilename' => '',
            'timecreated' => time(),
        ]);
        if ($binary !== '') {
            $filename = 'selfie_' . $userid . '_' . $checkinid . '.jpg';
            get_file_storage()->create_file_from_string([
                'contextid' => context_user::instance($userid)->id,
                'component' => 'local_ildm',
                'filearea' => 'selfie',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $userid,
            ], $binary);
            $DB->set_field('ildm_checkin', 'selfiefilename', $filename, ['id' => $checkinid]);
        }
        \local_ildm\event\checkin_recorded::create_from_id($checkinid, $status)->trigger();

        if ($status === 'verified') {
            redirect($url, get_string('checkinverified', 'local_ildm', format_string($session->name)));
        }
        if (!$inside) {
            $errors[] = get_string('geofencefailed', 'local_ildm', number_format($distance, 2));
        }
        if (!$facepassed) {
            $key = 'facefailed';
            if (strpos($faceerror, 'no_face') === 0) {
                $key = 'faceerrornoface';
            } else if ($faceerror === 'blink_not_detected') {
                $key = 'faceerrorblink';
            } else if ($faceerror === 'duplicate_capture') {
                $key = 'faceerrorduplicate';
            }
            $errors[] = helper::capture_string($key);
        }
    }
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}

if ($session) {
    echo '<p><a href="' . s($url->out(false)) . '">&larr; ' . s(get_string('checkinbacktosessions', 'local_ildm')) . '</a></p>';
    echo '<h2 class="ildm-section-heading">' . s(format_string($session->name)) . '</h2>';
    echo '<p class="ildm-capture-intro">' . s(userdate($session->starttime) . ' – ' . userdate($session->endtime)) .
        ($session->courseid ? ' · ' . s(helper::course_name((int)$session->courseid)) : '') . '</p>';
    if ($already) {
        echo '<div class="alert alert-success">' . s(get_string('checkinalready', 'local_ildm')) . '</div>';
    } else {
        capture_ui::render($pageurl, [
            'steps' => $faceenabled ? helper::face_capture_steps() : [],
            'faceenabled' => $faceenabled,
            'geolocation' => true,
            'maxaccuracy' => (int)helper::config('maxlocationaccuracy', 100),
            'submitlabel' => get_string('recordattendance', 'local_ildm'),
            'cancelurl' => $url,
            'venue' => $venue,
            'intro' => get_string($faceenabled ? 'checkinintroface' : 'checkinintrolocation', 'local_ildm'),
            'status' => '',
        ]);
    }
} else {
    echo '<p>' . s(get_string('checkinsessionsdesc', 'local_ildm', (int)helper::config('checkin_early_minutes', 30))) . '</p>';
    if (!$open) {
        echo '<div class="alert alert-info">' . s(get_string('noopensessions', 'local_ildm')) . '</div>';
    } else {
        echo '<div class="ildm-tile-grid">';
        foreach ($open as $item) {
            $done = $DB->record_exists('ildm_checkin', ['userid' => $userid, 'sessionid' => $item->id, 'status' => 'verified']);
            $venuename = (string)$DB->get_field('ildm_venue', 'name', ['id' => $item->venueid]);
            echo '<div class="ildm-tile">';
            echo '<h3 class="ildm-tile-title mb-0">' . s(format_string($item->name)) . '</h3>';
            echo '<small class="ildm-tile-desc">' . s(userdate($item->starttime, get_string('strftimedatetimeshort'))) .
                ' – ' . s(userdate($item->endtime, get_string('strftimetime'))) . '</small>';
            echo '<small class="ildm-tile-desc">' . s($venuename) .
                ($item->courseid ? ' · ' . s(helper::course_name((int)$item->courseid)) : '') . '</small>';
            if ($done) {
                echo '<div>' . helper::status_badge('verified') . '</div>';
            } else {
                echo '<div><a class="btn btn-primary" href="' .
                    s((new moodle_url($url, ['sessionid' => $item->id]))->out(false)) . '">' .
                    s(get_string('checkinnow', 'local_ildm')) . '</a></div>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
}

$conditions = $canmanage ? [] : ['userid' => $userid];
$records = $DB->get_records('ildm_checkin', $conditions, 'timecreated DESC', '*', 0, 50);
if ($records) {
    echo '<h2 class="ildm-section-heading">' . s(get_string('checkins', 'local_ildm')) . '</h2>';
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('date', 'local_ildm')) . '</th>';
    if ($canmanage) {
        echo '<th>' . s(get_string('person', 'local_ildm')) . '</th>';
    }
    echo '<th>' . s(get_string('sessionname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('venue', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('distance', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('faceverification', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $record) {
        $venuename = $DB->get_field('ildm_venue', 'name', ['id' => $record->venueid]);
        echo '<tr>';
        echo '<td>' . s(userdate($record->timecreated)) . '</td>';
        if ($canmanage) {
            echo '<td>' . s(helper::user_name((int)$record->userid)) . '</td>';
        }
        echo '<td>' . s($record->sessionname) . '</td>';
        echo '<td>' . s($venuename) . '</td>';
        echo '<td>' . s(number_format((float)$record->distance, 3)) . '</td>';
        echo '<td>' . helper::status_badge($record->status) . '</td>';
        echo '<td>' . helper::status_badge($record->facestatus) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
