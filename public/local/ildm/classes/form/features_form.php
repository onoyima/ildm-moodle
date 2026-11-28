<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class features_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('header', 'features', get_string('features', 'local_ildm'));
        $features = [
            'nominations' => 'featurenominations',
            'costs' => 'featurecosts',
            'checkin' => 'featurecheckin',
            'dashboard' => 'featuredashboard',
            'certificates' => 'featurecertificates',
            'hcm' => 'featurehcm',
            'faceprofile' => 'featurefaceprofile',
        ];
        foreach ($features as $key => $string) {
            $name = 'feature_' . $key;
            $mform->addElement('advcheckbox', $name, get_string($string, 'local_ildm'));
            $mform->setDefault($name, \local_ildm\helper::enabled($key));
        }
        $mform->addElement('text', 'currency', get_string('currency', 'local_ildm'), ['size' => 10]);
        $mform->setType('currency', PARAM_RAW);
        $mform->setDefault('currency', \local_ildm\helper::config('currency', 'USD'));

        $mform->addElement('header', 'venue', get_string('venues', 'local_ildm'));
        $mform->addElement('text', 'venue_lat', get_string('venuelat', 'local_ildm'), ['size' => 20]);
        $mform->setType('venue_lat', PARAM_RAW);
        $mform->setDefault('venue_lat', \local_ildm\helper::config('venue_lat', ''));
        $mform->addElement('text', 'venue_lng', get_string('venuelng', 'local_ildm'), ['size' => 20]);
        $mform->setType('venue_lng', PARAM_RAW);
        $mform->setDefault('venue_lng', \local_ildm\helper::config('venue_lng', ''));
        $mform->addElement('text', 'venue_radius', get_string('venueradius', 'local_ildm'), ['size' => 10]);
        $mform->setType('venue_radius', PARAM_INT);
        $mform->setDefault('venue_radius', \local_ildm\helper::config('venue_radius', 100));
        $mform->addElement('text', 'maxlocationaccuracy', get_string('maxlocationaccuracy', 'local_ildm'), ['size' => 10]);
        $mform->setType('maxlocationaccuracy', PARAM_INT);
        $mform->setDefault('maxlocationaccuracy', \local_ildm\helper::config('maxlocationaccuracy', 100));
        $mform->addElement('text', 'checkin_early_minutes', get_string('checkinearlyminutes', 'local_ildm'), ['size' => 10]);
        $mform->setType('checkin_early_minutes', PARAM_INT);
        $mform->setDefault('checkin_early_minutes', \local_ildm\helper::config('checkin_early_minutes', 30));

        $mform->addElement('header', 'face', get_string('geospatialfacial', 'local_ildm'));
        $mform->addElement('advcheckbox', 'feature_faceapi', get_string('enablefaceapi', 'local_ildm'));
        $mform->setDefault('feature_faceapi', \local_ildm\helper::enabled('faceapi'));
        $mform->addElement('text', 'face_api_url', get_string('faceapiurl', 'local_ildm'), ['size' => 60]);
        $mform->setType('face_api_url', PARAM_URL);
        $mform->setDefault('face_api_url', \local_ildm\helper::config('face_api_url', 'http://face:8000/verify'));
        $mform->addElement('passwordunmask', 'face_api_token', get_string('faceapitoken', 'local_ildm'), ['size' => 40]);
        $mform->setType('face_api_token', PARAM_RAW);
        $mform->setDefault('face_api_token', \local_ildm\helper::config('face_api_token', ''));
        $mform->addElement('text', 'face_tolerance', get_string('facetolerance', 'local_ildm'), ['size' => 10]);
        $mform->setType('face_tolerance', PARAM_RAW);
        $mform->setDefault('face_tolerance', \local_ildm\helper::config('face_tolerance', 0.6));

        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim((string)$data['venue_lat']) !== '') {
            $lat = (float)$data['venue_lat'];
            if ($lat < -90 || $lat > 90) {
                $errors['venue_lat'] = get_string('invalidcoords', 'local_ildm');
            }
        }
        if (trim((string)$data['venue_lng']) !== '') {
            $lng = (float)$data['venue_lng'];
            if ($lng < -180 || $lng > 180) {
                $errors['venue_lng'] = get_string('invalidcoords', 'local_ildm');
            }
        }
        if ((int)$data['venue_radius'] <= 0) {
            $errors['venue_radius'] = get_string('invalidcoords', 'local_ildm');
        }
        if ((int)$data['maxlocationaccuracy'] <= 0) {
            $errors['maxlocationaccuracy'] = get_string('invalidaccuracy', 'local_ildm');
        }
        if (!empty($data['feature_faceapi']) && trim((string)$data['face_api_url']) === '') {
            $errors['face_api_url'] = get_string('required');
        }
        $tolerance = (float)($data['face_tolerance'] ?? 0.6);
        if ($tolerance < 0.2 || $tolerance > 1) {
            $errors['face_tolerance'] = get_string('facetoleranceinvalid', 'local_ildm');
        }
        return $errors;
    }
}
