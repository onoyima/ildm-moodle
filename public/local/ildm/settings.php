<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('root', new admin_category('ildm', get_string('pluginname', 'local_ildm')));
    $ADMIN->add('ildm', new admin_externalpage('local_ildm_control',
        get_string('controlcenter', 'local_ildm'),
        new moodle_url('/local/ildm/index.php'), 'local/ildm:manage'));
    $ADMIN->add('ildm', new admin_externalpage('local_ildm_branding',
        get_string('branding', 'local_ildm'),
        new moodle_url('/local/ildm/branding.php'), 'local/ildm:manage'));
    $ADMIN->add('ildm', new admin_externalpage('local_ildm_features',
        get_string('features', 'local_ildm'),
        new moodle_url('/local/ildm/features.php'), 'local/ildm:manage'));
    $ADMIN->add('ildm', new admin_externalpage('local_ildm_plugins',
        get_string('plugins', 'local_ildm'),
        new moodle_url('/local/ildm/plugins.php'), 'local/ildm:manage'));

    $settings = new admin_settingpage('local_ildm_settings', get_string('settings', 'local_ildm'));
    $settings->add(new admin_setting_configtext('local_ildm/organisation',
        get_string('sitename', 'local_ildm'), '', 'ILDM', PARAM_TEXT));
    $settings->add(new admin_setting_configcheckbox('local_ildm/showfooter',
        get_string('showfooter', 'local_ildm'), '', 1));
    $ADMIN->add('ildm', $settings);
}
