<?php
defined('MOODLE_INTERNAL') || die();

function theme_ildm_get_pre_scss($theme): string {
    return \local_ildm\branding::pre_scss();
}

function theme_ildm_get_extra_scss($theme): string {
    return \local_ildm\branding::extra_css();
}
