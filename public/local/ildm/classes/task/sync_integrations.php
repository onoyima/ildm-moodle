<?php
namespace local_ildm\task;

defined('MOODLE_INTERNAL') || die();

class sync_integrations extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('syncdynamicintegrations', 'local_ildm');
    }

    public function execute() {
        global $DB;
        $now = time();
        $integrations = $DB->get_records_select('ildm_integration', 'enabled = 1 AND nextrun <= :now', ['now' => $now]);
        foreach ($integrations as $integration) {
            try {
                \local_ildm\dynamic::run_integration($integration);
            } catch (\Throwable $e) {
                $DB->set_field('ildm_integration', 'lasterror', $e->getMessage(), ['id' => $integration->id]);
                $DB->set_field('ildm_integration', 'nextrun', $now + max(60, (int)$integration->interval), ['id' => $integration->id]);
            }
        }
    }
}
