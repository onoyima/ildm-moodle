<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

class dynamic {
    public const FIELDS = [
        'ildm_nomination' => ['userid', 'nomineeid', 'courseid', 'status', 'plannedstart', 'plannedend', 'estimatedcost', 'justification'],
        'ildm_budget' => ['category', 'financialyear', 'budget', 'spent'],
        'ildm_venue' => ['name', 'latitude', 'longitude', 'radius', 'enabled'],
        'ildm_checkin' => ['userid', 'venueid', 'courseid', 'sessionname', 'latitude', 'longitude', 'distance', 'status', 'facestatus', 'facedistance', 'timecreated'],
        'ildm_session' => ['name', 'courseid', 'venueid', 'trainerid', 'starttime', 'endtime', 'capacity', 'status'],
        'ildm_content' => ['title', 'courseid', 'category', 'type', 'url', 'tags'],
        'ildm_training' => ['title', 'audience', 'url', 'notes', 'status', 'sortorder'],
        'ildm_support' => ['subject', 'status', 'owner', 'notes'],
        'ildm_integration_record' => ['integrationid', 'externalid', 'payload', 'status', 'error'],
    ];

    public static function allowed_tables(): array {
        return array_keys(self::FIELDS);
    }

    public static function fields(string $table): array {
        return self::FIELDS[$table] ?? [];
    }

    public static function decode_json($value, array $default = []): array {
        if (!is_string($value) || trim($value) === '') {
            return $default;
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : $default;
    }

    public static function encode_json(array $value): string {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    public static function array_get($data, string $path, $default = null) {
        if ($path === '') {
            return $data;
        }
        $value = $data;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return $default;
            }
            $value = $value[$key];
        }
        return $value;
    }

