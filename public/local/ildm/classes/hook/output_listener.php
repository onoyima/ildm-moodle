<?php
namespace local_ildm\hook;

defined('MOODLE_INTERNAL') || die();

class output_listener {
    public static function head(\core\hook\output\before_standard_head_html_generation $hook): void {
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
}
