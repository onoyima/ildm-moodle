<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_ildm_add_dynamic_table($dbman, string $name, array $fields, array $indexes): void {
    $table = new xmldb_table($name);
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    foreach ($fields as $field) {
        $type = $field[1] === 'text' ? XMLDB_TYPE_TEXT : ($field[1] === 'char' ? XMLDB_TYPE_CHAR : XMLDB_TYPE_INTEGER);
        $precision = $field[1] === 'text' ? null : (string)$field[2];
        $notnull = $field[3] ? XMLDB_NOTNULL : null;
        $default = $field[1] === 'text' ? null : $field[4];
        $table->add_field($field[0], $type, $precision, null, $notnull, null, $default);
    }
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    foreach ($indexes as $index) {
        $table->add_index($index[0], XMLDB_INDEX_NOTUNIQUE, [$index[1]]);
    }
    if (!$dbman->table_exists($table)) {
        $dbman->create_table($table);
    }
}

function xmldb_local_ildm_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112600) {
        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_session', [
            ['name', 'char', 133, true, ''],
            ['courseid', 'int', 10, true, 0],
            ['venueid', 'int', 10, true, 0],
            ['trainerid', 'int', 10, true, 0],
            ['starttime', 'int', 10, true, 0],
            ['endtime', 'int', 10, true, 0],
            ['capacity', 'int', 10, true, 0],
            ['status', 'char', 20, true, 'scheduled'],
            ['eventid', 'int', 10, true, 0],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['courseid', 'courseid'],
            ['starttime', 'starttime'],
            ['venueid', 'venueid'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_report', [
            ['name', 'char', 133, true, ''],
            ['targettable', 'char', 50, true, ''],
            ['filters', 'text', null, false, null],
            ['fields', 'text', null, false, null],
            ['ispublic', 'int', 1, true, 0],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['createdby', 'createdby'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_migration', [
            ['name', 'char', 133, true, ''],
            ['targettable', 'char', 50, true, ''],
            ['headers', 'text', null, false, null],
            ['mapping', 'text', null, false, null],
            ['status', 'char', 20, true, 'draft'],
            ['processed', 'int', 10, true, 0],
            ['errors', 'text', null, false, null],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['status', 'status'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_integration', [
            ['name', 'char', 133, true, ''],
            ['type', 'char', 50, true, ''],
            ['endpoint', 'char', 255, true, ''],
            ['token', 'char', 255, false, ''],
            ['method', 'char', 10, true, 'GET'],
            ['headers', 'text', null, false, null],
            ['payloadtemplate', 'text', null, false, null],
            ['recordspath', 'char', 255, false, ''],
            ['externalpath', 'char', 255, false, ''],
            ['successpath', 'char', 255, false, ''],
            ['fieldmap', 'text', null, false, null],
            ['enabled', 'int', 1, true, 1],
            ['interval', 'int', 10, true, 3600],
            ['lasterror', 'text', null, false, null],
            ['lastsync', 'int', 10, true, 0],
            ['nextrun', 'int', 10, true, 0],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['enabled', 'enabled'],
            ['nextrun', 'nextrun'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_integration_record', [
            ['integrationid', 'int', 10, true, 0],
            ['externalid', 'char', 255, true, ''],
            ['payload', 'text', null, false, null],
            ['status', 'char', 20, true, 'pending'],
            ['error', 'text', null, false, null],
            ['timecreated', 'int', 10, true, 0],
        ], [
            ['integrationid', 'integrationid'],
            ['externalid', 'externalid'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_content', [
            ['title', 'char', 133, true, ''],
            ['courseid', 'int', 10, true, 0],
            ['category', 'char', 100, false, ''],
            ['type', 'char', 50, false, ''],
            ['url', 'char', 255, false, ''],
            ['tags', 'char', 255, false, ''],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['courseid', 'courseid'],
            ['category', 'category'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_training', [
            ['title', 'char', 133, true, ''],
            ['audience', 'char', 100, false, ''],
            ['url', 'char', 255, false, ''],
            ['notes', 'text', null, false, null],
            ['status', 'char', 20, true, 'planned'],
            ['sortorder', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['status', 'status'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_support', [
            ['subject', 'char', 133, true, ''],
            ['status', 'char', 20, true, 'open'],
            ['owner', 'int', 10, true, 0],
            ['notes', 'text', null, false, null],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['status', 'status'],
        ]);

        upgrade_plugin_savepoint(true, 2026112600, 'local', 'ildm');
    }

    if ($oldversion < 2026112700) {
        $table = new xmldb_table('ildm_checkin');
        $field = new xmldb_field('facedistance', XMLDB_TYPE_NUMBER, '10,6', null, XMLDB_NOTNULL, null, 0, 'facestatus');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026112700, 'local', 'ildm');
    }

    if ($oldversion < 2026112701) {
        $table = new xmldb_table('ildm_integration');
        $fields = [
            ['authmethod', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'none', 'token'],
            ['tokenurl', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'authmethod'],
            ['clientid', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'tokenurl'],
            ['clientsecret', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'clientid'],
            ['oauthscope', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'clientsecret'],
        ];
        foreach ($fields as $field) {
            $xmldbfield = new xmldb_field(
                $field[0], $field[1], $field[2], $field[3], $field[4], $field[5], $field[6], $field[7]
            );
            if (!$dbman->field_exists($table, $xmldbfield)) {
                $dbman->add_field($table, $xmldbfield);
            }
        }
        upgrade_plugin_savepoint(true, 2026112701, 'local', 'ildm');
    }

    if ($oldversion < 2026112702) {
        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_quiz_proctor', [
            ['cmid', 'int', 10, true, 0],
            ['courseid', 'int', 10, true, 0],
            ['faceenabled', 'int', 1, true, 1],
            ['geofenceenabled', 'int', 1, true, 1],
            ['venueid', 'int', 10, true, 0],
            ['createdby', 'int', 10, true, 0],
            ['timecreated', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
            ['usermodified', 'int', 10, true, 0],
        ], [
            ['cmid', 'cmid'],
            ['courseid', 'courseid'],
        ]);

        xmldb_local_ildm_add_dynamic_table($dbman, 'ildm_face_lock', [
            ['userid', 'int', 10, true, 0],
            ['locked', 'int', 1, true, 1],
            ['unlockedby', 'int', 10, true, 0],
            ['timemodified', 'int', 10, true, 0],
        ], [
            ['userid', 'userid'],
        ]);

        $table = new xmldb_table('ildm_checkin');
        $field = new xmldb_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'courseid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026112702, 'local', 'ildm');
    }

    if ($oldversion < 2026112703) {
        // Capture-screen markup and theme CSS changed. Clear stale language and theme caches.
        purge_all_caches();
        upgrade_plugin_savepoint(true, 2026112703, 'local', 'ildm');
    }

    if ($oldversion < 2026112704) {
        // Lock Moodle profile pictures while face profiles are on, and copy existing
        // ILDM reference photos into Moodle profile pictures.
        $faceprofile = !empty(get_config('local_ildm', 'feature_faceprofile'));
        \local_ildm\helper::apply_picture_lock($faceprofile);
        if ($faceprofile) {
            $fs = get_file_storage();
            $files = $DB->get_records_select('files',
                "component = 'local_ildm' AND filearea = 'facereference' AND filename <> '.'", null, '', 'id,userid');
            foreach ($files as $row) {
                $file = $fs->get_file_by_id($row->id);
                if ($file && $row->userid) {
                    \local_ildm\helper::sync_profile_picture((int)$row->userid, $file->get_content());
                }
            }
        }
        // New proctoring language strings. Clear the language cache.
        purge_all_caches();
        upgrade_plugin_savepoint(true, 2026112704, 'local', 'ildm');
    }

    if ($oldversion < 2026112705) {
        // New quiz settings form callbacks in lib.php. Clear the plugin function cache.
        purge_all_caches();
        upgrade_plugin_savepoint(true, 2026112705, 'local', 'ildm');
    }

    if ($oldversion < 2026112706) {
        // Attendance check-ins are tied to scheduled sessions.
        $table = new xmldb_table('ildm_checkin');
        $field = new xmldb_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'cmid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('sessionid', XMLDB_INDEX_NOTUNIQUE, ['sessionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Performance appraisals from PMS or migration.
        $table = new xmldb_table('ildm_appraisal');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('externalid', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('period', XMLDB_TYPE_CHAR, '100', null, null, null, null);
            $table->add_field('rating', XMLDB_TYPE_CHAR, '50', null, null, null, null);
            $table->add_field('score', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('objectives', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('reviewer', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'import');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
            $table->add_index('externalid', XMLDB_INDEX_NOTUNIQUE, ['externalid']);
            $dbman->create_table($table);
        }
        purge_all_caches();
        upgrade_plugin_savepoint(true, 2026112706, 'local', 'ildm');
    }

    return true;
}
