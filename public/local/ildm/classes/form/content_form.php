<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class content_form extends \moodleform {
    public function definition(): void {
        global $DB;
        $mform = $this->_form;

        $courses = $DB->get_records_select('course', 'id > 1', null, 'fullname', 'id,fullname', 0, 1000);
        $courseoptions = [0 => get_string('none')];
        foreach ($courses as $course) {
            $courseoptions[$course->id] = $course->fullname;
        }

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'title', get_string('contenttitle', 'local_ildm'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required');
        $mform->addElement('select', 'courseid', get_string('course', 'core'), $courseoptions);
        $mform->addElement('text', 'category', get_string('contentcategory', 'local_ildm'), ['size' => 40]);
        $mform->setType('category', PARAM_TEXT);
        $mform->addElement('select', 'type', get_string('contenttype', 'local_ildm'), [
            'course' => 'Course',
            'document' => 'Document',
            'video' => 'Video',
            'report' => 'Report',
            'link' => 'Link',
        ]);
        $mform->addElement('text', 'url', get_string('contenturl', 'local_ildm'), ['size' => 80]);
        $mform->setType('url', PARAM_URL);
        $mform->addElement('text', 'tags', get_string('contenttags', 'local_ildm'), ['size' => 60]);
        $mform->setType('tags', PARAM_TEXT);
        $mform->addElement('filemanager', 'files_filemanager', get_string('contentfiles', 'local_ildm'), null,
            \local_ildm\helper::content_file_options());
        $this->add_action_buttons();
    }
}
