<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class login_face_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $steps = \local_ildm\helper::face_capture_steps();

        foreach ($steps as $step) {
            $mform->addElement('hidden', $step['field'], '');
            $mform->setType($step['field'], PARAM_RAW);
        }

        $mform->addElement('button', 'capture', get_string('startfacecapture', 'local_ildm'), [
            'id' => 'ildm-face-capture',
            'data-geolocation' => '0',
            'data-maxaccuracy' => '0',
            'data-capture-prefix' => get_string('capturepose', 'local_ildm'),
            'data-restart-label' => get_string('restartfacecapture', 'local_ildm'),
            'data-thumbs-empty' => get_string('facecapturethumbsempty', 'local_ildm'),
            'data-steps' => json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS |
                JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
        ]);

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
                    s(get_string('loginfacedesc', 'local_ildm')) . '</div>' .
            '</section>');

        $this->add_action_buttons(true, get_string('loginfaceverify', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (\local_ildm\helper::face_capture_steps() as $step) {
            if (trim((string)($data[$step['field']] ?? '')) === '') {
                $errors['capture'] = get_string('faceposesrequired', 'local_ildm');
                break;
            }
        }
        return $errors;
    }
}
