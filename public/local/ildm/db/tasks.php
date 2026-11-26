<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => '\local_ildm\task\sync_integrations',
        'schedule' => '* * * * *',
        'custom' => false,
        'disabled' => false,
    ],
];
