<?php
defined('MOODLE_INTERNAL') || die();

function local_ildm_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $USER;

    require_login();
    if ($filearea === 'content' && $context->contextlevel === CONTEXT_SYSTEM) {
        // Training materials in the content library: readable by everyone with ILDM access.
        require_capability('local/ildm:view', $context);
        $itemid = (int)array_shift($args);
        $filename = clean_param(array_pop($args), PARAM_FILE);
        $file = get_file_storage()->get_file($context->id, 'local_ildm', 'content', $itemid, '/', $filename);
        if (!$file || $file->is_directory()) {
            send_file_not_found();
        }
        send_stored_file($file, 0, 0, $forcedownload, $options);
        return true;
    }
    if ($filearea !== 'selfie' || $context->contextlevel !== CONTEXT_USER) {
        send_file_not_found();
    }
    if ($USER->id != $context->instanceid && !has_capability('local/ildm:manage', context_system::instance())) {
        send_file_not_found();
    }
    $filename = clean_param(array_pop($args), PARAM_FILE);
    $file = get_file_storage()->get_file($context->id, 'local_ildm', 'selfie', 0, '/', $filename);
    if (!$file) {
        send_file_not_found();
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
    return true;
}

function local_ildm_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    if ($context->contextlevel !== CONTEXT_SYSTEM || !has_capability('local/ildm:view', $context)) {
        return;
    }
    $node = $settingsnav->add(get_string('pluginname', 'local_ildm'), null,
        navigation_node::TYPE_CONTAINER, null, 'ildm');
    $links = [
        'controlcenter' => ['/local/ildm/index.php', 'local/ildm:view'],
        'branding' => ['/local/ildm/branding.php', 'local/ildm:manage'],
        'features' => ['/local/ildm/features.php', 'local/ildm:manage'],
        'plugins' => ['/local/ildm/plugins.php', 'local/ildm:manage'],
        'sessions' => ['/local/ildm/sessions.php', 'local/ildm:manage'],
        'reports' => ['/local/ildm/reports.php', 'local/ildm:manage'],
        'migration' => ['/local/ildm/migration.php', 'local/ildm:manage'],
        'integrations' => ['/local/ildm/integrations.php', 'local/ildm:manage'],
        'contentrepositorypage' => ['/local/ildm/content.php', 'local/ildm:manage'],
        'rollout' => ['/local/ildm/rollout.php', 'local/ildm:manage'],
        'faceenrolment' => ['/local/ildm/face.php', 'local/ildm:view'],
    ];
    foreach ($links as $key => $item) {
        if (!has_capability($item[1], $context)) {
            continue;
        }
        $node->add(get_string($key, 'local_ildm'), new moodle_url($item[0]),
            navigation_node::TYPE_SETTING, null, 'ildm_' . $key);
    }
}

/**
 * Add ILDM identity-check settings to Moodle's own quiz settings form, so face and
 * location checks are chosen per quiz when it is created or edited.
 *
 * @param moodleform_mod $formwrapper
 * @param MoodleQuickForm $mform
 */
function local_ildm_coursemodule_standard_elements($formwrapper, $mform) {
    global $DB;
    $current = $formwrapper->get_current();
    if (($current->modulename ?? '') !== 'quiz') {
        return;
    }
    $cmid = (int)($current->coursemodule ?? 0);
    $config = $cmid ? \local_ildm\helper::proctor_config($cmid) : null;

    $mform->addElement('header', 'ildm_proctoring', get_string('quizidentitychecks', 'local_ildm'));
    $mform->addElement('static', 'ildm_proctoring_desc', '', get_string('quizidentitychecksdesc', 'local_ildm'));

    $mform->addElement('advcheckbox', 'ildm_faceenabled', get_string('faceverification', 'local_ildm'),
        get_string('quizfacecheckdesc', 'local_ildm'));
    $mform->setDefault('ildm_faceenabled', $config ? (int)$config->faceenabled : 0);

    $mform->addElement('advcheckbox', 'ildm_geofenceenabled', get_string('locationverification', 'local_ildm'),
        get_string('quizlocationcheckdesc', 'local_ildm'));
    $mform->setDefault('ildm_geofenceenabled', $config ? (int)$config->geofenceenabled : 0);

    $venues = [0 => get_string('choosedots')];
    foreach ($DB->get_records('ildm_venue', ['enabled' => 1], 'name', 'id,name') as $venue) {
        $venues[$venue->id] = format_string($venue->name);
    }
    $mform->addElement('select', 'ildm_venueid', get_string('quizvenue', 'local_ildm'), $venues);
    $mform->setDefault('ildm_venueid', $config ? (int)$config->venueid : 0);
    $mform->hideIf('ildm_venueid', 'ildm_geofenceenabled', 'notchecked');

    if ($config && ($config->faceenabled || $config->geofenceenabled)) {
        $mform->setExpanded('ildm_proctoring');
    }
}

/**
 * A location check without a venue would block every attempt, so refuse it on save.
 *
 * @param moodleform_mod $formwrapper
 * @param array $data
 * @return array
 */
function local_ildm_coursemodule_validation($formwrapper, $data) {
    global $DB;
    if (($data['modulename'] ?? '') !== 'quiz' || empty($data['ildm_geofenceenabled'])) {
        return [];
    }
    $venueid = (int)($data['ildm_venueid'] ?? 0);
    if (!$venueid || !$DB->record_exists('ildm_venue', ['id' => $venueid, 'enabled' => 1])) {
        return ['ildm_venueid' => get_string('quizvenuerequired', 'local_ildm')];
    }
    return [];
}

/**
 * Save the per-quiz identity-check settings after the quiz form is saved.
 *
 * @param stdClass $data
 * @param stdClass $course
 * @return stdClass
 */
function local_ildm_coursemodule_edit_post_actions($data, $course) {
    if (($data->modulename ?? '') !== 'quiz' || !property_exists($data, 'ildm_faceenabled')) {
        return $data;
    }
    \local_ildm\helper::save_proctor_config((int)$data->coursemodule, (int)$course->id,
        !empty($data->ildm_faceenabled), !empty($data->ildm_geofenceenabled), (int)($data->ildm_venueid ?? 0));
    return $data;
}
