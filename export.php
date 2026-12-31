<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Download the storyboard as a PDF or as a file for another ABC Learning Design tool.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$courseid = required_param('courseid', PARAM_INT);
$format = required_param('format', PARAM_ALPHANUM);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/abcld:view', $context);

$design = \local_abcld\manager::get_design($course);
$cards = \local_abcld\manager::get_course_cards($course, $design);
$units = \local_abcld\manager::get_sequence_names($course, $design);
$weekly = \local_abcld\manager::uses_weeks($course);
$filename = clean_filename('abc-' . $course->shortname) ?: 'abc-storyboard';

switch ($format) {
    case 'pdf':
        \local_abcld\pdf_export::send($course, $design, $cards, $filename . '.pdf');
        break;
    case 'sceno':
        $content = \local_abcld\interchange::to_json($design->name, $cards, $units, $weekly);
        send_file($content, $filename . '-sceno.json', 0, 0, true, true, 'application/json');
        break;
    case 'd2i':
        $content = \local_abcld\exporter::d2i($design->name, $cards, $units);
        send_file($content, $filename . '-d2i.json', 0, 0, true, true, 'application/json');
        break;
    case 'grid':
        $content = \local_abcld\exporter::grid($design->name, $cards);
        send_file($content, $filename . '-grid.json', 0, 0, true, true, 'application/json');
        break;
    case 'ldj':
        $content = \local_abcld\exporter::ldj($design->name, $cards, $units);
        send_file($content, $filename . '.ldj', 0, 0, true, true, 'application/json');
        break;
    case 'scenar':
    case 'shape':
        require_once($CFG->libdir . '/odslib.class.php');
        $rows = $format === 'scenar'
            ? \local_abcld\exporter::scenar_rows($cards, $units)
            : \local_abcld\exporter::shape_rows($cards);
        $workbook = new MoodleODSWorkbook($filename . '-' . $format . '.ods');
        $workbook->send($filename . '-' . $format . '.ods');
        $sheet = $workbook->add_worksheet($format);
        foreach ($rows as $row => $values) {
            foreach ($values as $column => $value) {
                if (is_int($value) || is_float($value)) {
                    $sheet->write_number($row, $column, $value);
                } else {
                    $sheet->write_string($row, $column, $value);
                }
            }
        }
        $workbook->close();
        break;
    case 'csv':
        send_file(\local_abcld\interchange::to_csv($cards, $units, $weekly), $filename . '.csv', 0, 0, true, true, 'text/csv');
        break;
    default:
        throw new moodle_exception('invalidparameter', 'debug');
}
