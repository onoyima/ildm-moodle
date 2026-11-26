<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class login_face_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'selfiedata', '');
        $mform->setType('selfiedata', PARAM_RAW);
        $mform->addElement('button', 'capture', get_string('capturephoto', 'local_ildm'),
            ['id' => 'ildm-login-capture']);
        $mform->addElement('static', 'capturestatus', '',
            '<div id="ildm-login-status" class="alert alert-info">' .
            s(get_string('loginfacedesc', 'local_ildm')) . '</div>');

        $this->add_action_buttons(true, get_string('loginfaceverify', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim((string)($data['selfiedata'] ?? '')) === '') {
            $errors['capture'] = get_string('selfierequired', 'local_ildm');
        }
        return $errors;
    }
}
