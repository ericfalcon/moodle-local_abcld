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
 * Course backup of the storyboard.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the storyboard of a course to its backup. It holds no user data.
 */
class backup_local_abcld_plugin extends backup_local_plugin {

    /**
     * Structure attached to the course.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $design = new backup_nested_element('design', ['id'], ['name', 'unitnames', 'timecreated', 'timemodified']);
        $cards = new backup_nested_element('cards');
        $card = new backup_nested_element('card', ['id'], [
            'title', 'description', 'type', 'objective', 'modality', 'activity', 'outcomeid', 'outcomecreated',
            'outcomesynced', 'duration', 'sectionid', 'week', 'cmid', 'sortorder', 'timecreated', 'timemodified',
        ]);

        $plugin->add_child($wrapper);
        $wrapper->add_child($design);
        $design->add_child($cards);
        $cards->add_child($card);

        $design->set_source_table('local_abcld_design', ['courseid' => backup::VAR_COURSEID]);
        $card->set_source_table('local_abcld_card', ['designid' => backup::VAR_PARENTID], 'week, sortorder, id');
        // Include the course outcomes the cards refer to.
        $card->annotate_ids('outcome', 'outcomeid');

        return $plugin;
    }
}
