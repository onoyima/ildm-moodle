<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

class helper {
    public static function config(string $name, $default = null) {
        $value = get_config('local_ildm', $name);
        return $value === false ? $default : $value;
    }

    public static function enabled(string $feature): bool {
        $defaults = [
            'nominations' => 1,
            'costs' => 1,
            'checkin' => 1,
            'dashboard' => 1,
            'certificates' => 0,
            'hcm' => 0,
            'faceapi' => 0,
        ];
        $value = self::config('feature_' . $feature, $defaults[$feature] ?? 0);
        return (bool)$value;
    }

    public static function require_feature(string $feature): void {
        if (!self::enabled($feature)) {
            throw new \moodle_exception('featuredisabled', 'local_ildm');
        }
    }

    public static function setup_page(string $title, \moodle_url $url, string $capability = 'local/ildm:view'): void {
        global $PAGE;

        require_login();
        $context = \context_system::instance();
        require_capability($capability, $context);
        $PAGE->set_context($context);
        $PAGE->set_url($url);
        $PAGE->set_title($title);
        $PAGE->set_heading($title);
        $PAGE->set_pagelayout('standard');
        $PAGE->add_body_class('ildm-page');
    }

    public static function status_badge(string $status): string {
        $map = [
            'pending' => 'secondary',
            'approved' => 'success',
            'rejected' => 'danger',
            'verified' => 'success',
            'failed' => 'danger',
        ];
        $colour = $map[$status] ?? 'secondary';
        return '<span class="badge badge-' . $colour . '">' . s(ucfirst($status)) . '</span>';
    }

    public static function format_money($value): string {
        $currency = self::config('currency', 'USD');
        return s($currency . ' ' . number_format((float)$value, 2));
    }

    public static function distance_km(float $lat1, float $lon1, float $lat2, float $lon2): float {
        $radius = 6371.0;
        $dlat = deg2rad($lat2 - $lat1);
        $dlon = deg2rad($lon2 - $lon1);
        $a = sin($dlat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dlon / 2) ** 2;
        return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function plugin_installed(string $component): bool {
        $parts = explode('_', $component, 2);
        if (count($parts) !== 2) {
            return false;
        }
        return array_key_exists($parts[1], \core_component::get_plugin_list($parts[0]));
    }

    public static function user_name(int $userid): string {
        global $DB;
        $user = $DB->get_record('user', ['id' => $userid], 'firstname,lastname,username');
        if (!$user) {
            return '-';
        }
        return trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
    }

    public static function course_name(int $courseid): string {
        global $DB;
        $course = $DB->get_record('course', ['id' => $courseid], 'fullname');
        return $course ? $course->fullname : '-';
    }

    public static function decode_image($data): string {
        $data = (string)$data;
        if (preg_match('#^data:image/(jpeg|png);base64,(.+)$#', $data, $matches)) {
            $data = $matches[2];
        }
        $binary = base64_decode($data, true);
        if ($binary === false || strlen($binary) < 1024 || strlen($binary) > 10 * 1024 * 1024) {
            return '';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        if (!in_array($finfo->buffer($binary), ['image/jpeg', 'image/png'], true)) {
            return '';
        }
        $info = @getimagesizefromstring($binary);
        if (!$info || empty($info[0]) || empty($info[1]) || $info[0] < 120 || $info[1] < 120) {
            return '';
        }
        $source = @imagecreatefromstring($binary);
        if (!$source) {
            return '';
        }
        imagedestroy($source);
        return $binary;
    }

    public static function normalise_jpeg(string $binary): string {
        $source = @imagecreatefromstring($binary);
        if (!$source) {
            return '';
        }
        ob_start();
        imagejpeg($source, null, 90);
        $output = (string)ob_get_clean();
        imagedestroy($source);
        return $output;
    }

    public static function reference_image(int $userid): string {
        $fs = get_file_storage();
        $context = \context_user::instance($userid);
        $file = $fs->get_file($context->id, 'local_ildm', 'facereference', 0, '/', 'face_' . $userid . '.jpg');
        if (!$file) {
            return '';
        }
        return 'data:image/jpeg;base64,' . base64_encode($file->get_content());
    }

    public static function verify_face(string $image, int $userid): array {
        $reference = self::reference_image($userid);
        if ($reference === '') {
            return ['status' => 'pending', 'distance' => 0.0];
        }
        $url = trim((string)self::config('face_api_url', 'http://face:8000/verify'));
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['status' => 'pending', 'distance' => 0.0];
        }
        $token = trim((string)self::config('face_api_token', ''));
        $curl = new \curl();
        $curl->setHeader('Content-Type: application/json');
        if ($token !== '') {
            $curl->setHeader('Authorization: Bearer ' . $token);
        }
        $response = $curl->post($url, json_encode([
            'userid' => $userid,
            'image' => $image,
            'reference' => $reference,
        ]), ['timeout' => 30]);
        if ($response === false || $curl->get_errno()) {
            return ['status' => 'pending', 'distance' => 0.0];
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return ['status' => 'pending', 'distance' => 0.0];
        }
        $verified = $decoded['verified'] ?? ($decoded['match'] ?? false);
        return [
            'status' => $verified ? 'verified' : 'failed',
            'distance' => isset($decoded['distance']) ? (float)$decoded['distance'] : 0.0,
        ];
    }
}
