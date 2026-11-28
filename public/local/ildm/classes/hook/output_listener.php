<?php
namespace local_ildm\hook;

defined('MOODLE_INTERNAL') || die();

class output_listener {
    public static function head(\core\hook\output\before_standard_head_html_generation $hook): void {
        self::enforce_proctoring();
        $tagline = \local_ildm\branding::tagline();
        if ($tagline !== '') {
            $hook->add_html('<meta name="description" content="' . s($tagline) . '">');
        }
    }

    public static function footer(\core\hook\output\before_standard_footer_html_generation $hook): void {
        if (!\local_ildm\helper::config('showfooter', 1)) {
            return;
        }
        $tagline = \local_ildm\branding::tagline();
        $footer = \local_ildm\branding::footer();
        if ($tagline === '' && $footer === '') {
            return;
        }
        $html = '<div class="ildm-footer ildm-accent">';
        if ($tagline !== '') {
            $html .= '<div class="ildm-tagline">' . s($tagline) . '</div>';
        }
        if ($footer !== '') {
            $html .= '<div>' . s($footer) . '</div>';
        }
        $html .= '</div>';
        $hook->add_html($html);
    }

    public static function primary_navigation(\core\hook\navigation\primary_extend $hook): void {
        $context = \context_system::instance();
        if (!has_capability('local/ildm:view', $context)) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('pluginname', 'local_ildm'),
            new \moodle_url('/local/ildm/index.php'),
            \navigation_node::TYPE_SETTING,
            null,
            'ildmhome'
        );
    }

    /** Current request path, based on the page URL when available. */
    protected static function current_path(): string {
        global $PAGE;
        if (!empty($PAGE->url)) {
            $path = parse_url($PAGE->url->out(false), PHP_URL_PATH);
            if (is_string($path) && $path !== '') {
                return $path;
            }
        }
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        return is_string($path) ? $path : '';
    }

    /** Resolve a quiz course-module id from the current quiz URL. */
    protected static function quiz_cmid(string $path): int {
        global $DB;
        if ($path === '/mod/quiz/view.php') {
            return optional_param('id', 0, PARAM_INT);
        }
        if ($path === '/mod/quiz/attempt.php') {
            $cmid = optional_param('cmid', 0, PARAM_INT);
            if ($cmid) {
                return $cmid;
            }
            $attemptid = optional_param('attempt', 0, PARAM_INT);
            if ($attemptid) {
                $quizid = (int)$DB->get_field('quiz_attempts', 'quiz', ['id' => $attemptid]);
                return $quizid ? \local_ildm\helper::quiz_cmid($quizid) : 0;
            }
        }
        return 0;
    }

    /**
     * Redirect users who have not completed the configured login or quiz
     * verification. Runs before HTML output so Moodle redirects work cleanly.
     */
    protected static function enforce_proctoring(): void {
        global $USER, $SESSION, $PAGE;

        if (empty($USER->id) || isguestuser() || $PAGE->pagelayout === 'maintenance') {
            return;
        }
        if (has_capability('local/ildm:manage', \context_system::instance())) {
            return;
        }

        $path = self::current_path();
        $allowed = [
            '/local/ildm/face.php',
            '/local/ildm/login_face.php',
            '/local/ildm/quiz_gate.php',
            '/login/index.php',
            '/login/logout.php',
        ];
        foreach ($allowed as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return;
            }
        }
        if (preg_match('#^/(lib/ajax|pluginfile\.php|theme/)#', $path)) {
            return;
        }

        $return = !empty($PAGE->url) ? $PAGE->url->out(false) : '/my/';
        $entrypaths = [
            '/', '/my/', '/course/view.php', '/mod/quiz/view.php',
            '/mod/quiz/attempt.php', '/local/ildm/index.php', '/local/ildm/dashboard.php',
        ];
        if (\local_ildm\helper::enabled('faceprofile') && in_array($path, $entrypaths, true)) {
            if (\local_ildm\helper::reference_image((int)$USER->id) === '') {
                redirect(new \moodle_url('/local/ildm/face.php', ['return' => $return]));
            }
            if (empty($SESSION->ildm_loginfaceverified)) {
                redirect(new \moodle_url('/local/ildm/login_face.php', ['return' => $return]));
            }
        }

        if ($path !== '/mod/quiz/view.php' && $path !== '/mod/quiz/attempt.php') {
            return;
        }
        $cmid = self::quiz_cmid($path);
        if (!$cmid) {
            return;
        }
        $config = \local_ildm\helper::proctor_config($cmid);
        if (!$config || (empty($config->faceenabled) && empty($config->geofenceenabled))) {
            return;
        }
        // The token only has to be valid when an attempt is opened. Once an attempt has
        // been opened with a valid token, later pages of that attempt are not re-checked,
        // so long quizzes are not interrupted when the token lifetime runs out.
        $attemptid = $path === '/mod/quiz/attempt.php' ? optional_param('attempt', 0, PARAM_INT) : 0;
        if ($attemptid && \local_ildm\helper::proctor_attempt_verified($attemptid)) {
            return;
        }
        if (!\local_ildm\helper::proctor_token_valid($cmid)) {
            redirect(new \moodle_url('/local/ildm/quiz_gate.php', ['cmid' => $cmid]));
        }
        if ($attemptid) {
            \local_ildm\helper::mark_proctor_attempt($attemptid);
        }
    }
}
