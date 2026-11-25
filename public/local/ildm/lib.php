<?php
defined('MOODLE_INTERNAL') || die();

function local_ildm_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $USER;

    require_login();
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
        'controlcenter' => '/local/ildm/index.php',
        'branding' => '/local/ildm/branding.php',
        'features' => '/local/ildm/features.php',
        'plugins' => '/local/ildm/plugins.php',
    ];
    foreach ($links as $key => $path) {
        $node->add(get_string($key, 'local_ildm'), new moodle_url($path),
            navigation_node::TYPE_SETTING, null, 'ildm_' . $key);
    }
}
