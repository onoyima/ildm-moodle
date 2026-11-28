<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class migration_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $tables = \local_ildm\dynamic::migration_targets();

        $mform->addElement('text', 'name', get_string('migrationname', 'local_ildm'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required');
        $mform->addElement('select', 'targettable', get_string('targettable', 'local_ildm'),
            array_combine($tables, $tables));
        $mform->addElement('filepicker', 'csvfile', get_string('csvfile', 'local_ildm'), null,
            ['accepted_types' => ['.csv', '.txt'], 'maxfiles' => 1]);
        $mform->addRule('csvfile', null, 'required');
        $this->add_action_buttons(true, get_string('upload', 'local_ildm'));
    }
}
