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
 * Add or edit a learning activity card.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$cardid = optional_param('id', 0, PARAM_INT);
$week = optional_param('week', 1, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/abcld:manage', $context);

$returnurl = new moodle_url('/local/abcld/index.php', ['courseid' => $courseid]);
$PAGE->set_url('/local/abcld/card.php', ['courseid' => $courseid, 'id' => $cardid, 'week' => $week]);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string($cardid ? 'editcard' : 'addcard', 'local_abcld'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->navbar->add(get_string('pluginname', 'local_abcld'), $returnurl);

$design = \local_abcld\manager::get_design($course);
// Follow the changes made in the course before editing.
\local_abcld\manager::get_course_cards($course, $design);
$outcomes = array_map(function ($outcome) {
    return format_string($outcome->fullname);
}, \local_abcld\outcomes::available($course));

// The sections of the course, any further column already used, and one new column.
$sections = \local_abcld\manager::get_course_sections($course);
$used = array_map(function ($card) {
    return (int) $card->week;
}, \local_abcld\manager::get_cards($design->id));
$last = max(array_merge([0, $week - 1], array_keys($sections), $used));
$columns = [];
for ($number = 1; $number <= min(100, $last + 1); $number++) {
    $columns[$number] = \local_abcld\manager::column_title($course, $number);
}

$form = new \local_abcld\form\card_form($PAGE->url, [
    'course' => $course,
    'columns' => $columns,
    'activities' => \local_abcld\activities::options($course),
    'outcomes' => $outcomes,
]);
if ($cardid) {
    // A card does not hold its course: without it the form would post an empty one.
    $form->set_data(['courseid' => $courseid] + (array) \local_abcld\manager::get_card($cardid, $design->id));
} else {
    $form->set_data(['courseid' => $courseid, 'week' => max(1, $week)]);
}

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    // An existing course outcome picked in the list replaces the typed objective.
    $picked = \local_abcld\outcomes::available($course)[(int) ($data->courseoutcome ?? 0)] ?? null;
    if ($picked) {
        $data->objective = $picked->fullname;
    }
    \local_abcld\manager::save_card($design->id, $data);
    redirect($returnurl, get_string('cardsaved', 'local_abcld'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->requires->js_call_amd('local_abcld/cardform', 'init');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($cardid ? 'editcard' : 'addcard', 'local_abcld'));
$form->display();
echo html_writer::div('', '', [
    'data-region' => 'abcld-cardform',
    'data-activities' => json_encode(\local_abcld\activities::form_data(\local_abcld\activities::options($course))),
    'data-verbs' => json_encode(\local_abcld\bloom::form_data()),
]);
echo $OUTPUT->footer();
