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
 * Keeps the learning objectives of the cards and the course outcomes in step,
 * in both directions, when outcomes are enabled on the site.
 *
 * Outcomes are never deleted: they may already carry grades. If both sides were
 * reworded since the last synchronisation, the card wins.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class outcomes {
    /**
     * Whether outcomes are enabled on the site.
     *
     * @return bool
     */
    public static function enabled(): bool {
        global $CFG;
        if (empty($CFG->enableoutcomes)) {
            return false;
        }
        require_once($CFG->libdir . '/gradelib.php');
        return true;
    }

    /**
     * Outcomes of the course, indexed by id.
     *
     * @param \stdClass $course
     * @return \grade_outcome[]
     */
    public static function available(\stdClass $course): array {
        $outcomes = [];
        if (self::enabled()) {
            foreach (\grade_outcome::fetch_all_available($course->id) ?: [] as $outcome) {
                $outcomes[(int) $outcome->id] = $outcome;
            }
        }
        return $outcomes;
    }

    /**
     * Course outcomes that no card mentions.
     *
     * @param \stdClass $course
     * @param \stdClass[] $cards
     * @return string[]
     */
    public static function uncovered(\stdClass $course, array $cards): array {
        $names = [];
        foreach (self::available($course) as $outcome) {
            foreach ($cards as $card) {
                if (self::same($outcome->fullname, (string) $card->objective)) {
                    continue 2;
                }
            }
            $names[] = $outcome->fullname;
        }
        return $names;
    }

    /**
     * Moodle to storyboard: bring outcomes reworded in the course back into their cards.
     *
     * @param \stdClass $course
     * @param int $designid
     */
    public static function pull(\stdClass $course, int $designid): void {
        global $DB;
        $outcomes = self::available($course);
        if (!self::enabled()) {
            return;
        }
        foreach ($DB->get_records_select('local_abcld_card', 'designid = ? AND outcomeid > 0', [$designid]) as $card) {
            $outcome = $outcomes[(int) $card->outcomeid] ?? null;
            if (!$outcome) {
                // Deleted in Moodle: keep the text, and remember it so it is not created again.
                $DB->set_field('local_abcld_card', 'outcomeid', 0, ['id' => $card->id]);
                continue;
            }
            $unchangedhere = self::same((string) $card->objective, (string) $card->outcomesynced);
            if ($unchangedhere && $outcome->fullname !== (string) $card->outcomesynced) {
                $DB->set_field('local_abcld_card', 'objective', $outcome->fullname, ['id' => $card->id]);
                $DB->set_field('local_abcld_card', 'outcomesynced', $outcome->fullname, ['id' => $card->id]);
            }
        }
    }

    /**
     * Storyboard to Moodle: create or reuse the course outcome matching the objective of a card.
     *
     * @param \stdClass $course
     * @param int $cardid
     * @return int Outcome id, 0 if there is none.
     */
    public static function sync_card(\stdClass $course, int $cardid): int {
        global $DB;
        if (
            !self::enabled()
                || !has_capability('moodle/grade:manageoutcomes', \context_course::instance($course->id))
        ) {
            return 0;
        }

        $card = $DB->get_record('local_abcld_card', ['id' => $cardid], '*', MUST_EXIST);
        $objective = trim((string) $card->objective);
        if ($objective === '') {
            self::remember($card->id, 0, false, '');
            return 0;
        }

        $outcomes = self::available($course);
        $current = $outcomes[(int) $card->outcomeid] ?? null;
        foreach ($outcomes as $outcome) {
            if (self::same($outcome->fullname, $objective)) {
                $created = $card->outcomecreated && (int) $outcome->id === (int) $card->outcomeid;
                self::remember($card->id, (int) $outcome->id, $created, $outcome->fullname);
                return (int) $outcome->id;
            }
        }

        // The outcome of this very text was deleted in Moodle: respect that.
        if (!$current && self::same((string) $card->outcomesynced, $objective)) {
            return 0;
        }

        // The objective was reworded: rename our outcome as long as nothing else relies on it.
        if ($current && $card->outcomecreated && !self::used($current->id, $card->id)) {
            $current->fullname = $objective;
            $current->shortname = self::shortname($course->id, $objective, $current->id);
            $current->update('local/abcld');
            self::remember($card->id, (int) $current->id, true, $objective);
            return (int) $current->id;
        }

        $outcome = new \grade_outcome([
            'courseid' => $course->id,
            'shortname' => self::shortname($course->id, $objective),
            'fullname' => $objective,
            'scaleid' => self::scaleid($course->id),
        ], false);
        $outcome->insert('local/abcld');
        self::remember($card->id, (int) $outcome->id, true, $objective);
        return (int) $outcome->id;
    }

    /**
     * Compare two objectives, ignoring case and spacing.
     *
     * @param string $first
     * @param string $second
     * @return bool
     */
    protected static function same(string $first, string $second): bool {
        $clean = function (string $text): string {
            return \core_text::strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
        };
        return $clean($first) === $clean($second);
    }

    /**
     * Link a card to its outcome.
     *
     * @param int $cardid
     * @param int $outcomeid
     * @param bool $created Whether the plugin created the outcome.
     * @param string $synced Text both sides agreed on.
     */
    protected static function remember(int $cardid, int $outcomeid, bool $created, string $synced): void {
        global $DB;
        $DB->set_field('local_abcld_card', 'outcomeid', $outcomeid, ['id' => $cardid]);
        $DB->set_field('local_abcld_card', 'outcomecreated', (int) $created, ['id' => $cardid]);
        $DB->set_field('local_abcld_card', 'outcomesynced', $synced, ['id' => $cardid]);
    }

    /**
     * Whether an activity or another card relies on the outcome.
     *
     * @param int $outcomeid
     * @param int $cardid
     * @return bool
     */
    protected static function used(int $outcomeid, int $cardid): bool {
        global $DB;
        if (
            $DB->record_exists('grade_items', ['outcomeid' => $outcomeid])
                || $DB->record_exists_select('local_abcld_card', 'outcomeid = ? AND id <> ?', [$outcomeid, $cardid])
        ) {
            return true;
        }
        // Recent versions link outcomes without a scale to activities in their own table.
        return $DB->get_manager()->table_exists('grade_outcomes_modules')
            && $DB->record_exists_sql('SELECT 1 FROM {grade_outcomes_modules} m
                  JOIN {grade_outcomes_courses} c ON c.id = m.outcomecourseid
                 WHERE c.outcomeid = ?', [$outcomeid]);
    }

    /**
     * A short name not yet used in the course.
     *
     * @param int $courseid
     * @param string $objective
     * @param int $outcomeid Outcome being renamed, if any.
     * @return string
     */
    protected static function shortname(int $courseid, string $objective, int $outcomeid = 0): string {
        global $DB;
        $base = \core_text::substr(trim(preg_replace('/\s+/u', ' ', $objective)), 0, 240);
        $name = $base;
        for (
            $i = 2; $DB->record_exists_select(
                'grade_outcomes',
                'courseid = ? AND shortname = ? AND id <> ?',
                [$courseid, $name, $outcomeid]
            ); $i++
        ) {
            $name = $base . ' (' . $i . ')';
        }
        return $name;
    }

    /**
     * Scale of a new outcome: none where Moodle allows it, otherwise the first standard scale.
     *
     * @param int $courseid
     * @return int|null
     */
    protected static function scaleid(int $courseid): ?int {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/grade/grade_outcome.php');
        if (method_exists(\grade_outcome::class, 'add_outcome_to_module')) {
            return null;
        }
        $scales = $DB->get_records('scale', ['courseid' => 0], 'id', 'id', 0, 1);
        if ($scales) {
            return (int) reset($scales)->id;
        }
        $scale = new \grade_scale([
            'courseid' => $courseid,
            'userid' => $USER->id,
            'name' => get_string('outcomescale', 'local_abcld'),
            'scale' => get_string('outcomescaleitems', 'local_abcld'),
            'description' => '',
        ], false);
        return (int) $scale->insert('local/abcld');
    }
}
