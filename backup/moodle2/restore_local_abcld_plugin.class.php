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
 * Course restore of the storyboard.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the storyboard of a course, into a new or an existing course.
 */
class restore_local_abcld_plugin extends restore_local_plugin {

    /** @var int Storyboard of the target course. */
    protected $designid = 0;

    /** @var bool[] Cards already in the target storyboard, as "week|title". */
    protected $existing = [];

    /** @var int[] Ids of the cards inserted, whose references are still the ones of the backup. */
    protected $restored = [];

    /**
     * Paths of the storyboard in the course backup.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [
            new restore_path_element('local_abcld_design', $this->get_pathfor('/design')),
            new restore_path_element('local_abcld_card', $this->get_pathfor('/design/cards/card')),
        ];
    }

    /**
     * Create the storyboard of the target course, or complete the one it has.
     *
     * @param array $data
     */
    public function process_local_abcld_design($data) {
        global $DB;
        $data = (object) $data;
        $courseid = $this->task->get_courseid();
        $deleting = in_array($this->task->get_target(),
            [backup::TARGET_CURRENT_DELETING, backup::TARGET_EXISTING_DELETING]);

        $design = $DB->get_record('local_abcld_design', ['courseid' => $courseid]);
        if ($design && $deleting) {
            $DB->delete_records('local_abcld_card', ['designid' => $design->id]);
            $DB->set_field('local_abcld_design', 'unitnames', $data->unitnames, ['id' => $design->id]);
        }
        if ($design) {
            $this->designid = $design->id;
            foreach ($DB->get_records('local_abcld_card', ['designid' => $design->id]) as $card) {
                $this->existing[$card->week . '|' . core_text::strtolower($card->title)] = true;
            }
        } else {
            unset($data->id);
            $data->courseid = $courseid;
            $this->designid = $DB->insert_record('local_abcld_design', $data);
        }
    }

    /**
     * Restore one card, unless the target storyboard already has it.
     *
     * @param array $data
     */
    public function process_local_abcld_card($data) {
        global $DB;
        $data = (object) $data;
        if (isset($this->existing[$data->week . '|' . core_text::strtolower($data->title)])) {
            return;
        }
        unset($data->id);
        $data->designid = $this->designid;
        $this->restored[] = $DB->insert_record('local_abcld_card', $data);
    }

    /**
     * Once sections, activities and outcomes exist, point the cards to the new ones.
     */
    public function after_restore_course() {
        global $DB;
        foreach ($this->restored as $id) {
            $card = $DB->get_record('local_abcld_card', ['id' => $id], '*', MUST_EXIST);
            // A section that was not restored is found again by its number, an activity can be generated again.
            $card->sectionid = $this->newid('course_section', $card->sectionid);
            $card->cmid = $this->newid('course_module', $card->cmid);
            $card->outcomeid = $this->newid('outcome', $card->outcomeid);
            if (!$card->outcomeid) {
                // Lets the objective become an outcome of the new course.
                $card->outcomesynced = '';
                $card->outcomecreated = 0;
            }
            $DB->update_record('local_abcld_card', $card);
        }
    }

    /**
     * New id of a restored element.
     *
     * @param string $name Mapping name.
     * @param int $oldid
     * @return int 0 if the element was not restored.
     */
    protected function newid(string $name, $oldid): int {
        return $oldid ? (int) $this->get_mappingid($name, $oldid, 0) : 0;
    }
}