    public static function template(string $template, array $values): string {
        $replacements = [];
        foreach ($values as $key => $value) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $replacements['{{' . $key . '}}'] = $json === false ? '' : trim($json, '"');
            $replacements['{{json:' . $key . '}}'] = $json === false ? 'null' : $json;
        }
        return strtr($template, $replacements);
    }

    public static function csv_rows(\stored_file $file): array {
        $content = $file->get_content();
        if ($content === '') {
            return [];
        }
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    public static function default_plugins(): array {
        return [
            ['component' => 'local_ildm', 'type' => 'Local', 'required' => true,
                'source' => 'Bundled with this repository', 'deliverable' => 'Control centre'],
            ['component' => 'theme_ildm', 'type' => 'Theme', 'required' => true,
                'source' => 'Bundled with this repository', 'deliverable' => 'Branding'],
            ['component' => 'mod_customcert', 'type' => 'Activity', 'required' => true,
                'source' => 'https://marketplace.moodle.com/plugins/mod_customcert', 'deliverable' => 'Certificates'],
            ['component' => 'mod_attendance', 'type' => 'Activity', 'required' => false,
                'source' => 'https://marketplace.moodle.com/plugins/mod_attendance', 'deliverable' => 'Attendance'],
            ['component' => 'mod_checkin', 'type' => 'Activity', 'required' => false,
                'source' => 'https://marketplace.moodle.com/plugins/4193', 'deliverable' => 'Geospatial check-in'],
            ['component' => 'block_configurable_reports', 'type' => 'Block', 'required' => false,
                'source' => 'https://marketplace.moodle.com/plugins/block_configurable_reports/versions', 'deliverable' => 'Reporting'],
            ['component' => 'enrol_lti', 'type' => 'Enrolment', 'required' => false,
                'source' => 'Core plugin in Moodle 5.3', 'deliverable' => 'External learning systems'],
        ];
    }

    public static function run_integration(\stdClass $integration): void {
        global $DB;

        $headers = self::decode_json($integration->headers, []);
        $headers[] = 'Accept: application/json';
        if (trim((string)$integration->token) !== '') {
            $headers[] = 'Authorization: Bearer ' . trim((string)$integration->token);
        }

        $curl = new \curl();
        $curl->setHeader($headers);
        $template = trim((string)$integration->payloadtemplate) === '' ? '{}' : (string)$integration->payloadtemplate;
        $payload = self::template($template, ['now' => time(), 'integrationid' => $integration->id]);
        $method = strtoupper((string)$integration->method);

        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            $response = $curl->post((string)$integration->endpoint, $payload, ['timeout' => 30]);
        } else {
            $params = self::decode_json($payload, []);
            $response = $curl->get((string)$integration->endpoint, $params, ['timeout' => 30]);
        }

        if ($response === false || $curl->get_errno()) {
            throw new \moodle_exception('integrationrequestfailed', 'local_ildm', '', $curl->error);
        }

        $decoded = json_decode((string)$response, true);
        if (!is_array($decoded)) {
            throw new \moodle_exception('integrationinvalidjson', 'local_ildm');
        }

        if (trim((string)$integration->successpath) !== '' &&
                !self::array_get($decoded, trim((string)$integration->successpath), false)) {
            throw new \moodle_exception('integrationsuccessfailed', 'local_ildm');
        }

        $records = trim((string)$integration->recordspath) === ''
            ? $decoded
            : self::array_get($decoded, trim((string)$integration->recordspath), []);
        if (!is_array($records)) {
            $records = [$records];
        }
        if (!array_is_list($records)) {
            $records = [$records];
        }

        $map = self::decode_json($integration->fieldmap, []);
        $now = time();
        foreach ($records as $record) {
            if (!is_array($record)) {
                continue;
            }
            $externalid = (string)(self::array_get($record, trim((string)$integration->externalpath), '') ?: '');
            if ($externalid === '') {
                $externalid = sha1(self::encode_json($record));
            }
            $existing = $DB->get_record('ildm_integration_record',
                ['integrationid' => $integration->id, 'externalid' => $externalid]);
            $stored = (object)[
                'integrationid' => $integration->id,
                'externalid' => $externalid,
                'payload' => self::encode_json($record),
                'status' => 'pending',
                'error' => '',
                'timecreated' => $now,
            ];
            if ($existing) {
                $stored->id = $existing->id;
                $DB->update_record('ildm_integration_record', $stored);
            } else {
                $DB->insert_record('ildm_integration_record', $stored);
            }
        }

        $DB->set_field('ildm_integration', 'lastsync', $now, ['id' => $integration->id]);
        $DB->set_field('ildm_integration', 'lasterror', '', ['id' => $integration->id]);
        $DB->set_field('ildm_integration', 'nextrun', $now + max(60, (int)$integration->interval), ['id' => $integration->id]);
    }

    /**
     * Save an integration row without sending the reserved column name
     * "interval" through Moodle's generic insert/update builder.
     *
     * MariaDB/MySQL reserve INTERVAL, so the column must be quoted when the
     * value is written. All other fields use normal Moodle DML.
     *
     * @param \stdClass $record Integration record; 'interval' is handled separately.
     * @return int Record id.
     */
    public static function save_integration(\stdClass $record): int {
        global $DB;

        $record = clone $record;
        $interval = (int)($record->interval ?? 3600);
        unset($record->interval);

        if (!empty($record->id)) {
            $id = (int)$record->id;
            $DB->update_record('ildm_integration', $record);
        } else {
            unset($record->id);
            $id = (int)$DB->insert_record('ildm_integration', $record);
        }

        $family = $DB->get_dbfamily();
        if ($family === 'mysql') {
            $column = '`interval`';
        } else if ($family === 'postgres') {
            $column = '"interval"';
        } else if ($family === 'mssql') {
            $column = '[interval]';
        } else {
            $column = 'interval';
        }
        $DB->execute("UPDATE {ildm_integration} SET $column = ? WHERE id = ?", [$interval, $id]);

        return $id;
    }
}
