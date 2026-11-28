<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

/**
 * Turns migrated CSV rows and external system records (Oracle HCM, PMS, content
 * sources) into real Moodle users, courses, enrolments, appraisals and library items.
 *
 * Every public method takes a flat array keyed by target field name and returns
 * a short result string such as "created", "updated" or "enrolled", or throws
 * a moodle_exception with a readable reason.
 */
class sync {
    /** Fields each non-table target accepts. */
    public const TARGETS = [
        'moodle_user' => ['username', 'email', 'firstname', 'lastname', 'idnumber', 'department',
            'institution', 'city', 'country', 'phone1', 'password', 'suspended'],
        'moodle_course' => ['shortname', 'fullname', 'category', 'idnumber', 'summary', 'startdate',
            'enddate', 'visible'],
        'moodle_enrolment' => ['username', 'email', 'idnumber', 'course', 'role'],
        'appraisal' => ['username', 'email', 'idnumber', 'externalid', 'period', 'rating', 'score',
            'objectives', 'reviewer'],
        'content' => ['title', 'url', 'category', 'type', 'tags', 'course'],
    ];

    /** Which target each integration type feeds. */
    public const INTEGRATION_TARGETS = [
        'hcm' => 'moodle_user',
        'pms' => 'appraisal',
        'content' => 'content',
    ];

    public static function is_target(string $target): bool {
        return isset(self::TARGETS[$target]);
    }

    public static function apply(string $target, array $fields): string {
        $fields = array_map(function($value) {
            return is_scalar($value) ? trim((string)$value) : '';
        }, array_intersect_key($fields, array_flip(self::TARGETS[$target] ?? [])));
        switch ($target) {
            case 'moodle_user':
                return self::upsert_user($fields);
            case 'moodle_course':
                return self::upsert_course($fields);
            case 'moodle_enrolment':
                return self::enrol($fields);
            case 'appraisal':
                return self::upsert_appraisal($fields, 'import');
            case 'content':
                return self::upsert_content($fields);
        }
        throw new \moodle_exception('syncunknowntarget', 'local_ildm', '', $target);
    }

    /**
     * Find an existing user by idnumber, then username, then email.
     */
    public static function find_user(array $fields): ?\stdClass {
        global $DB, $CFG;
        $base = ['deleted' => 0, 'mnethostid' => $CFG->mnet_localhost_id];
        if (($fields['idnumber'] ?? '') !== '') {
            $user = $DB->get_record('user', $base + ['idnumber' => $fields['idnumber']]);
            if ($user) {
                return $user;
            }
        }
        if (($fields['username'] ?? '') !== '') {
            $user = $DB->get_record('user', $base + ['username' => \core_text::strtolower($fields['username'])]);
            if ($user) {
                return $user;
            }
        }
        if (($fields['email'] ?? '') !== '') {
            $users = $DB->get_records_select('user', 'deleted = 0 AND LOWER(email) = LOWER(:email)',
                ['email' => $fields['email']], 'id', '*', 0, 2);
            if (count($users) === 1) {
                return reset($users);
            }
        }
        return null;
    }

    public static function upsert_user(array $fields): string {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');

        $profile = [];
        foreach (['email', 'firstname', 'lastname', 'idnumber', 'department', 'institution', 'city', 'phone1'] as $key) {
            if (($fields[$key] ?? '') !== '') {
                $profile[$key] = $fields[$key];
            }
        }
        if (($fields['country'] ?? '') !== '') {
            $profile['country'] = \core_text::strtoupper(substr($fields['country'], 0, 2));
        }
        if (isset($profile['email']) && !validate_email($profile['email'])) {
            throw new \moodle_exception('syncinvalidemail', 'local_ildm', '', $profile['email']);
        }

        $existing = self::find_user($fields);
        if ($existing) {
            $update = (object)(['id' => $existing->id] + $profile);
            if (($fields['suspended'] ?? '') !== '') {
                $update->suspended = in_array(\core_text::strtolower($fields['suspended']), ['1', 'yes', 'true', 'y'], true) ? 1 : 0;
            }
            user_update_user($update, false, true);
            return 'updated';
        }

        $username = \core_text::strtolower($fields['username'] ?? '');
        if ($username === '' && isset($profile['email'])) {
            $username = \core_text::strtolower($profile['email']);
        }
        $username = clean_param($username, PARAM_USERNAME);
        if ($username === '' || empty($profile['email']) || empty($profile['firstname']) || empty($profile['lastname'])) {
            throw new \moodle_exception('syncusermissing', 'local_ildm');
        }

        $user = (object)($profile + [
            'username' => $username,
            'auth' => (string)helper::config('sync_auth', 'manual') ?: 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ]);
        $password = $fields['password'] ?? '';
        $forcechange = $password === '';
        $user->password = $forcechange ? generate_password(16) : $password;
        $userid = user_create_user($user, true, true);
        if ($forcechange && $user->auth === 'manual') {
            set_user_preference('auth_forcepasswordchange', 1, $userid);
        }
        return 'created';
    }

