<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class support_form extends \moodleform {
    public function definition(): void {
        global $DB;
        $mform = $this->_form;

        $owners = [0 => get_string('none')];
        foreach ($DB->get_records_select('user', 'deleted = 0', null, 'lastname,firstname', 'id,firstname,lastname,username', 0, 1000) as $user) {
            $owners[$user->id] = trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
        }

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'subject', get_string('subject', 'local_ildm'), ['size' => 60]);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required');
        $mform->addElement('select', 'status', get_string('status', 'local_ildm'), [
            'open' => get_string('open', 'local_ildm'),
            'progress' => get_string('progress', 'local_ildm'),
            'closed' => get_string('closed', 'local_ildm'),
        ]);
        $mform->addElement('select', 'owner', get_string('owner', 'local_ildm'), $owners);
        $mform->addElement('textarea', 'notes', get_string('notes', 'local_ildm'), ['rows' => 4, 'cols' => 80]);
        $mform->setType('notes', PARAM_TEXT);
        $this->add_action_buttons();
    }
}
