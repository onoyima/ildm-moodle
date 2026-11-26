<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class checkin_form extends \moodleform {
    public function definition(): void {
        global $DB;

        $mform = $this->_form;
        $venues = $DB->get_records('ildm_venue', ['enabled' => 1], 'name', 'id,name');
        $venueoptions = [];
        foreach ($venues as $venue) {
            $venueoptions[$venue->id] = $venue->name;
        }
        $courses = $DB->get_records_select('course', 'id > 1', null, 'fullname', 'id,fullname', 0, 1000);
        $courseoptions = [];
        foreach ($courses as $course) {
            $courseoptions[$course->id] = $course->fullname;
        }

        $mform->addElement('header', 'checkin', get_string('checkin', 'local_ildm'));
        $mform->addElement('select', 'venueid', get_string('venue', 'local_ildm'), $venueoptions);
        $mform->addRule('venueid', null, 'required');
        $mform->addElement('select', 'courseid', get_string('course', 'core'), $courseoptions);
        $mform->addRule('courseid', null, 'required');
        $mform->addElement('text', 'sessionname', get_string('sessionname', 'local_ildm'), ['size' => 40]);
        $mform->setType('sessionname', PARAM_TEXT);
        $mform->addRule('sessionname', null, 'required');

        foreach (['latitude', 'longitude', 'accuracy', 'selfiedata'] as $field) {
            $mform->addElement('hidden', $field, '');
            $mform->setType($field, PARAM_RAW);
        }
        $maxaccuracy = (int)\local_ildm\helper::config('maxlocationaccuracy', 100);
        $mform->addElement('button', 'capture', get_string('capture', 'local_ildm'), [
            'id' => 'ildm-capture',
            'data-maxaccuracy' => $maxaccuracy,
        ]);
        $mform->addElement('static', 'capturestatus', '', '<div id="ildm-capture-status" class="alert alert-info">.</div>');
        $this->add_action_buttons(true, get_string('recordattendance', 'local_ildm'));
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim((string)$data['latitude']) === '' || trim((string)$data['longitude']) === '') {
            $errors['capture'] = get_string('locationrequired', 'local_ildm');
        }
        if (trim((string)$data['selfiedata']) === '') {
            $errors['capture'] = get_string('selfierequired', 'local_ildm');
        }
        return $errors;
    }
}
