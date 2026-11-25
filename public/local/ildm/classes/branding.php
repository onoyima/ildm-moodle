<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

class branding {
    public static function colour(string $name, string $default): string {
        $value = trim((string)helper::config($name, $default));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
    }

    public static function pre_scss(): string {
        $primary = self::colour('primarycolour', '#0B4F6C');
        $secondary = self::colour('secondarycolour', '#123C4D');
        return '$primary: ' . $primary . ";\n\$secondary: " . $secondary . ";\n";
    }

    public static function extra_css(): string {
        $primary = self::colour('primarycolour', '#0B4F6C');
        $secondary = self::colour('secondarycolour', '#123C4D');
        $accent = self::colour('accentcolour', '#F4A261');
        $css = ':root{--ildm-primary:' . $primary . ';--ildm-secondary:' . $secondary . ';--ildm-accent:' . $accent . ';}';
        $css .= '.btn-primary,.btn-primary:hover,.btn-primary:focus{background-color:' . $primary .
            '!important;border-color:' . $primary . '!important;}';
        $css .= '.navbar.bg-primary,.navbar.bg-dark{background-color:' . $primary . '!important;}';
        $css .= 'a{color:' . $primary . ';}';
        $css .= '.ildm-accent{border-left:4px solid ' . $accent . ';padding-left:.75rem;}';
        $css .= '.ildm-footer{color:' . $secondary . ';font-size:.875rem;margin-top:1rem;}';
        $css .= '.ildm-tagline{color:' . $secondary . ';font-weight:600;}';
        $css .= '.ildm-page .card{border-top:3px solid ' . $accent . ';}';
        return $css;
    }

    public static function tagline(): string {
        return trim((string)helper::config('tagline', ''));
    }

    public static function footer(): string {
        return trim((string)helper::config('footertext', ''));
    }
}
