<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Class report: every player's XP, level, progress and deadlines, with CSV/Excel/ODS export.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use block_gamedevxp\local\stats_calculator;

$courseid = required_param('courseid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$course = get_course($courseid);
$context = context_course::instance($course->id);
require_login($course);
require_capability('block/gamedevxp:viewreport', $context);

$url = new moodle_url('/blocks/gamedevxp/report.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('reporttitle', 'block_gamedevxp'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$ranking = (new stats_calculator($course))->get_ranking();
$columns = [
    'position' => get_string('position', 'block_gamedevxp'),
    'fullname' => get_string('fullname'),
    'level' => get_string('level', 'block_gamedevxp'),
    'xp' => 'XP',
    'progress' => get_string('courseprogress', 'block_gamedevxp') . ' (%)',
    'pending' => get_string('pendingcol', 'block_gamedevxp'),
    'overdue' => get_string('overduecol', 'block_gamedevxp'),
];
$rows = array_map(fn($row) => array_intersect_key($row, $columns), $ranking);

if ($download) {
    \core\dataformat::download_data(
        'gamedevxp-' . $course->shortname,
        $download,
        $columns,
        new ArrayIterator($rows),
        fn($row) => array_merge($columns, $row)
    );
    die;
}

$table = new html_table();
$table->head = array_values($columns);
$table->attributes['class'] = 'generaltable table-hover gdxp-report';
foreach ($ranking as $row) {
    $bar = html_writer::div(html_writer::div('', '', ['style' => 'width: ' . $row['progress'] . '%']), 'gdxp-bar');
    $table->data[] = [
        $row['position'],
        $row['fullname'],
        $row['level'],
        $row['xp'],
        $bar . html_writer::span($row['progress'] . '%', 'small'),
        $row['pending'],
        $row['overdue'] ? html_writer::span($row['overdue'], 'badge bg-danger') : 0,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reporttitle', 'block_gamedevxp'));
echo html_writer::tag('p', get_string('reportintro', 'block_gamedevxp'), ['class' => 'text-muted']);
if ($rows) {
    echo html_writer::table($table);
    echo $OUTPUT->download_dataformat_selector(
        get_string('downloadas', 'table'),
        $url->out_omit_querystring(),
        'download',
        ['courseid' => $course->id]
    );
} else {
    echo $OUTPUT->notification(get_string('noplayers', 'block_gamedevxp'), 'info');
}
echo $OUTPUT->footer();
