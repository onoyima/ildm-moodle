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
            'facestatus' => 'privacycheckin',
            'facedistance' => 'privacycheckin',
        ], 'privacycheckin');
        $collection->add_database_table('ildm_session', [
            'trainerid' => 'privacysession',
            'createdby' => 'privacysession',
            'name' => 'privacysession',
        ], 'privacysession');
        $collection->add_database_table('ildm_report', [
            'createdby' => 'privacyintegration',
            'name' => 'privacyintegration',
        ], 'privacyintegration');
        $collection->add_database_table('ildm_migration', [
            'createdby' => 'privacyintegration',
            'name' => 'privacyintegration',
        ], 'privacyintegration');
        $collection->add_database_table('ildm_integration_record', [
            'externalid' => 'privacyintegration',
            'payload' => 'privacyintegration',
        ], 'privacyintegration');
        $collection->add_database_table('ildm_content', [
            'createdby' => 'privacycontent',
            'title' => 'privacycontent',
            'url' => 'privacycontent',
        ], 'privacycontent');
        $collection->add_database_table('ildm_training', [
            'title' => 'privacytraining',
            'url' => 'privacytraining',
            'notes' => 'privacytraining',
        ], 'privacytraining');
        $collection->add_database_table('ildm_support', [
            'subject' => 'privacysupport',
            'owner' => 'privacysupport',
            'notes' => 'privacysupport',
            'createdby' => 'privacysupport',
        ], 'privacysupport');
        $collection->add_database_table('ildm_appraisal', [
            'userid' => 'privacyappraisal',
            'period' => 'privacyappraisal',
            'rating' => 'privacyappraisal',
            'score' => 'privacyappraisal',
            'objectives' => 'privacyappraisal',
        ], 'privacyappraisal');
        $collection->add('facereference', 'privacyfacereference');
        $collection->add('selfie', 'privacycheckin');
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
        $found = $found || $DB->record_exists('ildm_appraisal', ['userid' => $userid]);
        $found = $found || $DB->record_exists('ildm_budget', ['usermodified' => $userid]);
        $found = $found || $DB->record_exists('ildm_venue', ['usermodified' => $userid]);
        $found = $found || $DB->record_exists('ildm_session', ['trainerid' => $userid]);
        $found = $found || $DB->record_exists('ildm_session', ['createdby' => $userid]);
        $found = $found || $DB->record_exists('ildm_support', ['owner' => $userid]);
        if ($found) {
            $contextlist->add_system_context();
        }
        $contextlist->add(\context_user::instance($userid)->id);
        return $contextlist;
    }

    public static function get_users_in_context(\core_privacy\local\request\userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel === CONTEXT_USER) {
            $userlist->add_user((int)$context->instanceid);
            return;
        }
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {ildm_checkin} WHERE userid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {ildm_appraisal} WHERE userid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT nomineeid FROM {ildm_nomination} WHERE nomineeid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT trainerid FROM {ildm_session} WHERE trainerid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT owner FROM {ildm_support} WHERE owner > 0', []);
        foreach (['ildm_budget', 'ildm_venue', 'ildm_session', 'ildm_report', 'ildm_migration', 'ildm_content', 'ildm_support'] as $table) {
            $userlist->add_from_sql('userid', "SELECT DISTINCT createdby AS userid FROM {" . $table . "} WHERE createdby > 0", []);
        }
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_USER) {
                $writer = \core_privacy\local\request\writer::with_context($context);
                $writer->export_area_files([], 'local_ildm', 'facereference', 0);
                $writer->export_area_files([], 'local_ildm', 'selfie', 0);
                continue;
            }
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
            $appraisals = $DB->get_records('ildm_appraisal', ['userid' => $userid]);
            if ($appraisals) {
                $writer->export_data([get_string('privacyappraisal', 'local_ildm')],
                    (object)['appraisals' => $appraisals]);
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
            $sessions = $DB->get_records_select('ildm_session',
                'trainerid = :u OR createdby = :u', ['u' => $userid]);
            if ($sessions) {
                $writer->export_data([get_string('privacysession', 'local_ildm')],
                    (object)['sessions' => $sessions]);
            }
            $support = $DB->get_records_select('ildm_support',
                'owner = :u OR createdby = :u', ['u' => $userid]);
            if ($support) {
                $writer->export_data([get_string('privacysupport', 'local_ildm')],
                    (object)['support' => $support]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_USER) {
            $fs = get_file_storage();
            $fs->delete_area_files($context->id, 'local_ildm', 'facereference', 0);
            $fs->delete_area_files($context->id, 'local_ildm', 'selfie', 0);
            return;
        }
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $tables = ['ildm_nomination', 'ildm_budget', 'ildm_venue', 'ildm_checkin', 'ildm_session',
            'ildm_report', 'ildm_migration', 'ildm_integration', 'ildm_integration_record',
            'ildm_content', 'ildm_training', 'ildm_support'];
        foreach ($tables as $table) {
            $DB->delete_records($table);
        }
    }

    public static function delete_data_for_user(
            \core_privacy\local\request\approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_USER) {
                $fs = get_file_storage();
                $fs->delete_area_files($context->id, 'local_ildm', 'facereference', 0);
                $fs->delete_area_files($context->id, 'local_ildm', 'selfie', 0);
            }
        }
        $DB->delete_records_select('ildm_nomination',
            'userid = :u OR nomineeid = :u OR decidedby = :u OR usermodified = :u', ['u' => $userid]);
        $DB->delete_records('ildm_checkin', ['userid' => $userid]);
        $DB->delete_records('ildm_appraisal', ['userid' => $userid]);
        $DB->delete_records('ildm_budget', ['usermodified' => $userid]);
        $DB->delete_records('ildm_venue', ['usermodified' => $userid]);
        $DB->delete_records_select('ildm_session', 'trainerid = :u OR createdby = :u', ['u' => $userid]);
        $DB->delete_records_select('ildm_support', 'owner = :u OR createdby = :u', ['u' => $userid]);
        foreach (['ildm_report', 'ildm_migration', 'ildm_content'] as $table) {
            $DB->delete_records($table, ['createdby' => $userid]);
        }
    }

    public static function delete_data_for_users(
            \core_privacy\local\request\approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel === CONTEXT_USER) {
            $fs = get_file_storage();
            $fs->delete_area_files($context->id, 'local_ildm', 'facereference', 0);
            $fs->delete_area_files($context->id, 'local_ildm', 'selfie', 0);
            return;
        }
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('ildm_nomination', "userid $insql", $params);
        $DB->delete_records_select('ildm_checkin', "userid $insql", $params);
        $DB->delete_records_select('ildm_appraisal', "userid $insql", $params);
        $DB->delete_records_select('ildm_budget', "usermodified $insql", $params);
        $DB->delete_records_select('ildm_venue', "usermodified $insql", $params);
        $DB->delete_records_select('ildm_session', "trainerid $insql", $params);
        $DB->delete_records_select('ildm_support', "owner $insql", $params);
        foreach (['ildm_report', 'ildm_migration', 'ildm_content'] as $table) {
            $DB->delete_records_select($table, "createdby $insql", $params);
        }
    }
}
