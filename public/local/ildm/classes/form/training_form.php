<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class training_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'title', get_string('contenttitle', 'local_ildm'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required');
        $mform->addElement('text', 'audience', get_string('audience', 'local_ildm'), ['size' => 60]);
        $mform->setType('audience', PARAM_TEXT);
        $mform->addElement('text', 'url', get_string('contenturl', 'local_ildm'), ['size' => 80]);
        $mform->setType('url', PARAM_URL);
        $mform->addElement('textarea', 'notes', get_string('notes', 'local_ildm'), ['rows' => 4, 'cols' => 80]);
        $mform->setType('notes', PARAM_TEXT);
        $mform->addElement('select', 'status', get_string('status', 'local_ildm'), [
            'planned' => get_string('planned', 'local_ildm'),
            'ready' => get_string('ready', 'local_ildm'),
            'delivered' => get_string('completed', 'local_ildm'),
        ]);
        $mform->addElement('text', 'sortorder', get_string('sortorder', 'local_ildm'), ['size' => 10]);
        $mform->setType('sortorder', PARAM_INT);
        $mform->setDefault('sortorder', 0);
        $this->add_action_buttons();
    }
}
