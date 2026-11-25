<?php
namespace local_ildm\event;

defined('MOODLE_INTERNAL') || die();

class nomination_decided extends \core\event\base {
    public static function create_from_id(int $id, string $status): self {
        return self::create([
            'context' => \context_system::instance(),
            'objectid' => $id,
            'other' => ['status' => $status],
        ]);
    }

    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'ildm_nomination';
    }

    public function get_name(): string {
        return get_string('eventnominationdecided', 'local_ildm');
    }

    public function get_description(): string {
        return 'User ' . $this->userid . ' set nomination ' . $this->objectid . ' to ' . $this->other['status'];
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/ildm/nomination_view.php', ['id' => $this->objectid]);
    }
}
