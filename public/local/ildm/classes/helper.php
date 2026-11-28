<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

class helper {
    public static function config(string $name, $default = null) {
        $value = get_config('local_ildm', $name);
        return $value === false ? $default : $value;
    }

    public static function enabled(string $feature): bool {
        $defaults = [
            'nominations' => 1,
            'costs' => 1,
            'checkin' => 1,
            'dashboard' => 1,
            'certificates' => 0,
            'hcm' => 0,
            'faceapi' => 0,
            'faceprofile' => 1,
        ];
        $value = self::config('feature_' . $feature, $defaults[$feature] ?? 0);
        return (bool)$value;
    }

    public static function require_feature(string $feature): void {
        if (!self::enabled($feature)) {
            throw new \moodle_exception('featuredisabled', 'local_ildm');
        }
    }

    public static function setup_page(string $title, \moodle_url $url, string $capability = 'local/ildm:view'): void {
        global $PAGE;

        require_login();
        $context = \context_system::instance();
        require_capability($capability, $context);
        $PAGE->set_context($context);
        $PAGE->set_url($url);
        $PAGE->set_title($title);
        $PAGE->set_heading($title);
        $PAGE->set_pagelayout('standard');
        $PAGE->add_body_class('ildm-page');
    }

    public static function status_badge(string $status): string {
        $map = [
            'pending' => 'secondary',
            'approved' => 'success',
            'rejected' => 'danger',
            'verified' => 'success',
            'failed' => 'danger',
        ];
        $colour = $map[$status] ?? 'secondary';
        return '<span class="badge ildm-badge ildm-badge-' . $colour . '">' . s(ucfirst($status)) . '</span>';
    }

    public static function format_money($value): string {
        $currency = self::config('currency', 'USD');
        return s($currency . ' ' . number_format((float)$value, 2));
    }

