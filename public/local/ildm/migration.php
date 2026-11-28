<?php
require(__DIR__ . '/../../config.php');

use local_ildm\dynamic;
use local_ildm\helper;

$url = new moodle_url('/local/ildm/migration.php');
helper::setup_page(get_string('migration', 'local_ildm'), $url, 'local/ildm:manage');
$context = context_system::instance();
$fs = get_file_storage();

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $DB->delete_records('ildm_migration', ['id' => $delete]);
    $fs->delete_area_files($context->id, 'local_ildm', 'migration', $delete);
    redirect($url, get_string('deleted'));
}

$draftid = file_get_submitted_draft_itemid('csvfile');
file_prepare_draft_area($draftid, $context->id, 'local_ildm', 'migrationdraft', 0, ['subdirs' => 0, 'maxfiles' => 1]);
$form = new \local_ildm\form\migration_form($url);
$errors = [];

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    file_save_draft_area_files($data->csvfile, $context->id, 'local_ildm', 'migrationdraft', 0,
        ['subdirs' => 0, 'maxfiles' => 1]);
    $file = null;
    foreach ($fs->get_area_files($context->id, 'local_ildm', 'migrationdraft', 0, 'itemid', false) as $candidate) {
        if (!$candidate->is_directory()) {
            $file = $candidate;
            break;
        }
    }
    if (!$file) {
        $errors[] = get_string('nofiles', 'local_ildm');
    } else {
        $rows = dynamic::csv_rows($file);
        if (!$rows) {
            $errors[] = get_string('nofiles', 'local_ildm');
        } else {
            $migrationid = $DB->insert_record('ildm_migration', (object)[
                'name' => trim($data->name),
                'targettable' => $data->targettable,
                'headers' => dynamic::encode_json(array_values($rows[0])),
                'mapping' => '{}',
                'status' => 'draft',
                'processed' => 0,
                'errors' => '',
                'createdby' => (int)$USER->id,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
            file_save_draft_area_files($data->csvfile, $context->id, 'local_ildm', 'migration', $migrationid,
                ['subdirs' => 0, 'maxfiles' => 1]);
            $fs->delete_area_files($context->id, 'local_ildm', 'migrationdraft', 0);
            redirect(new moodle_url($url, ['id' => $migrationid]));
        }
    }
}

$migrationid = optional_param('id', 0, PARAM_INT);
$migration = $migrationid ? $DB->get_record('ildm_migration', ['id' => $migrationid]) : null;
$runimport = optional_param('import', 0, PARAM_INT);

if ($migration && $runimport && confirm_sesskey()) {
    $mapping = dynamic::decode_json($migration->mapping, []);
    $targetfields = dynamic::migration_fields($migration->targettable);
    $file = null;
    foreach ($fs->get_area_files($context->id, 'local_ildm', 'migration', $migration->id, 'itemid', false) as $candidate) {
        if (!$candidate->is_directory()) {
            $file = $candidate;
            break;
        }
    }
    $rows = $file ? dynamic::csv_rows($file) : [];
    $processed = 0;
    $importErrors = [];
    array_shift($rows);
    $synctarget = \local_ildm\sync::is_target($migration->targettable);
    foreach ($rows as $index => $row) {
        if ($synctarget) {
            // Moodle users, courses, enrolments, appraisals: create or update real records.
            $fields = [];
            foreach ($mapping as $columnindex => $targetfield) {
                if (in_array($targetfield, $targetfields, true)) {
                    $fields[$targetfield] = (string)($row[$columnindex] ?? '');
                }
            }
            try {
                \local_ildm\sync::apply($migration->targettable, $fields);
                $processed++;
            } catch (Throwable $e) {
                $importErrors[] = 'Row ' . ($index + 2) . ': ' . $e->getMessage();
            }
            continue;
        }
        $record = new stdClass();
        foreach ($mapping as $columnindex => $targetfield) {
            if (!in_array($targetfield, $targetfields, true)) {
                continue;
            }
            $value = $row[$columnindex] ?? '';
            if (str_ends_with($targetfield, 'id') || in_array($targetfield, ['starttime', 'endtime', 'timecreated', 'capacity', 'radius', 'enabled', 'sortorder', 'owner', 'processed'], true)) {
                $value = (int)$value;
            } else if (in_array($targetfield, ['latitude', 'longitude', 'distance', 'facedistance', 'budget', 'spent', 'estimatedcost'], true)) {
                $value = (float)$value;
            }
            $record->{$targetfield} = $value;
        }
        if ($migration->targettable === 'ildm_checkin') {
            // Historic attendance is kept but never counted as live geo-facial verification.
            $record->status = 'imported';
            $record->facestatus = 'imported';
        }
        try {
            $existing = null;
            if ($migration->targettable === 'ildm_budget' && isset($record->category, $record->financialyear)) {
                $existing = $DB->get_record('ildm_budget', ['category' => $record->category, 'financialyear' => $record->financialyear]);
            } else if ($migration->targettable === 'ildm_venue' && isset($record->name)) {
                $existing = $DB->get_record('ildm_venue', ['name' => $record->name]);
            } else if ($migration->targettable === 'ildm_integration_record' && isset($record->externalid)) {
                $existing = $DB->get_record('ildm_integration_record', ['externalid' => $record->externalid]);
            }
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record($migration->targettable, $record);
            } else {
                $DB->insert_record($migration->targettable, $record);
            }
            $processed++;
        } catch (Throwable $e) {
            $importErrors[] = 'Row ' . ($index + 2) . ': ' . $e->getMessage();
        }
    }
    $DB->set_field('ildm_migration', 'status', 'completed', ['id' => $migration->id]);
    $DB->set_field('ildm_migration', 'processed', $processed, ['id' => $migration->id]);
    $DB->set_field('ildm_migration', 'errors', implode("\n", $importErrors), ['id' => $migration->id]);
    redirect($url, get_string('imported', 'local_ildm', $processed));
}

