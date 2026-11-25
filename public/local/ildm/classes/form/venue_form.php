<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class venue_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $mform->addElement('text', 'name', get_string('venue', 'local_ildm'), ['size' => 40]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required');
        foreach (['latitude' => 'venuelat', 'longitude' => 'venuelng'] as $field => $string) {
            $mform->addElement('text', $field, get_string($string, 'local_ildm'), ['size' => 20]);
            $mform->setType($field, PARAM_RAW);
            $mform->addElement('static', $field . '_help', '', get_string('venuesdesc', 'local_ildm'));
        }
        $mform->addElement('text', 'radius', get_string('venueradius', 'local_ildm'), ['size' => 10]);
        $mform->setType('radius', PARAM_INT);
        $mform->setDefault('radius', \local_ildm\helper::config('venue_radius', 100));
        $mform->addElement('advcheckbox', 'enabled', get_string('enabledvenue', 'local_ildm'));
        $mform->setDefault('enabled', 1);
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $lat = (float)$data['latitude'];
        $lng = (float)$data['longitude'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $errors['latitude'] = get_string('invalidcoords', 'local_ildm');
        }
        if ((int)$data['radius'] <= 0) {
            $errors['radius'] = get_string('invalidcoords', 'local_ildm');
        }
        return $errors;
    }
}
