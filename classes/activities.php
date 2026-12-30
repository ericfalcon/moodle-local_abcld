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
 * The activity modules really available on this site, third-party plugins included.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activities {

    /** @var string[][] Preferred modules for "automatic", first available wins. */
    const PREFERRED = [
        'acquisition' => ['page', 'book', 'label'],
        'investigation' => ['page', 'forum', 'label'],
        'collaboration' => ['forum', 'wiki', 'glossary'],
        'discussion' => ['forum', 'chat', 'label'],
        'practice' => ['assign', 'quiz', 'feedback'],
        'production' => ['assign', 'workshop', 'forum'],
    ];

    /**
     * Modules the current user can add to the course page: installed, enabled and allowed.
     *
     * @param \stdClass $course
     * @return string[] Localised names indexed by module, sorted by name.
     */
    public static function options(\stdClass $course): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $options = [];
        foreach ($DB->get_records_menu('modules', ['visible' => 1], 'name', 'id, name') as $name) {
            if ($name === 'subsection' || !file_exists(\core_component::get_component_directory('mod_' . $name) . '/lib.php')) {
                continue;
            }
            if (defined('FEATURE_CAN_DISPLAY') && !plugin_supports('mod', $name, FEATURE_CAN_DISPLAY, true)) {
                continue;
            }
            if (course_allowed_module($course, $name)) {
                $options[$name] = get_string('modulename', 'mod_' . $name);
            }
        }
        \core_collator::asort($options);
        return $options;
    }

    /**
     * Module to create for a card.
     *
     * @param \stdClass $card
     * @param string[] $options Result of options().
     * @return string Module name, or '' if nothing suitable is available.
     */
    public static function for_card(\stdClass $card, array $options): string {
        $chosen = (string) ($card->activity ?? '');
        if ($chosen !== '') {
            return isset($options[$chosen]) ? $chosen : '';
        }
        foreach (self::PREFERRED[$card->type] as $name) {
            if (isset($options[$name])) {
                return $name;
            }
        }
        return '';
    }
}
