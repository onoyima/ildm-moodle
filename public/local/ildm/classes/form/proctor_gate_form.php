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
        }

        foreach (['latitude', 'longitude', 'accuracy'] as $field) {
            $mform->addElement('hidden', $field, '');
            $mform->setType($field, PARAM_RAW);
        }

        $steps = \local_ildm\helper::face_capture_steps();
        foreach ($steps as $step) {
            $mform->addElement('hidden', $step['field'], '');
            $mform->setType($step['field'], PARAM_RAW);
        }

        $faceenabled = !empty($config->faceenabled);
        $attributes = [
            'id' => 'ildm-face-capture',
            'data-geolocation' => '1',
            'data-faceenabled' => $faceenabled ? '1' : '0',
            'data-maxaccuracy' => $maxaccuracy,
            'data-capture-prefix' => get_string('capturepose', 'local_ildm'),
            'data-restart-label' => get_string('restartfacecapture', 'local_ildm'),
            'data-thumbs-empty' => get_string('facecapturethumbsempty', 'local_ildm'),
            'data-steps' => json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS |
                JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
        ];
        $capturelabel = $faceenabled ? 'startfacecapture' : 'capturelocation';
        $mform->addElement('button', 'capture', get_string($capturelabel, 'local_ildm'), $attributes);

        if ($faceenabled) {
            $items = '';
            foreach ($steps as $step) {
                $items .= '<li><strong>' . s($step['label']) . '</strong> — ' . s($step['instruction']) . '</li>';
            }
            $mform->addElement('static', 'captureguide', '',
                '<section class="ildm-face-guide">' .
                    '<h2 class="ildm-section-heading">' . s(get_string('facecaptureguide', 'local_ildm')) . '</h2>' .
                    '<p>' . s(get_string('facecaptureguidedesc', 'local_ildm')) . '</p>' .
                    '<ol class="ildm-face-steps">' . $items . '</ol>' .
                '</section>');

            $mform->addElement('static', 'capturepreview', '',
                '<section class="ildm-face-live">' .
                    '<div id="ildm-face-step" class="alert alert-info">' .
                        s(get_string('facecapturestartprompt', 'local_ildm')) . '</div>' .
                    '<div class="ildm-face-live-grid">' .
                        '<video id="ildm-face-video" autoplay muted playsinline hidden aria-label="' .
                            s(get_string('facelivepreview', 'local_ildm')) . '"></video>' .
                        '<div id="ildm-face-thumbs" class="ildm-face-thumbs">' .
                            '<p class="ildm-preview-empty">' . s(get_string('facecapturethumbsempty', 'local_ildm')) . '</p>' .
                        '</div>' .
                    '</div>' .
                    '<div id="ildm-face-status" class="alert alert-info">' .
                        s(get_string('quizgatedesc', 'local_ildm')) . '</div>' .
                '</section>');
        } else {
            $mform->addElement('static', 'capturestatus', '',
                '<div id="ildm-face-status" class="alert alert-info">' .
                    s(get_string('quizgatedesc', 'local_ildm')) . '</div>');
        }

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
        if (!empty($config->faceenabled)) {
            foreach (\local_ildm\helper::face_capture_steps() as $step) {
                if (trim((string)($data[$step['field']] ?? '')) === '') {
                    $errors['capture'] = get_string('faceposesrequired', 'local_ildm');
                    break;
                }
            }
        }
        $accuracy = (float)($data['accuracy'] ?? 0);
        if ($accuracy <= 0) {
            $errors['capture'] = get_string('locationaccuracyfailed', 'local_ildm', number_format($accuracy, 0));
        }
        return $errors;
    }
}
