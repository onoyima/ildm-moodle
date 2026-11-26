<?php
namespace local_ildm\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class integration_form extends \moodleform {
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('integrationname', 'local_ildm'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required');
        $mform->addElement('select', 'type', get_string('integrationtype', 'local_ildm'), [
            'hcm' => get_string('integrationhcm', 'local_ildm'),
            'pms' => get_string('integrationpms', 'local_ildm'),
            'face' => get_string('integrationface', 'local_ildm'),
            'content' => get_string('integrationcontent', 'local_ildm'),
            'other' => get_string('other', 'core'),
        ]);
        $mform->addElement('text', 'endpoint', get_string('integrationendpoint', 'local_ildm'), ['size' => 80]);
        $mform->setType('endpoint', PARAM_URL);
        $mform->addRule('endpoint', null, 'required');
        $mform->addElement('passwordunmask', 'token', get_string('integrationtoken', 'local_ildm'), ['size' => 60]);
        $mform->setType('token', PARAM_RAW_TRIMMED);
        $mform->addElement('select', 'authmethod', get_string('integrationauthmethod', 'local_ildm'), [
            'none' => get_string('integrationauthnone', 'local_ildm'),
            'bearer' => get_string('integrationauthbearer', 'local_ildm'),
            'oauth2_client_credentials' => get_string('integrationauthoauth2', 'local_ildm'),
        ]);
        $mform->setDefault('authmethod', 'none');
        $mform->addElement('text', 'tokenurl', get_string('integrationtokenurl', 'local_ildm'), ['size' => 80]);
        $mform->setType('tokenurl', PARAM_URL);
        $mform->hideIf('tokenurl', 'authmethod', 'neq', 'oauth2_client_credentials');
        $mform->addElement('text', 'clientid', get_string('integrationclientid', 'local_ildm'), ['size' => 60]);
        $mform->setType('clientid', PARAM_RAW_TRIMMED);
        $mform->hideIf('clientid', 'authmethod', 'neq', 'oauth2_client_credentials');
        $mform->addElement('passwordunmask', 'clientsecret', get_string('integrationclientsecret', 'local_ildm'), ['size' => 60]);
        $mform->setType('clientsecret', PARAM_RAW_TRIMMED);
        $mform->hideIf('clientsecret', 'authmethod', 'neq', 'oauth2_client_credentials');
        $mform->addElement('text', 'oauthscope', get_string('integrationoauthscope', 'local_ildm'), ['size' => 60]);
        $mform->setType('oauthscope', PARAM_RAW_TRIMMED);
        $mform->hideIf('oauthscope', 'authmethod', 'neq', 'oauth2_client_credentials');
        $mform->addElement('select', 'method', get_string('integrationmethod', 'local_ildm'), [
            'GET' => 'GET',
            'POST' => 'POST',
            'PUT' => 'PUT',
            'PATCH' => 'PATCH',
        ]);
        $mform->addElement('textarea', 'headers', get_string('integrationheaders', 'local_ildm'),
            ['rows' => 4, 'cols' => 80]);
        $mform->setType('headers', PARAM_RAW);
        $mform->setDefault('headers', '[]');
        $mform->addElement('textarea', 'payloadtemplate', get_string('integrationpayload', 'local_ildm'),
            ['rows' => 5, 'cols' => 80]);
        $mform->setType('payloadtemplate', PARAM_RAW);
        $mform->setDefault('payloadtemplate', '{}');
        $mform->addElement('text', 'recordspath', get_string('integrationrecordspath', 'local_ildm'), ['size' => 60]);
        $mform->setType('recordspath', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'externalpath', get_string('integrationexternalpath', 'local_ildm'), ['size' => 60]);
        $mform->setType('externalpath', PARAM_RAW_TRIMMED);
        $mform->addElement('text', 'successpath', get_string('integrationsuccesspath', 'local_ildm'), ['size' => 60]);
        $mform->setType('successpath', PARAM_RAW_TRIMMED);
        $mform->addElement('textarea', 'fieldmap', get_string('integrationfieldmap', 'local_ildm'),
            ['rows' => 6, 'cols' => 80]);
        $mform->setType('fieldmap', PARAM_RAW);
        $mform->setDefault('fieldmap', '{}');
        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'local_ildm'));
        $mform->setDefault('enabled', 1);
        $mform->addElement('text', 'interval', get_string('integrationinterval', 'local_ildm'), ['size' => 10]);
        $mform->setType('interval', PARAM_INT);
        $mform->setDefault('interval', 3600);
        $this->add_action_buttons();
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['headers', 'payloadtemplate', 'fieldmap'] as $key) {
            if (trim((string)$data[$key]) === '') {
                continue;
            }
            json_decode((string)$data[$key], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors[$key] = get_string('invalidjson', 'local_ildm');
            }
        }
        if (($data['authmethod'] ?? 'none') === 'oauth2_client_credentials') {
            $tokenurl = trim((string)($data['tokenurl'] ?? ''));
            if ($tokenurl === '') {
                $errors['tokenurl'] = get_string('integrationoauthmissing', 'local_ildm');
            } else if (filter_var($tokenurl, FILTER_VALIDATE_URL) === false) {
                $errors['tokenurl'] = get_string('integrationoauthurl', 'local_ildm');
            }
            if (trim((string)($data['clientid'] ?? '')) === '') {
                $errors['clientid'] = get_string('integrationoauthmissing', 'local_ildm');
            }
            if (trim((string)($data['clientsecret'] ?? '')) === '') {
                $errors['clientsecret'] = get_string('integrationoauthmissing', 'local_ildm');
            }
        }
        if ((int)$data['interval'] < 60) {
            $errors['interval'] = get_string('invalidinterval', 'local_ildm');
        }
        return $errors;
    }
}
