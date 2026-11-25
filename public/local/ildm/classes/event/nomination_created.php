<?php
namespace local_ildm\event;

defined('MOODLE_INTERNAL') || die();

class nomination_created extends \core\event\base {
    public static function create_from_id(int $id, int $nomineeid): self {
        return self::create([
            'context' => \context_system::instance(),
            'objectid' => $id,
            'relateduserid' => $nomineeid,
            'other' => ['nomineeid' => $nomineeid],
        ]);
    }

    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'ildm_nomination';
    }

    public function get_name(): string {
        return get_string('eventnominationcreated', 'local_ildm');
    }

    public function get_description(): string {
        return 'User ' . $this->userid . ' submitted nomination ' . $this->objectid;
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/ildm/nomination_view.php', ['id' => $this->objectid]);
    }
}
