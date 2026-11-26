<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class proctor_gate_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $config = $this->_customdata['config'];
        $venue = $this->_customdata['venue'] ?? null;
        $maxaccuracy = (int)\local_ildm\helper::config('maxlocationaccuracy', 100);

        $mform->addElement('hidden', 'cmid', (int)$config->cmid);
        $mform->setType('cmid', PARAM_INT);

        if ($venue) {
            $detail = s($venue->name) . ' — ' .
                s(number_format((float)$venue->latitude, 6)) . ', ' .
                s(number_format((float)$venue->longitude, 6)) . ' — ' .
                s((int)$venue->radius) . ' m';
            $mform->addElement('static', 'venueinfo', get_string('venue', 'local_ildm'), $detail);
            $mform->addElement('hidden', 'venueid', (int)$venue->id);
            $mform->setType('venueid', PARAM_INT);
            $mform->addElement('hidden', 'venuelat', (float)$venue->latitude);
            $mform->setType('venuelat', PARAM_RAW);
            $mform->addElement('hidden', 'venuelng', (float)$venue->longitude);
            $mform->setType('venuelng', PARAM_RAW);
            $mform->addElement('hidden', 'venueradius', (int)$venue->radius);
            $mform->setType('venueradius', PARAM_INT);
        }

        foreach (['latitude', 'longitude', 'accuracy', 'selfiedata'] as $field) {
            $mform->addElement('hidden', $field, '');
            $mform->setType($field, PARAM_RAW);
        }

        $attributes = [
            'id' => 'ildm-proctor-capture',
            'data-maxaccuracy' => $maxaccuracy,
            'data-faceenabled' => !empty($config->faceenabled) ? 1 : 0,
        ];
        if ($venue) {
            $attributes['data-venuelat'] = (float)$venue->latitude;
            $attributes['data-venuelng'] = (float)$venue->longitude;
            $attributes['data-venueradius'] = (int)$venue->radius;
        }
        $mform->addElement('button', 'capture', get_string('capture', 'local_ildm'), $attributes);
        $mform->addElement('static', 'capturestatus', '',
            '<div id="ildm-proctor-status" class="alert alert-info">' .
            s(get_string('quizgatedesc', 'local_ildm')) . '</div>');

        $this->add_action_buttons(true, get_string('verifyandstart', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $config = $this->_customdata['config'];

        if (trim((string)($data['latitude'] ?? '')) === '' ||
                trim((string)($data['longitude'] ?? '')) === '') {
            $errors['capture'] = get_string('locationrequired', 'local_ildm');
        }
        if (!empty($config->geofenceenabled) && empty($data['venueid'])) {
            $errors['capture'] = get_string('venuerequired', 'local_ildm');
        }
        if (!empty($config->faceenabled) && trim((string)($data['selfiedata'] ?? '')) === '') {
            $errors['capture'] = get_string('selfierequired', 'local_ildm');
        }
        $accuracy = (float)($data['accuracy'] ?? 0);
        if ($accuracy <= 0) {
            $errors['capture'] = get_string('locationaccuracyfailed', 'local_ildm', number_format($accuracy, 0));
        }
        return $errors;
    }
}
