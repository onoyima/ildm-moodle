<?php
namespace local_ildm\event;

defined('MOODLE_INTERNAL') || die();

class checkin_recorded extends \core\event\base {
    public static function create_from_id(int $id, string $status): self {
        return self::create([
            'context' => \context_system::instance(),
            'objectid' => $id,
            'other' => ['status' => $status],
        ]);
    }

    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'ildm_checkin';
    }

    public function get_name(): string {
        return get_string('eventcheckinrecorded', 'local_ildm');
    }

    public function get_description(): string {
        return 'User ' . $this->userid . ' recorded check-in ' . $this->objectid;
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/ildm/checkin.php');
    }
}
