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
 * Button giving direct access to the storyboard on the course page, in edit mode.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_button {
    /**
     * Hook callback (Moodle 4.4 and later).
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        self::add();
    }

    /**
     * Add the button if this is a course page being edited by someone allowed to use the storyboard.
     */
    public static function add(): void {
        global $PAGE;
        if (
            during_initial_install() || $PAGE->course->id == SITEID || strpos($PAGE->pagetype, 'course-view') !== 0
                || !$PAGE->user_is_editing()
        ) {
            return;
        }
        if (!has_capability('local/abcld:view', \context_course::instance($PAGE->course->id))) {
            return;
        }
        $url = new \moodle_url('/local/abcld/index.php', ['courseid' => $PAGE->course->id]);
        $PAGE->requires->js_call_amd(
            'local_abcld/coursebutton',
            'init',
            [$url->out(false), get_string('pluginname', 'local_abcld')]
        );
    }
}
