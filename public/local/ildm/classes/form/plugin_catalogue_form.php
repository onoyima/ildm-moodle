<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class plugin_catalogue_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('text', 'component', get_string('plugincomponent', 'local_ildm'), ['size' => 60]);
        $mform->setType('component', PARAM_TEXT);
        $mform->addRule('component', null, 'required');
        $mform->addElement('text', 'displayname', get_string('pluginnameheader', 'local_ildm'), ['size' => 60]);
        $mform->setType('displayname', PARAM_TEXT);
        $mform->addRule('displayname', null, 'required');
        $mform->addElement('text', 'type', get_string('plugintype', 'local_ildm'), ['size' => 30]);
        $mform->setType('type', PARAM_TEXT);
        $mform->addRule('type', null, 'required');
        $mform->addElement('advcheckbox', 'required', get_string('pluginrequiredlabel', 'local_ildm'));
        $mform->addElement('text', 'source', get_string('pluginsource', 'local_ildm'), ['size' => 80]);
        $mform->setType('source', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'deliverable', get_string('plugindeliverable', 'local_ildm'), ['size' => 80]);
        $mform->setType('deliverable', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('plugincataloguesave', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (!preg_match('/^[a-z0-9_]+$/', (string)$data['component'])) {
            $errors['component'] = get_string('plugincomponentinvalid', 'local_ildm');
        }
        return $errors;
    }
}
