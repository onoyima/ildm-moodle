<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype = 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost = getenv('DB_HOST') ?: 'db';
$CFG->dbname = getenv('DB_NAME') ?: 'ildm';
$CFG->dbuser = getenv('DB_USER') ?: 'ildm';
$CFG->dbpass = getenv('DB_PASS') ?: 'ildmpass';
$CFG->prefix = getenv('DB_PREFIX') ?: 'mdl_';
$CFG->dboptions = [
    'dbpersist' => false,
    'dbcollation' => 'utf8mb4_unicode_ci',
];

$CFG->wwwroot = rtrim((string)(getenv('MOODLE_WWWROOT') ?: 'http://localhost:8080'), '/');
$CFG->dataroot = getenv('MOODLE_DATAROOT') ?: '/var/www/moodledata';
$CFG->admin = getenv('MOODLE_ADMIN') ?: 'admin';
$CFG->directorypermissions = 0777;
$CFG->timezone = getenv('MOODLE_TIMEZONE') ?: 'UTC';

if (getenv('MOODLE_SSL_PROXY')) {
    $CFG->sslproxy = true;
}

$smtphosts = trim((string)(getenv('SMTP_HOSTS') ?: ''));
if ($smtphosts !== '') {
    $CFG->smtphosts = $smtphosts;
    $CFG->smtpuser = (string)(getenv('SMTP_USER') ?: '');
    $CFG->smtppass = (string)(getenv('SMTP_PASS') ?: '');
    $CFG->smtpsecure = (string)(getenv('SMTP_SECURE') ?: '');
    if ($CFG->smtpuser !== '') {
        $CFG->smtpauthenable = true;
    }
    $CFG->noreplyaddress = getenv('NO_REPLY_ADDRESS') ?: 'noreply@example.com';
}

require_once(__DIR__ . '/lib/setup.php');
