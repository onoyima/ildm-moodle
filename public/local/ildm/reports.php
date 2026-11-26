<?php
require(__DIR__ . '/../../config.php');

use local_ildm\dynamic;
use local_ildm\helper;

$url = new moodle_url('/local/ildm/reports.php');
helper::setup_page(get_string('reports', 'local_ildm'), $url, 'local/ildm:manage');

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete && confirm_sesskey()) {
    $DB->delete_records('ildm_report', ['id' => $delete]);
    redirect($url, get_string('deleted'));
}

$edit = optional_param('edit', 0, PARAM_INT);
$existing = $edit ? $DB->get_record('ildm_report', ['id' => $edit], '*', MUST_EXIST) : null;
$selectedtable = optional_param('table', $existing ? $existing->targettable : '', PARAM_ALPHANUMEXT);
if (!in_array($selectedtable, dynamic::allowed_tables(), true)) {
    $selectedtable = dynamic::allowed_tables()[0];
}
$form = new \local_ildm\form\report_form($url, ['table' => $selectedtable]);
if ($existing) {
    $mapping = dynamic::decode_json($existing->filters, []);
    $form->set_data((object)[
        'id' => $existing->id,
        'name' => $existing->name,
        'targettable' => $existing->targettable,
        'filterfield' => $mapping['field'] ?? '',
        'filtervalue' => $mapping['value'] ?? '',
        'fields' => array_values(dynamic::decode_json($existing->fields, [])),
        'ispublic' => $existing->ispublic,
    ]);
}

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $table = in_array($data->targettable, dynamic::allowed_tables(), true)
        ? $data->targettable : dynamic::allowed_tables()[0];
    $fields = array_values(array_intersect((array)$data->fields, dynamic::fields($table)));
    $record = (object)[
        'name' => trim($data->name),
        'targettable' => $table,
        'filters' => dynamic::encode_json([
            'field' => in_array($data->filterfield, dynamic::fields($table), true) ? $data->filterfield : '',
            'value' => trim((string)$data->filtervalue),
        ]),
        'fields' => dynamic::encode_json($fields),
        'ispublic' => empty($data->ispublic) ? 0 : 1,
        'createdby' => $existing ? $existing->createdby : (int)$USER->id,
        'timecreated' => $existing ? $existing->timecreated : time(),
        'timemodified' => time(),
    ];
    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('ildm_report', $record);
    } else {
        $DB->insert_record('ildm_report', $record);
    }
    redirect($url, get_string('saved', 'local_ildm'));
}

$run = optional_param('run', 0, PARAM_INT);
$export = optional_param('export', 0, PARAM_INT);
$rows = [];
$headings = [];
if ($run) {
    $report = $DB->get_record('ildm_report', ['id' => $run], '*', MUST_EXIST);
    $fields = array_values(array_intersect(array_values(dynamic::decode_json($report->fields, [])),
        dynamic::fields($report->targettable)));
    if (!$fields) {
        $fields = ['id'];
    }
    $filter = dynamic::decode_json($report->filters, []);
    $where = '';
    $params = [];
    if (!empty($filter['field']) && in_array($filter['field'], dynamic::fields($report->targettable), true)) {
        $where = 'WHERE ' . $filter['field'] . ' = :filtervalue';
        $params['filtervalue'] = $filter['value'];
    }
    $sql = 'SELECT id,' . implode(',', $fields) . ' FROM {' . $report->targettable . '} ' . $where;
    $records = $DB->get_records_sql($sql, $params, 0, 1000);
    $headings = array_merge(['id'], $fields);
    foreach ($records as $record) {
        $row = [];
        foreach ($headings as $heading) {
            $row[] = $record->{$heading} ?? '';
        }
        $rows[] = $row;
    }
    if ($export) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ildm-report-' . $report->id . '.csv"');
        $handle = fopen('php://output', 'w');
        fputcsv($handle, $headings);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);
        exit;
    }
}

\local_ildm\ui::header();
echo '<div class="mb-3">';
foreach (dynamic::allowed_tables() as $tableoption) {
    $label = $tableoption === $selectedtable ? 'btn btn-primary' : 'btn btn-outline-secondary';
    echo '<a class="' . $label . '" href="' .
        s((new moodle_url($url, ['table' => $tableoption]))->out()) . '">' . s($tableoption) . '</a> ';
}
echo '</div>';
$form->display();
$saved = $DB->get_records('ildm_report', null, 'name', '*', 0, 200);
if ($saved) {
    echo '<table class="table table-striped"><thead><tr>';
    echo '<th>' . s(get_string('reportname', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('targettable', 'local_ildm')) . '</th>';
    echo '<th>' . s(get_string('actions', 'local_ildm')) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($saved as $report) {
        echo '<tr><td>' . s($report->name) . '</td><td>' . s($report->targettable) . '</td><td>';
        echo '<a href="' . s((new moodle_url($url, ['run' => $report->id]))->out()) . '">' . s(get_string('run', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['run' => $report->id, 'export' => 1]))->out()) . '">CSV</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['edit' => $report->id]))->out()) . '">' . s(get_string('edit', 'local_ildm')) . '</a>';
        echo ' | <a href="' . s((new moodle_url($url, ['delete' => $report->id, 'sesskey' => sesskey()]))->out()) . '">' . s(get_string('delete', 'local_ildm')) . '</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
if ($run) {
    echo '<h3>' . s(get_string('preview', 'local_ildm')) . '</h3>';
    echo '<table class="table table-striped"><thead><tr>';
    foreach ($headings as $heading) {
        echo '<th>' . s($heading) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . s((string)$cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}
\local_ildm\ui::footer();
