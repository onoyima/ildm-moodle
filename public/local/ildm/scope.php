<?php
// The Scope test map page was removed. Old links go to the dashboard.
// This file can be deleted: git rm public/local/ildm/scope.php
require(__DIR__ . '/../../config.php');
require_login();
redirect(new moodle_url('/local/ildm/dashboard.php'));
