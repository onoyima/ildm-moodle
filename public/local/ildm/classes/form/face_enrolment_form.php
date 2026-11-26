<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class face_enrolment_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $mform->addElement('hidden', 'return', $this->_customdata['return'] ?? '/local/ildm/login_face.php');
        $mform->setType('return', PARAM_LOCALURL);
        $mform->addElement('filepicker', 'image', get_string('facereferenceimage', 'local_ildm'), null,
            ['accepted_types' => ['image/jpeg', 'image/png'], 'maxfiles' => 1]);
        $mform->addRule('image', null, 'required');
        $this->add_action_buttons(true, get_string('savefacereference', 'local_ildm'));
    }
}