    public static function distance_km(float $lat1, float $lon1, float $lat2, float $lon2): float {
        $radius = 6371.0;
        $dlat = deg2rad($lat2 - $lat1);
        $dlon = deg2rad($lon2 - $lon1);
        $a = sin($dlat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dlon / 2) ** 2;
        return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function plugin_installed(string $component): bool {
        $parts = explode('_', $component, 2);
        if (count($parts) !== 2) {
            return false;
        }
        return array_key_exists($parts[1], \core_component::get_plugin_list($parts[0]));
    }

    public static function user_name(int $userid): string {
        global $DB;
        $user = $DB->get_record('user', ['id' => $userid], 'firstname,lastname,username');
        if (!$user) {
            return '-';
        }
        return trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
    }

    public static function course_name(int $courseid): string {
        global $DB;
        $course = $DB->get_record('course', ['id' => $courseid], 'fullname');
        return $course ? $course->fullname : '-';
    }

    /**
     * Return raw image bytes from raw binary, base64 or data URI input.
     *
     * @param mixed $data Raw binary, base64, or data URI image data.
     * @return string Raw bytes, or the original value when no image is detected.
     */
    public static function image_bytes($data): string {
        $value = is_string($data) ? $data : (string)$data;

        if (preg_match('#^data:image/(?:jpeg|jpg|png);base64,(.+)$#s', trim($value), $matches)) {
            $decoded = base64_decode(preg_replace('/\s+/', '', $matches[1]), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        // File uploads supply raw bytes; base64_decode() must not be used on them.
        if (self::has_image_signature($value)) {
            return $value;
        }

        $candidate = trim($value);
        if ($candidate !== '' && preg_match('/^[A-Za-z0-9+\/=\s]+$/', $candidate)) {
            $decoded = base64_decode(preg_replace('/\s+/', '', $candidate), true);
            if ($decoded !== false && self::has_image_signature($decoded)) {
                return $decoded;
            }
        }

        return $value;
    }

    /** True when the bytes begin with a JPEG or PNG signature. */
    protected static function has_image_signature(string $binary): bool {
        return strncmp($binary, "\xFF\xD8\xFF", 3) === 0 ||
            strncmp($binary, "\x89PNG\r\n\x1a\n", 8) === 0;
    }

    /** Explain why raw image bytes were rejected. */
    protected static function image_binary_failure_reason(string $binary): string {
        if (!self::has_image_signature($binary)) {
            return 'not valid image data';
        }
        $length = strlen($binary);
        if ($length < 64) {
            return 'file is only ' . $length . ' bytes (minimum 64 bytes)';
        }
        if ($length > 10 * 1024 * 1024) {
            return 'file is larger than 10 MB';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($binary);
        if (!in_array($mime, ['image/jpeg', 'image/jpg', 'image/png'], true)) {
            return 'detected type is ' . $mime . '; use JPG or PNG';
        }
        $info = @getimagesizefromstring($binary);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return 'image could not be decoded';
        }
        if ($info[0] < 96 || $info[1] < 96) {
            return 'image is ' . $info[0] . 'x' . $info[1] . ' px (minimum 96x96 px)';
        }
        return '';
    }

    /**
     * Explain why an uploaded image was rejected, for admin diagnostics.
     *
     * @param mixed $data Raw binary, base64, or data URI image data.
     * @return string Empty string when the image is acceptable.
     */
    public static function image_failure_reason($data): string {
        return self::image_binary_failure_reason(self::image_bytes($data));
    }

    public static function decode_image($data): string {
        $binary = self::image_bytes($data);
        if ($binary === '' || self::image_binary_failure_reason($binary) !== '') {
            return '';
        }
        $source = @imagecreatefromstring($binary);
        if (!$source) {
            return '';
        }
        imagedestroy($source);
        return $binary;
    }

    public static function normalise_jpeg(string $binary): string {
        $source = @imagecreatefromstring($binary);
        if (!$source) {
            return '';
        }
        ob_start();
        imagejpeg($source, null, 90);
        $output = (string)ob_get_clean();
        imagedestroy($source);
        return $output;
    }

    public static function reference_image(int $userid): string {
        $fs = get_file_storage();
        $context = \context_user::instance($userid);
        $file = $fs->get_file($context->id, 'local_ildm', 'facereference', 0, '/', 'face_' . $userid . '.jpg');
        if (!$file) {
            return '';
        }
        return 'data:image/jpeg;base64,' . base64_encode($file->get_content());
    }

    /**
     * Capture-screen text with built-in English defaults.
     *
     * These strings are deliberately served from this method rather than the
     * Moodle language cache. A stale language cache otherwise shows raw
     * [[stringid]] tokens or older wording on the identity capture screens
     * until every cache is purged.
     *
     * @param string $key Language string key.
     * @return string
     */
    public static function capture_string(string $key): string {
        $defaults = [
            'loginfaceverify' => 'Confirm your identity',
            'loginfacefailed' => 'Face verification failed. Ask an administrator if you need your profile image unlocked.',
            'loginfacedesc' => 'Work in a bright place, keep your face clear and uncovered, and complete every posed capture. All poses are checked against your saved passport-style photo before you continue.',
            'startfacecapture' => 'Start camera and capture poses',
            'capturelocation' => 'Capture location',
            'capturepose' => 'Capture',
            'restartfacecapture' => 'Start again',
            'facecaptureguide' => 'Live identity check',
            'facecaptureguidedesc' => 'Move to a bright, evenly lit place. Keep your face clear and uncovered. Each capture is checked against your saved passport-style photo, so follow the instructions in order.',
            'facecapturestartprompt' => 'Start the camera, then follow each pose instruction.',
            'facecapturethumbsempty' => 'No poses captured yet.',
            'facelivepreview' => 'Live camera preview',
            'faceposefront' => 'Face forward',
            'faceposefrontinstruction' => 'Look straight at the camera with your eyes open.',
            'faceposeleft' => 'Turn left',
            'faceposeleftinstruction' => 'Turn your head slowly to your left, then hold still.',
            'faceposeright' => 'Turn right',
            'faceposerightinstruction' => 'Turn your head slowly to your right, then hold still.',
            'faceposeup' => 'Look up',
            'faceposeupinstruction' => 'Tilt your head gently upward, keeping your face in frame.',
            'faceposedown' => 'Look down',
            'faceposedowninstruction' => 'Tilt your head gently downward, keeping your face in frame.',
            'faceposeblink' => 'Blink',
            'faceposeblinkinstruction' => 'Blink twice, then keep both eyes closed for the capture.',
            'faceposesrequired' => 'Complete every face capture step before verifying.',
            'faceerrornoface' => 'Your face was not clear enough in one or more captures. Move to a brighter place, keep your face uncovered, and try again.',
            'faceerrorblink' => 'The blink capture did not show closed eyes. Blink twice, then keep both eyes closed when you capture.',
            'faceerrorduplicate' => 'The captures were too similar. Follow each pose instruction and capture again.',
            'verifyandstart' => 'Verify and start quiz',
            'quizgatedesc' => 'Complete the location and posed face checks below to start your quiz attempt.',
            'locationrequired' => 'A captured location is required.',
            'venuerequired' => 'Select an allowed venue.',
            'locationaccuracyfailed' => 'Location accuracy is too low. Try again near a window or outdoors.',
            'invalidcoords' => 'The captured coordinates are invalid.',
            'geofencefailed' => 'You are not inside the allowed venue radius.',
            'verificationpassed' => 'Verification passed',
            'faceverified' => 'Face verified',
            'facefailed' => 'Face verification failed',
            'quizgate' => 'Verify before quiz',
            'venue' => 'Venue',
        ];
        return $defaults[$key] ?? get_string($key, 'local_ildm');
    }

    /**
     * Ordered live-capture poses used by the login and quiz identity checks.
     *
     * @return array<int, array{key: string, field: string, label: string, instruction: string}>
     */
    public static function face_capture_steps(): array {
        $steps = [
            ['front', 'selfiedata', 'faceposefront', 'faceposefrontinstruction'],
            ['left', 'pose_left', 'faceposeleft', 'faceposeleftinstruction'],
            ['right', 'pose_right', 'faceposeright', 'faceposerightinstruction'],
            ['up', 'pose_up', 'faceposeup', 'faceposeupinstruction'],
            ['down', 'pose_down', 'faceposedown', 'faceposedowninstruction'],
            ['blink', 'pose_blink', 'faceposeblink', 'faceposeblinkinstruction'],
        ];
        $result = [];
        foreach ($steps as $step) {
            $result[] = [
                'key' => $step[0],
                'field' => $step[1],
                'label' => self::capture_string($step[2]),
                'instruction' => self::capture_string($step[3]),
            ];
        }
        return $result;
    }

    /**
     * Verify a set of posed selfies against the user's stored reference image.
     *
     * @param array $images List of ['pose' => string, 'image' => data URL] entries.
     * @param int $userid Moodle user id.
     * @return array{status: string, distance: float, error: string}
     */
    public static function verify_faces(array $images, int $userid): array {
        $images = array_values(array_filter($images, function($entry) {
            return is_array($entry) && !empty($entry['image']);
        }));
        if (!$images) {
            return ['status' => 'pending', 'distance' => 0.0, 'error' => ''];
        }

        $reference = self::reference_image($userid);
        if ($reference === '') {
            return ['status' => 'pending', 'distance' => 0.0, 'error' => ''];
        }
        $url = trim((string)self::config('face_api_url', 'http://face:8000/verify'));
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['status' => 'pending', 'distance' => 0.0, 'error' => ''];
        }
        $token = trim((string)self::config('face_api_token', ''));
        $curl = new \curl();
        $curl->setHeader('Content-Type: application/json');
        if ($token !== '') {
            $curl->setHeader('Authorization: Bearer ' . $token);
        }
        $response = $curl->post($url, json_encode([
            'userid' => $userid,
            'images' => $images,
            'reference' => $reference,
            'tolerance' => (float)self::config('face_tolerance', 0.6),
        ]), ['timeout' => 30]);
        if ($response === false || $curl->get_errno()) {
            return ['status' => 'pending', 'distance' => 0.0, 'error' => ''];
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return ['status' => 'pending', 'distance' => 0.0, 'error' => ''];
        }
        $verified = $decoded['verified'] ?? ($decoded['match'] ?? false);
        return [
            'status' => $verified ? 'verified' : 'failed',
            'distance' => isset($decoded['distance']) ? (float)$decoded['distance'] : 0.0,
            'error' => isset($decoded['error']) ? (string)$decoded['error'] : '',
        ];
    }

    /**
     * Backwards-compatible single-image verification.
     *
     * @param string|array $image Data URL, or a list of posed captures.
     * @param int $userid Moodle user id.
     * @return array{status: string, distance: float, error: string}
     */
    public static function verify_face($image, int $userid): array {
        if (is_array($image)) {
            return self::verify_faces($image, $userid);
        }
        return self::verify_faces([['pose' => 'front', 'image' => (string)$image]], $userid);
    }

    /** Moodle module id for mod_quiz, or zero when the quiz module is absent. */
    public static function quiz_module_id(): int {
        global $DB;
        return (int)$DB->get_field('modules', 'id', ['name' => 'quiz']);
    }

    /** Course-module id for a quiz instance, or zero when it is missing. */
    public static function quiz_cmid(int $quizid): int {
        global $DB;
        $moduleid = self::quiz_module_id();
        if (!$moduleid) {
            return 0;
        }
        return (int)$DB->get_field('course_modules', 'id', ['module' => $moduleid, 'instance' => $quizid]);
    }

    /** Admin proctoring settings for one course module. */
    public static function proctor_config(int $cmid): ?\stdClass {
        global $DB;
        $config = $DB->get_record('ildm_quiz_proctor', ['cmid' => $cmid]);
        return $config ?: null;
    }

    /** True when a user may replace their saved reference image. */
    public static function profile_locked(int $userid): bool {
        global $DB;
        if ((int)self::config('face_profile_unlock_all', 0) === 1) {
            return false;
        }
        $row = $DB->get_record('ildm_face_lock', ['userid' => $userid], 'locked');
        return !$row || (int)$row->locked === 1;
    }

    /**
     * Create, update or remove a quiz's identity-check settings.
     */
    public static function save_proctor_config(int $cmid, int $courseid, bool $face, bool $geofence, int $venueid): void {
        global $DB, $USER;
        if (!$cmid) {
            return;
        }
        $config = self::proctor_config($cmid);
        if (!$face && !$geofence) {
            if ($config) {
                $DB->delete_records('ildm_quiz_proctor', ['cmid' => $cmid]);
            }
            return;
        }
        $now = time();
        $record = (object)[
            'cmid' => $cmid,
            'courseid' => $courseid,
            'faceenabled' => $face ? 1 : 0,
            'geofenceenabled' => $geofence ? 1 : 0,
            'venueid' => $geofence ? $venueid : 0,
            'timemodified' => $now,
            'usermodified' => (int)$USER->id,
        ];
        if ($config) {
            $record->id = $config->id;
            $DB->update_record('ildm_quiz_proctor', $record);
        } else {
            $record->createdby = (int)$USER->id;
            $record->timecreated = $now;
            $DB->insert_record('ildm_quiz_proctor', $record);
        }
    }

    /**
     * Scheduled sessions open for check-in right now that this person may attend
     * (enrolled in the session's course, or the session has no course).
     *
     * @return \stdClass[] keyed by session id
     */
    public static function open_sessions(int $userid): array {
        global $DB;
        $now = time();
        $early = max(0, (int)self::config('checkin_early_minutes', 30)) * 60;
        $sessions = $DB->get_records_select('ildm_session',
            "status <> 'cancelled' AND venueid > 0 AND starttime <= :start AND endtime >= :now",
            ['start' => $now + $early, 'now' => $now], 'starttime');
        $open = [];
        foreach ($sessions as $session) {
            if ($session->courseid) {
                $course = $DB->get_record('course', ['id' => $session->courseid], 'id');
                if (!$course || !is_enrolled(\context_course::instance($course->id), $userid, '', true)) {
                    continue;
                }
            }
            $open[$session->id] = $session;
        }
        return $open;
    }

    /** File options for training materials in the content library. */
    public static function content_file_options(): array {
        return ['subdirs' => 0, 'maxfiles' => 20, 'maxbytes' => 0, 'accepted_types' => '*'];
    }

    /** True when the current user raised the nomination or is its nominee. */
    public static function is_own_nomination(\stdClass $record): bool {
        global $USER;
        return (int)$record->userid === (int)$USER->id || (int)$record->nomineeid === (int)$USER->id;
    }

    /**
     * Copy the verified ILDM reference photo into the user's Moodle profile picture,
     * so the picture shown across Moodle is the one the face lock protects.
     */
    public static function sync_profile_picture(int $userid, string $binary): bool {
        global $CFG, $DB;
        if ($binary === '') {
            return false;
        }
        require_once($CFG->libdir . '/gdlib.php');
        $tmp = make_request_directory() . '/ildm_face_' . $userid . '.jpg';
        file_put_contents($tmp, $binary);
        $picture = process_new_icon(\context_user::instance($userid), 'user', 'icon', 0, $tmp);
        @unlink($tmp);
        if (!$picture) {
            return false;
        }
        $DB->set_field('user', 'picture', $picture, ['id' => $userid]);
        return true;
    }

    /**
     * While face profiles are on, users must not change their Moodle profile picture
     * themselves (profile edit page or web service), otherwise the ILDM lock is pointless.
     * Moodle's own "disableuserimages" setting does exactly that; the previous value is
     * remembered and restored when face profiles are turned off.
     */
    public static function apply_picture_lock(bool $faceprofileenabled): void {
        global $CFG;
        $previous = get_config('local_ildm', 'prev_disableuserimages');
        if ($faceprofileenabled) {
            if ($previous === false) {
                set_config('prev_disableuserimages', empty($CFG->disableuserimages) ? 0 : 1, 'local_ildm');
            }
            set_config('disableuserimages', 1);
        } else if ($previous !== false) {
            set_config('disableuserimages', (int)$previous);
            unset_config('prev_disableuserimages', 'local_ildm');
        }
    }

    /** Persist a per-user profile image lock. */
    public static function set_profile_lock(int $userid, bool $locked, int $unlockedby = 0): void {
        global $DB;
        $now = time();
        $row = $DB->get_record('ildm_face_lock', ['userid' => $userid]);
        $data = (object)[
            'userid' => $userid,
            'locked' => $locked ? 1 : 0,
            'unlockedby' => $unlockedby,
            'timemodified' => $now,
        ];
        if ($row) {
            $data->id = $row->id;
            $DB->update_record('ildm_face_lock', $data);
        } else {
            $DB->insert_record('ildm_face_lock', $data);
        }
    }

    /** Seconds a quiz verification token remains valid. */
    public static function proctor_token_lifetime(): int {
        return max(60, (int)self::config('proctor_token_lifetime', 900));
    }

    /** True when the current session has a recent verification for this quiz. */
    public static function proctor_token_valid(int $cmid): bool {
        global $SESSION;
        $tokens = $SESSION->ildm_proctor ?? [];
        if (!is_array($tokens)) {
            return false;
        }
        $issued = (int)($tokens[$cmid] ?? 0);
        return $issued > 0 && (time() - $issued) <= self::proctor_token_lifetime();
    }

    /** Record a successful verification for this quiz in the current session. */
    /** True once this session has passed the gate for this quiz attempt. */
    public static function proctor_attempt_verified(int $attemptid): bool {
        global $SESSION;
        $attempts = $SESSION->ildm_proctor_attempts ?? [];
        return is_array($attempts) && !empty($attempts[$attemptid]);
    }

    /** Remember that an attempt was opened with a valid verification, so it is not re-checked mid-quiz. */
    public static function mark_proctor_attempt(int $attemptid): void {
        global $SESSION;
        if (!isset($SESSION->ildm_proctor_attempts) || !is_array($SESSION->ildm_proctor_attempts)) {
            $SESSION->ildm_proctor_attempts = [];
        }
        $SESSION->ildm_proctor_attempts[$attemptid] = time();
    }

    public static function mark_proctor_token(int $cmid): void {
        global $SESSION;
        if (!isset($SESSION->ildm_proctor) || !is_array($SESSION->ildm_proctor)) {
            $SESSION->ildm_proctor = [];
        }
        $SESSION->ildm_proctor[$cmid] = time();
    }
}
