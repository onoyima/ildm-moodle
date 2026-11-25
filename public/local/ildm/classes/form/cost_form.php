<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class cost_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $mform->addElement('text', 'category', get_string('category', 'local_ildm'), ['size' => 40]);
        $mform->setType('category', PARAM_TEXT);
        $mform->addRule('category', null, 'required');
        $mform->addElement('text', 'financialyear', get_string('financialyear', 'local_ildm'), ['size' => 15]);
        $mform->setType('financialyear', PARAM_TEXT);
        $mform->setDefault('financialyear', date('Y'));
        $mform->addElement('text', 'budget', get_string('budget', 'local_ildm'), ['size' => 15]);
        $mform->setType('budget', PARAM_RAW);
        $mform->addElement('text', 'spent', get_string('spent', 'local_ildm'), ['size' => 15]);
        $mform->setType('spent', PARAM_RAW);
        $mform->setDefault('spent', '0');
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['budget', 'spent'] as $field) {
            if (!is_numeric($data[$field]) || (float)$data[$field] < 0) {
                $errors[$field] = get_string('invalidcost', 'local_ildm');
            }
        }
        return $errors;
    }
}