if ($migration && data_submitted() && confirm_sesskey() && !$runimport) {
    $headers = array_values(dynamic::decode_json($migration->headers, []));
    $fields = array_merge(['' => get_string('none')], array_combine(dynamic::migration_fields($migration->targettable),
        dynamic::migration_fields($migration->targettable)));
    $mapping = [];
    foreach ($headers as $index => $header) {
        $field = optional_param('field_' . $index, '', PARAM_ALPHANUMEXT);
        if (in_array($field, dynamic::migration_fields($migration->targettable), true)) {
            $mapping[$index] = $field;
        }
    }
    $DB->set_field('ildm_migration', 'mapping', dynamic::encode_json($mapping), ['id' => $migration->id]);
    $DB->set_field('ildm_migration', 'status', 'mapped', ['id' => $migration->id]);
    redirect(new moodle_url($url, ['id' => $migration->id]), get_string('saved', 'local_ildm'));
}

\local_ildm\ui::header();
foreach ($errors as $error) {
    echo '<div class="alert alert-danger">' . s($error) . '</div>';
}
$form->display();

if ($migration) {
    $headers = array_values(dynamic::decode_json($migration->headers, []));
    $mapping = dynamic::decode_json($migration->mapping, []);
    $fields = array_merge(['' => get_string('none')], array_combine(dynamic::migration_fields($migration->targettable),
        dynamic::migration_fields($migration->targettable)));
    echo '<h3>' . s($migration->name) . ' - ' . s($migration->targettable) . '</h3>';
    echo '<form method="post" action="' . s($url->out()) . '">';
    echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';
    echo '<input type="hidden" name="id" value="' . $migration->id . '">';
    echo '<table class="table"><thead><tr><th>CSV column</th><th>' . s(get_string('targettable', 'local_ildm')) . '</th></tr></thead><tbody>';
    foreach ($headers as $index => $header) {
        echo '<tr><td>' . s($header) . '</td><td>';
        echo '<select name="field_' . $index . '">';
        foreach ($fields as $value => $label) {
            $selected = ($mapping[$index] ?? '') === $value ? ' selected' : '';
            echo '<option value="' . s($value) . '"' . $selected . '>' . s($label) . '</option>';
        }
        echo '</select></td></tr>';
    }
    echo '</tbody></table>';
    echo '<button type="submit" class="btn btn-primary">' . s(get_string('savechanges')) . '</button>';
    echo ' <a class="btn btn-success" href="' . s((new moodle_url($url, ['id' => $migration->id, 'import' => 1, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('import', 'local_ildm')) . '</a>';
    echo '</form>';
}

$items = $DB->get_records('ildm_migration', null, 'timecreated DESC', '*', 0, 200);
if ($items) {
    echo '<h3>' . s(get_string('migration', 'local_ildm')) . '</h3>';
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('migrationname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('targettable', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('status', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($items as $item) {
        echo '<tr><td>' . s($item->name) . '</td><td>' . s($item->targettable) . '</td><td>' . s($item->status) . '</td><td>';
        echo '<a href="' . s((new moodle_url($url, ['id' => $item->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $item->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
