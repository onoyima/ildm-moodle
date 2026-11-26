<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class session_form extends \moodleform {
    public function definition(): void {
        global $DB;
        $mform = $this->_form;

        $courses = $DB->get_records_select('course', 'id > 1', null, 'fullname', 'id,fullname', 0, 1000);
        $courseoptions = [];
        foreach ($courses as $course) {
            $courseoptions[$course->id] = $course->fullname;
        }
        $venues = $DB->get_records('ildm_venue', ['enabled' => 1], 'name', 'id,name');
        $venueoptions = [];
        foreach ($venues as $venue) {
            $venueoptions[$venue->id] = $venue->name;
        }
        $trainers = $DB->get_records_select('user', 'deleted = 0', null, 'lastname,firstname', 'id,firstname,lastname,username', 0, 1000);
        $traineroptions = [0 => get_string('none')];
        foreach ($trainers as $trainer) {
            $traineroptions[$trainer->id] = trim($trainer->firstname . ' ' . $trainer->lastname) ?: $trainer->username;
        }

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('sessionname', 'local_ildm'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required');
        $mform->addElement('select', 'courseid', get_string('course', 'core'), $courseoptions);
        $mform->addRule('courseid', null, 'required');
        $mform->addElement('select', 'venueid', get_string('venue', 'local_ildm'), $venueoptions);
        $mform->addRule('venueid', null, 'required');
        $mform->addElement('select', 'trainerid', get_string('trainer', 'local_ildm'), $traineroptions);
        $mform->addElement('date_time_selector', 'starttime', get_string('starttime', 'local_ildm'));
        $mform->addElement('date_time_selector', 'endtime', get_string('endtime', 'local_ildm'));
        $mform->addElement('text', 'capacity', get_string('capacity', 'local_ildm'), ['size' => 10]);
        $mform->setType('capacity', PARAM_INT);
        $mform->setDefault('capacity', 0);
        $mform->addElement('select', 'status', get_string('status', 'local_ildm'), [
            'scheduled' => get_string('scheduled', 'local_ildm'),
            'completed' => get_string('completed', 'local_ildm'),
            'cancelled' => get_string('cancelled', 'local_ildm'),
        ]);
        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if ((int)$data['endtime'] <= (int)$data['starttime']) {
            $errors['endtime'] = get_string('invaliddates', 'local_ildm');
        }
        if ((int)$data['capacity'] < 0) {
            $errors['capacity'] = get_string('invalidcapacity', 'local_ildm');
        }
        return $errors;
    }
}