    protected static function course_category(string $value): int {
        global $DB;
        if ($value === '') {
            return (int)\core_course_category::get_default()->id;
        }
        if (ctype_digit($value) && $DB->record_exists('course_categories', ['id' => (int)$value])) {
            return (int)$value;
        }
        $id = $DB->get_field('course_categories', 'id', ['idnumber' => $value], IGNORE_MULTIPLE);
        if (!$id) {
            $id = $DB->get_field('course_categories', 'id', ['name' => $value], IGNORE_MULTIPLE);
        }
        if (!$id) {
            $id = \core_course_category::create(['name' => $value, 'idnumber' => ''])->id;
        }
        return (int)$id;
    }

    protected static function to_time(string $value): int {
        if ($value === '') {
            return 0;
        }
        if (ctype_digit($value)) {
            return (int)$value;
        }
        $time = strtotime($value);
        return $time === false ? 0 : $time;
    }

    public static function find_course(string $ref): ?\stdClass {
        global $DB;
        if ($ref === '') {
            return null;
        }
        $course = $DB->get_record('course', ['shortname' => $ref]);
        if (!$course) {
            $course = $DB->get_record('course', ['idnumber' => $ref], '*', IGNORE_MULTIPLE);
        }
        if (!$course && ctype_digit($ref) && (int)$ref > 1) {
            $course = $DB->get_record('course', ['id' => (int)$ref]);
        }
        return $course ?: null;
    }

    public static function upsert_course(array $fields): string {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $shortname = $fields['shortname'] ?? '';
        if ($shortname === '') {
            throw new \moodle_exception('synccoursemissing', 'local_ildm');
        }
        $data = ['shortname' => $shortname];
        foreach (['fullname', 'idnumber', 'summary'] as $key) {
            if (($fields[$key] ?? '') !== '') {
                $data[$key] = $fields[$key];
            }
        }
        foreach (['startdate', 'enddate'] as $key) {
            if (($fields[$key] ?? '') !== '') {
                $data[$key] = self::to_time($fields[$key]);
            }
        }
        if (($fields['visible'] ?? '') !== '') {
            $data['visible'] = in_array(\core_text::strtolower($fields['visible']), ['1', 'yes', 'true', 'y'], true) ? 1 : 0;
        }

        $existing = self::find_course($shortname);
        if ($existing) {
            if (($fields['category'] ?? '') !== '') {
                $data['category'] = self::course_category($fields['category']);
            }
            update_course((object)(['id' => $existing->id] + $data));
            return 'updated';
        }
        if (empty($data['fullname'])) {
            throw new \moodle_exception('synccoursemissing', 'local_ildm');
        }
        $data['category'] = self::course_category($fields['category'] ?? '');
        create_course((object)$data);
        return 'created';
    }

