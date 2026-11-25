<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class nomination_form extends \moodleform {
    public function definition(): void {
        global $DB;

        $mform = $this->_form;
        $mode = $this->_customdata['mode'] ?? 'create';

        if ($mode === 'decide') {
            $mform->addElement('header', 'decision', get_string('decisionnote', 'local_ildm'));
            $mform->addElement('select', 'status', get_string('status', 'local_ildm'), [
                'approved' => get_string('approve', 'local_ildm'),
                'rejected' => get_string('reject', 'local_ildm'),
            ]);
            $mform->addElement('textarea', 'decisionnote', get_string('decisionnote', 'local_ildm'),
                ['rows' => 3, 'cols' => 60]);
            $mform->setType('decisionnote', PARAM_TEXT);
            $mform->addElement('hidden', 'id');
            $mform->setType('id', PARAM_INT);
            $this->add_action_buttons(true, get_string('submitnomination', 'local_ildm'));
            return;
        }

        $users = $DB->get_records_select('user', 'deleted = 0 AND suspended = 0 AND id > 2',
            null, 'lastname,firstname', 'id,firstname,lastname,username', 0, 1000);
        $useroptions = [];
        foreach ($users as $user) {
            $useroptions[$user->id] = trim($user->firstname . ' ' . $user->lastname) ?: $user->username;
        }
        $courses = $DB->get_records_select('course', 'id > 1', null, 'fullname', 'id,fullname', 0, 1000);
        $courseoptions = [];
        foreach ($courses as $course) {
            $courseoptions[$course->id] = $course->fullname;
        }

        $mform->addElement('header', 'nomination', get_string('newnomination', 'local_ildm'));
        $mform->addElement('select', 'nomineeid', get_string('nominee', 'local_ildm'), $useroptions);
        $mform->addRule('nomineeid', null, 'required');
        $mform->addElement('select', 'courseid', get_string('course', 'core'), $courseoptions);
        $mform->addRule('courseid', null, 'required');
        $mform->addElement('date_selector', 'plannedstart', get_string('plannedstart', 'local_ildm'));
        $mform->addElement('date_selector', 'plannedend', get_string('plannedend', 'local_ildm'));
        $mform->addElement('text', 'estimatedcost', get_string('estimatedcost', 'local_ildm'), ['size' => 15]);
        $mform->setType('estimatedcost', PARAM_RAW);
        $mform->setDefault('estimatedcost', '0');
        $mform->addElement('textarea', 'justification', get_string('justification', 'local_ildm'),
            ['rows' => 4, 'cols' => 60]);
        $mform->setType('justification', PARAM_TEXT);
        $mform->addRule('justification', null, 'required');
        $this->add_action_buttons(true, get_string('submitnomination', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (($this->_customdata['mode'] ?? 'create') !== 'decide') {
            if (!is_numeric($data['estimatedcost']) || (float)$data['estimatedcost'] < 0) {
                $errors['estimatedcost'] = get_string('invalidcost', 'local_ildm');
            }
            if ($data['plannedend'] < $data['plannedstart']) {
                $errors['plannedend'] = get_string('invaliddates', 'local_ildm');
            }
        }
        return $errors;
    }
}
