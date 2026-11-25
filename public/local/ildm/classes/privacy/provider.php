<?php
namespace local_ildm\privacy;

defined('MOODLE_INTERNAL') || die();

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(\core_privacy\local\metadata\collection $collection):
            \core_privacy\local\metadata\collection {
        $collection->add_database_table('ildm_nomination', [
            'userid' => 'privacynomination',
            'nomineeid' => 'privacynomination',
            'status' => 'privacynomination',
            'justification' => 'privacynomination',
            'estimatedcost' => 'privacynomination',
        ], 'privacynomination');
        $collection->add_database_table('ildm_budget', [
            'usermodified' => 'privacybudget',
            'category' => 'privacybudget',
            'budget' => 'privacybudget',
            'spent' => 'privacybudget',
        ], 'privacybudget');
        $collection->add_database_table('ildm_venue', [
            'usermodified' => 'privacyvenue',
            'name' => 'privacyvenue',
            'latitude' => 'privacyvenue',
            'longitude' => 'privacyvenue',
        ], 'privacyvenue');
        $collection->add_database_table('ildm_checkin', [
            'userid' => 'privacycheckin',
            'latitude' => 'privacycheckin',
            'longitude' => 'privacycheckin',
            'selfiefilename' => 'privacycheckin',
        ], 'privacycheckin');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid):
            \core_privacy\local\request\contextlist {
        global $DB;
        $contextlist = new \core_privacy\local\request\contextlist();
        $found = $DB->record_exists_select('ildm_nomination',
            'userid = :u OR nomineeid = :n OR decidedby = :d OR usermodified = :m',
            ['u' => $userid, 'n' => $userid, 'd' => $userid, 'm' => $userid]);
        $found = $found || $DB->record_exists('ildm_checkin', ['userid' => $userid]);
        $found = $found || $DB->record_exists('ildm_budget', ['usermodified' => $userid]);
        $found = $found || $DB->record_exists('ildm_venue', ['usermodified' => $userid]);
        if ($found) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    public static function get_users_in_context(\core_privacy\local\request\userlist $userlist): void {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {ildm_checkin} WHERE userid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT nomineeid FROM {ildm_nomination} WHERE nomineeid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT usermodified FROM {ildm_budget} WHERE usermodified > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT usermodified FROM {ildm_venue} WHERE usermodified > 0', []);
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $writer = \core_privacy\local\request\writer::with_context($context);
            $nominations = $DB->get_records_select('ildm_nomination',
                'userid = :u OR nomineeid = :u OR decidedby = :u', ['u' => $userid]);
            if ($nominations) {
                $writer->export_data([get_string('privacynomination', 'local_ildm')],
                    (object)['nominations' => $nominations]);
            }
            $checkins = $DB->get_records('ildm_checkin', ['userid' => $userid]);
            if ($checkins) {
                $writer->export_data([get_string('privacycheckin', 'local_ildm')],
                    (object)['checkins' => $checkins]);
            }
            $budgets = $DB->get_records('ildm_budget', ['usermodified' => $userid]);
            if ($budgets) {
                $writer->export_data([get_string('privacybudget', 'local_ildm')],
                    (object)['budgets' => $budgets]);
            }
            $venues = $DB->get_records('ildm_venue', ['usermodified' => $userid]);
            if ($venues) {
                $writer->export_data([get_string('privacyvenue', 'local_ildm')],
                    (object)['venues' => $venues]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        foreach (['ildm_nomination', 'ildm_budget', 'ildm_venue', 'ildm_checkin'] as $table) {
            $DB->delete_records($table);
        }
    }

    public static function delete_data_for_user(
            \core_privacy\local\request\approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $DB->delete_records_select('ildm_nomination',
            'userid = :u OR nomineeid = :u OR decidedby = :u OR usermodified = :u', ['u' => $userid]);
        $DB->delete_records('ildm_checkin', ['userid' => $userid]);
        $DB->delete_records('ildm_budget', ['usermodified' => $userid]);
        $DB->delete_records('ildm_venue', ['usermodified' => $userid]);
    }

    public static function delete_data_for_users(
            \core_privacy\local\request\approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('ildm_nomination', "userid $insql", $params);
        $DB->delete_records_select('ildm_checkin', "userid $insql", $params);
        $DB->delete_records_select('ildm_budget', "usermodified $insql", $params);
        $DB->delete_records_select('ildm_venue', "usermodified $insql", $params);
    }
}