    public static function enrol(array $fields): string {
        global $DB;
        $user = self::find_user($fields);
        if (!$user) {
            throw new \moodle_exception('syncusernotfound', 'local_ildm');
        }
        $course = self::find_course($fields['course'] ?? '');
        if (!$course) {
            throw new \moodle_exception('synccoursenotfound', 'local_ildm', '', $fields['course'] ?? '');
        }
        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            throw new \moodle_exception('syncnomanualenrol', 'local_ildm');
        }
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
        if (!$instance) {
            $instanceid = $plugin->add_default_instance($course);
            $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        }
        $roleshort = ($fields['role'] ?? '') !== '' ? \core_text::strtolower($fields['role']) : 'student';
        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => $roleshort]);
        if (!$roleid) {
            throw new \moodle_exception('syncrolenotfound', 'local_ildm', '', $roleshort);
        }
        $plugin->enrol_user($instance, $user->id, $roleid);
        return 'enrolled';
    }

    public static function upsert_appraisal(array $fields, string $source): string {
        global $DB;
        $user = self::find_user($fields);
        if (!$user) {
            throw new \moodle_exception('syncusernotfound', 'local_ildm');
        }
        $period = substr($fields['period'] ?? '', 0, 100);
        $externalid = substr($fields['externalid'] ?? '', 0, 255);
        $now = time();
        $record = (object)[
            'userid' => (int)$user->id,
            'externalid' => $externalid,
            'period' => $period,
            'rating' => substr($fields['rating'] ?? '', 0, 50),
            'score' => is_numeric($fields['score'] ?? null) ? (float)$fields['score'] : 0,
            'objectives' => $fields['objectives'] ?? '',
            'reviewer' => substr($fields['reviewer'] ?? '', 0, 255),
            'source' => $source,
            'timemodified' => $now,
        ];
        $existing = $externalid !== ''
            ? $DB->get_record('ildm_appraisal', ['externalid' => $externalid], 'id', IGNORE_MULTIPLE)
            : $DB->get_record('ildm_appraisal', ['userid' => $user->id, 'period' => $period], 'id', IGNORE_MULTIPLE);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('ildm_appraisal', $record);
            return 'updated';
        }
        $record->timecreated = $now;
        $DB->insert_record('ildm_appraisal', $record);
        return 'created';
    }

    public static function upsert_content(array $fields): string {
        global $DB, $USER;
        $title = substr($fields['title'] ?? '', 0, 133);
        if ($title === '') {
            throw new \moodle_exception('synccontentmissing', 'local_ildm');
        }
        $url = clean_param($fields['url'] ?? '', PARAM_URL);
        $course = self::find_course($fields['course'] ?? '');
        $now = time();
        $record = (object)[
            'title' => $title,
            'url' => substr($url, 0, 255),
            'category' => substr($fields['category'] ?? '', 0, 100),
            'type' => substr($fields['type'] ?? '', 0, 50),
            'tags' => substr($fields['tags'] ?? '', 0, 255),
            'courseid' => $course ? (int)$course->id : 0,
            'timemodified' => $now,
        ];
        $existing = $DB->get_record('ildm_content', ['title' => $title], 'id', IGNORE_MULTIPLE);
        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('ildm_content', $record);
            return 'updated';
        }
        $record->createdby = (int)($USER->id ?? 0);
        $record->timecreated = $now;
        $DB->insert_record('ildm_content', $record);
        return 'created';
    }

    /**
     * Map one external record through the integration's field map
     * ({"moodle field": "path.in.record", ...}) and apply it.
     */
    public static function apply_integration_record(\stdClass $integration, array $record): string {
        $target = self::INTEGRATION_TARGETS[(string)$integration->type] ?? '';
        if ($target === '') {
            return 'stored';
        }
        $map = dynamic::decode_json($integration->fieldmap, []);
        if (!$map) {
            throw new \moodle_exception('syncnofieldmap', 'local_ildm');
        }
        $fields = [];
        foreach ($map as $field => $path) {
            if (!is_string($field) || !is_string($path)) {
                continue;
            }
            $value = dynamic::array_get($record, $path, '');
            $fields[$field] = is_scalar($value) ? (string)$value : '';
        }
        if ($target === 'appraisal') {
            if (($fields['externalid'] ?? '') === '' && trim((string)$integration->externalpath) !== '') {
                $fields['externalid'] = (string)dynamic::array_get($record, trim((string)$integration->externalpath), '');
            }
            return self::upsert_appraisal(array_map('trim', $fields), 'pms');
        }
        return self::apply($target, $fields);
    }
}
