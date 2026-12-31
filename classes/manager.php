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

namespace local_abcld;

/**
 * Data access and statistics for ABC Learning Design storyboards.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /**
     * Get the course storyboard, creating it on first use.
     *
     * @param \stdClass $course
     * @return \stdClass
     */
    public static function get_design(\stdClass $course): \stdClass {
        global $DB;
        if ($design = $DB->get_record('local_abcld_design', ['courseid' => $course->id])) {
            return $design;
        }
        $now = time();
        $design = (object) [
            'courseid' => $course->id,
            'name' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $design->id = $DB->insert_record('local_abcld_design', $design);
        return $design;
    }

    /**
     * Whether the course format organises the course in dated weeks.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function uses_weeks(\stdClass $course): bool {
        return in_array($course->format, ['weeks', 'weekly'], true);
    }

    /**
     * Whether the course format has sections the storyboard can generate.
     *
     * @param \stdClass $course
     * @return bool
     */
    public static function uses_sections(\stdClass $course): bool {
        return course_get_format($course)->uses_sections();
    }

    /**
     * Label of a storyboard column: "Week N" for weekly courses, "Section N" otherwise.
     *
     * @param \stdClass $course
     * @param int $number
     * @return string
     */
    public static function unit_label(\stdClass $course, int $number): string {
        return get_string(self::uses_weeks($course) ? 'weeknumber' : 'sectionnumber', 'local_abcld', $number);
    }

    /**
     * Sections and subsections of the course that can receive activities, indexed by column number.
     *
     * Columns follow the order of the course page: each section, then its subsections.
     * The general section (0) is left out, but not its subsections.
     *
     * @param \stdClass $course
     * @return \section_info[]
     */
    public static function get_course_sections(\stdClass $course): array {
        if (!self::uses_sections($course)) {
            return [];
        }
        $modinfo = get_fast_modinfo($course);
        $regular = [];
        $subsections = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if (empty($section->component)) {
                $regular[] = $section;
            } else if (($section->component ?? '') === 'mod_subsection') {
                $subsections[$section->itemid] = $section;
            }
        }

        $columns = [];
        foreach ($regular as $section) {
            if ($section->section > 0) {
                $columns[count($columns) + 1] = $section;
            }
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if ($cm->modname === 'subsection' && isset($subsections[$cm->instance]) && !$cm->deletioninprogress) {
                    $columns[count($columns) + 1] = $subsections[$cm->instance];
                }
            }
        }
        return $columns;
    }

    /**
     * Columns of the sections that are divided into subsections.
     *
     * @param \stdClass $course
     * @return int[]
     */
    public static function get_divided_columns(\stdClass $course): array {
        $divided = [];
        $parent = 0;
        foreach (self::get_course_sections($course) as $number => $section) {
            if (empty($section->component)) {
                $parent = $number;
            } else if ($parent) {
                $divided[$parent] = $parent;
            }
        }
        return array_values($divided);
    }

    /**
     * Name of a section, preceded by the name of its parent for a subsection.
     *
     * @param \stdClass $course
     * @param \section_info $section
     * @return string
     */
    protected static function section_title(\stdClass $course, \section_info $section): string {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $name = get_section_name($course, $section);
        if (($section->component ?? '') !== 'mod_subsection') {
            return $name;
        }
        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->get_instances_of('subsection') as $cm) {
            if ($cm->instance == $section->itemid) {
                return get_section_name($course, $modinfo->get_section_info($cm->sectionnum)) . ' › ' . $name;
            }
        }
        return $name;
    }

    /**
     * Title of a storyboard column: the course section name, or "Week N" / "Section N"
     * for a column that has no section in the course yet.
     *
     * @param \stdClass $course
     * @param int $number
     * @return string
     */
    public static function column_title(\stdClass $course, int $number): string {
        $sections = self::get_course_sections($course);
        if (isset($sections[$number])) {
            return self::section_title($course, $sections[$number]);
        }
        // A column still to be created: numbered after the sections, subsections not counted.
        $subsections = count(array_filter($sections, function ($section) {
            return !empty($section->component);
        }));
        return self::unit_label($course, max(1, $number - $subsections));
    }

    /**
     * Sequence names used in exports: names given to the course sections, then imported names.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @return string[]
     */
    public static function get_sequence_names(\stdClass $course, \stdClass $design): array {
        $names = self::get_unit_names($design);
        foreach (self::get_course_sections($course) as $number => $section) {
            if (!empty($section->component)) {
                $names[$number] = self::section_title($course, $section);
            } else if (trim((string) $section->name) !== '') {
                $names[$number] = $section->name;
            }
        }
        return $names;
    }

    /**
     * Cards of a course storyboard, after following the changes made to the course sections.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @return \stdClass[]
     */
    public static function get_course_cards(\stdClass $course, \stdClass $design): array {
        self::sync_sections($course, $design->id);
        outcomes::pull($course, $design->id);
        return self::get_cards($design->id);
    }

    /**
     * Keep every card with its section: cards follow a moved section, and cards whose
     * section was deleted are set aside after the last section.
     *
     * @param \stdClass $course
     * @param int $designid
     */
    public static function sync_sections(\stdClass $course, int $designid): void {
        global $DB;
        $sections = self::get_course_sections($course);
        if (!$sections) {
            return;
        }
        $byid = [];
        foreach ($sections as $number => $section) {
            $byid[$section->id] = $number;
        }
        $aside = max(array_keys($sections)) + 1;
        foreach (self::get_cards($designid) as $card) {
            $update = [];
            if ($card->sectionid && isset($byid[$card->sectionid])) {
                $update = ['week' => $byid[$card->sectionid]];
            } else if ($card->sectionid) {
                $update = ['week' => $aside, 'sectionid' => 0];
            } else if (isset($sections[$card->week])) {
                $update = ['sectionid' => $sections[$card->week]->id];
            }
            foreach ($update as $field => $value) {
                if ($card->$field != $value) {
                    $DB->set_field('local_abcld_card', $field, $value, ['id' => $card->id]);
                }
            }
        }
    }

    /**
     * Attach a card to the section that currently has its column number.
     *
     * @param int $designid
     * @param int $cardid
     */
    protected static function attach_section(int $designid, int $cardid): void {
        global $DB;
        $courseid = $DB->get_field('local_abcld_design', 'courseid', ['id' => $designid], MUST_EXIST);
        $week = (int) $DB->get_field('local_abcld_card', 'week', ['id' => $cardid], MUST_EXIST);
        $sections = self::get_course_sections(get_course($courseid));
        $DB->set_field('local_abcld_card', 'sectionid', isset($sections[$week]) ? $sections[$week]->id : 0, ['id' => $cardid]);
    }

    /**
     * Cards of a storyboard, ordered by week then position.
     *
     * @param int $designid
     * @return \stdClass[]
     */
    public static function get_cards(int $designid): array {
        global $DB;
        return array_values($DB->get_records('local_abcld_card', ['designid' => $designid], 'week, sortorder, id'));
    }

    /**
     * Get one card, checking it belongs to the storyboard.
     *
     * @param int $cardid
     * @param int $designid
     * @return \stdClass
     */
    public static function get_card(int $cardid, int $designid): \stdClass {
        global $DB;
        return $DB->get_record('local_abcld_card', ['id' => $cardid, 'designid' => $designid], '*', MUST_EXIST);
    }

    /**
     * Create or update a card.
     *
     * @param int $designid
     * @param \stdClass $data Fields: id (optional), title, description, type, duration, week.
     * @return int Card id.
     */
    public static function save_card(int $designid, \stdClass $data): int {
        global $DB;
        if (!types::is_valid($data->type)) {
            throw new \coding_exception('Invalid ABC LD learning type: ' . $data->type);
        }
        $modality = $data->modality ?? 'asynchronous';
        if (!types::is_valid_modality($modality)) {
            throw new \coding_exception('Invalid modality: ' . $modality);
        }
        // Keep what the card says when the caller does not know about assessment.
        $assessment = $data->assessment
            ?? (!empty($data->id) ? self::get_card((int) $data->id, $designid)->assessment : 'none');
        if (!types::is_valid_assessment($assessment)) {
            throw new \coding_exception('Invalid assessment: ' . $assessment);
        }
        $now = time();
        $record = (object) [
            'objective' => $data->objective ?? '',
            'modality' => $modality,
            'assessment' => $assessment,
            'activity' => $data->activity ?? '',
            'designid' => $designid,
            'title' => $data->title,
            'description' => $data->description ?? '',
            'type' => $data->type,
            'duration' => max(0, (int) $data->duration),
            'week' => max(1, (int) $data->week),
            'timemodified' => $now,
        ];
        if (!empty($data->id)) {
            $existing = self::get_card((int) $data->id, $designid);
            $record->id = $existing->id;
            $record->sortorder = $existing->week == $record->week
                ? $existing->sortorder : self::next_sortorder($designid, $record->week);
            $DB->update_record('local_abcld_card', $record);
            $id = $record->id;
        } else {
            $record->sortorder = self::next_sortorder($designid, $record->week);
            $record->timecreated = $now;
            $id = $DB->insert_record('local_abcld_card', $record);
        }
        self::attach_section($designid, $id);
        $courseid = $DB->get_field('local_abcld_design', 'courseid', ['id' => $designid], MUST_EXIST);
        outcomes::sync_card(get_course($courseid), (int) $id);
        $DB->set_field('local_abcld_design', 'timemodified', $now, ['id' => $designid]);
        return $id;
    }

    /**
     * Move a card to a week and position, renumbering the positions of both weeks.
     *
     * @param int $designid
     * @param int $cardid
     * @param int $week Target week (>= 1).
     * @param int $position Target index in the week (0 = first); clamped to the week size.
     */
    public static function move_card(int $designid, int $cardid, int $week, int $position): void {
        global $DB;
        $card = self::get_card($cardid, $designid);
        $week = max(1, $week);
        $oldweek = (int) $card->week;

        $transaction = $DB->start_delegated_transaction();
        $ids = array_keys($DB->get_records_select(
            'local_abcld_card',
            'designid = ? AND week = ? AND id <> ?',
            [$designid, $week, $cardid],
            'sortorder, id',
            'id'
        ));
        array_splice($ids, max(0, min($position, count($ids))), 0, [$cardid]);
        $DB->set_field('local_abcld_card', 'week', $week, ['id' => $cardid]);
        self::attach_section($designid, $cardid);
        foreach ($ids as $order => $id) {
            $DB->set_field('local_abcld_card', 'sortorder', $order, ['id' => $id]);
        }
        if ($oldweek !== $week) {
            $others = array_keys($DB->get_records(
                'local_abcld_card',
                ['designid' => $designid, 'week' => $oldweek],
                'sortorder, id',
                'id'
            ));
            foreach ($others as $order => $id) {
                $DB->set_field('local_abcld_card', 'sortorder', $order, ['id' => $id]);
            }
        }
        $DB->set_field('local_abcld_design', 'timemodified', time(), ['id' => $designid]);
        $transaction->allow_commit();
    }

    /**
     * Sequence names of a storyboard, indexed by column number.
     *
     * @param \stdClass $design
     * @return string[]
     */
    public static function get_unit_names(\stdClass $design): array {
        $names = json_decode((string) ($design->unitnames ?? ''), true);
        return is_array($names) ? $names : [];
    }

    /**
     * Import a parsed file into the storyboard.
     *
     * When appending, an activity with the same title in the same column is skipped.
     * Activities already generated in the course are never touched.
     *
     * @param \stdClass $design
     * @param array $parsed Result of interchange::parse().
     * @param bool $replace Remove the existing cards first.
     * @return array ['added' => int, 'skipped' => int, 'replaced' => int]
     */
    public static function import(\stdClass $design, array $parsed, bool $replace): array {
        global $DB;
        $result = ['added' => 0, 'skipped' => 0, 'replaced' => $parsed['replaced']];
        $transaction = $DB->start_delegated_transaction();
        if ($replace) {
            $DB->delete_records('local_abcld_card', ['designid' => $design->id]);
        }
        $existing = [];
        foreach (self::get_cards($design->id) as $card) {
            $existing[$card->week . '|' . \core_text::strtolower($card->title)] = true;
        }
        foreach ($parsed['cards'] as $card) {
            if (isset($existing[$card->week . '|' . \core_text::strtolower($card->title)])) {
                $result['skipped']++;
                continue;
            }
            self::save_card($design->id, $card);
            $result['added']++;
        }

        $current = $replace ? [] : self::get_unit_names($design);
        $names = $current + array_filter($parsed['units'], 'strlen');
        $design->unitnames = json_encode((object) $names, JSON_UNESCAPED_UNICODE);
        $DB->set_field('local_abcld_design', 'unitnames', $design->unitnames, ['id' => $design->id]);
        $transaction->allow_commit();
        return $result;
    }

    /**
     * Delete a card.
     *
     * @param int $cardid
     * @param int $designid
     */
    public static function delete_card(int $cardid, int $designid): void {
        global $DB;
        $DB->delete_records('local_abcld_card', ['id' => $cardid, 'designid' => $designid]);
        $DB->set_field('local_abcld_design', 'timemodified', time(), ['id' => $designid]);
    }

    /**
     * Delete a storyboard and its cards (used when a course is deleted).
     *
     * @param int $courseid
     */
    public static function delete_course_design(int $courseid): void {
        global $DB;
        if ($design = $DB->get_record('local_abcld_design', ['courseid' => $courseid])) {
            $DB->delete_records('local_abcld_card', ['designid' => $design->id]);
            $DB->delete_records('local_abcld_design', ['id' => $design->id]);
        }
    }

    /**
     * Compute minutes per type, overall and per week.
     *
     * @param \stdClass[] $cards
     * @return array ['total' => int, 'types' => [type => minutes],
     *               'weeks' => [week => ['total' => int, 'types' => [type => minutes]]]]
     */
    public static function compute_stats(array $cards): array {
        $empty = array_fill_keys(types::ALL, 0);
        $stats = ['total' => 0, 'types' => $empty, 'weeks' => [],
            'modalities' => array_fill_keys(types::MODALITIES, 0)];
        foreach ($cards as $card) {
            $week = (int) $card->week;
            if (!isset($stats['weeks'][$week])) {
                $stats['weeks'][$week] = ['total' => 0, 'types' => $empty];
            }
            $stats['total'] += $card->duration;
            $stats['types'][$card->type] += $card->duration;
            if (isset($card->modality, $stats['modalities'][$card->modality])) {
                $stats['modalities'][$card->modality] += $card->duration;
            }
            $stats['weeks'][$week]['total'] += $card->duration;
            $stats['weeks'][$week]['types'][$card->type] += $card->duration;
        }
        ksort($stats['weeks']);
        return $stats;
    }

    /**
     * Next position at the end of a week.
     *
     * @param int $designid
     * @param int $week
     * @return int
     */
    protected static function next_sortorder(int $designid, int $week): int {
        global $DB;
        $max = $DB->get_field_select('local_abcld_card', 'MAX(sortorder)', 'designid = ? AND week = ?', [$designid, $week]);
        return $max === null || $max === false ? 0 : (int) $max + 1;
    }
}
