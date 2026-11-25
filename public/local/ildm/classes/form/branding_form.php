<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class branding_form extends \moodleform {
    public function definition(): void {
        global $CFG;

        $mform = $this->_form;
        $context = \context_system::instance();

        $mform->addElement('header', 'identity', get_string('branding', 'local_ildm'));
        $mform->addElement('text', 'sitename', get_string('sitename', 'local_ildm'), ['size' => 60]);
        $mform->setType('sitename', PARAM_TEXT);
        $mform->setDefault('sitename', $CFG->sitename);
        $mform->addElement('text', 'tagline', get_string('tagline', 'local_ildm'), ['size' => 60]);
        $mform->setType('tagline', PARAM_TEXT);
        $mform->setDefault('tagline', \local_ildm\helper::config('tagline', ''));

        $mform->addElement('header', 'colours', get_string('brandingcolours', 'local_ildm'));
        $colours = [
            'primarycolour' => 'primarycolour',
            'secondarycolour' => 'secondarycolour',
            'accentcolour' => 'accentcolour',
        ];
        $defaults = [
            'primarycolour' => '#0B4F6C',
            'secondarycolour' => '#123C4D',
            'accentcolour' => '#F4A261',
        ];
        foreach ($colours as $name => $string) {
            $mform->addElement('text', $name, get_string($string, 'local_ildm'), ['size' => 12]);
            $mform->setType($name, PARAM_RAW);
            $mform->setDefault($name, \local_ildm\helper::config($name, $defaults[$name]));
        }

        $mform->addElement('header', 'images', get_string('logodesc', 'local_ildm'));
        $areas = [
            'logo' => ['logo', ['.png', '.jpg', '.jpeg']],
            'logocompact' => ['logocompact', ['.png', '.jpg', '.jpeg']],
            'favicon' => ['favicon', ['image']],
        ];
        foreach ($areas as $area => $settings) {
            $draftid = file_get_submitted_draft_itemid($area);
            file_prepare_draft_area($draftid, $context->id, 'core_admin', $area, 0,
                ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => $settings[1]]);
            $mform->addElement('filepicker', $area, get_string($settings[0], $area === 'favicon' ? 'admin' : 'local_ildm'),
                null, ['maxfiles' => 1, 'accepted_types' => $settings[1]]);
            $mform->setDefault($area, $draftid);
        }

        $mform->addElement('header', 'footer', get_string('footertext', 'local_ildm'));
        $mform->addElement('textarea', 'footertext', get_string('footertext', 'local_ildm'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('footertext', PARAM_TEXT);
        $mform->setDefault('footertext', \local_ildm\helper::config('footertext', ''));
        $mform->addElement('advcheckbox', 'showfooter', get_string('showfooter', 'local_ildm'));
        $mform->setDefault('showfooter', \local_ildm\helper::config('showfooter', 1));

        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['primarycolour', 'secondarycolour', 'accentcolour'] as $name) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', trim($data[$name]))) {
                $errors[$name] = get_string('colourinvalid', 'local_ildm');
            }
        }
        return $errors;
    }
}
