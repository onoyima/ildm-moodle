<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class report_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;
        $table = $this->_customdata['table'] ?? array_key_first(\local_ildm\dynamic::FIELDS);
        $fields = \local_ildm\dynamic::fields((string)$table);

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('reportname', 'local_ildm'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required');
        $mform->addElement('select', 'targettable', get_string('targettable', 'local_ildm'),
            array_combine(\local_ildm\dynamic::allowed_tables(), \local_ildm\dynamic::allowed_tables()));
        $mform->setDefault('targettable', $table);
        $mform->addElement('select', 'filterfield', get_string('filterfield', 'local_ildm'),
            array_merge(['' => get_string('all')], array_combine($fields, $fields)));
        $mform->addElement('text', 'filtervalue', get_string('filtervalue', 'local_ildm'), ['size' => 40]);
        $mform->setType('filtervalue', PARAM_RAW_TRIMMED);
        $mform->addElement('select', 'fields', get_string('reportfields', 'local_ildm'), array_combine($fields, $fields));
        $mform->getElement('fields')->setMultiple(true);
        $mform->addRule('fields', null, 'required');
        $mform->addElement('advcheckbox', 'ispublic', get_string('publicreport', 'local_ildm'));
        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (empty($data['fields'])) {
            $errors['fields'] = get_string('required');
        }
        if ((string)$data['filterfield'] !== '' && trim((string)$data['filtervalue']) === '') {
            $errors['filtervalue'] = get_string('required');
        }
        return $errors;
    }
}
