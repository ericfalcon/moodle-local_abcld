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
 * Turn the activities and resources already in a course into storyboard cards.
 *
 * The reverse of the course generator. Nothing in the course is changed.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_importer {
    /** @var string[] Learning type first proposed for the usual modules: the teacher adjusts it. */
    const TYPES = [
        'assign' => 'production',
        'bigbluebuttonbn' => 'discussion',
        'book' => 'acquisition',
        'chat' => 'discussion',
        'choice' => 'discussion',
        'data' => 'collaboration',
        'feedback' => 'investigation',
        'folder' => 'acquisition',
        'forum' => 'discussion',
        'glossary' => 'collaboration',
        'h5pactivity' => 'practice',
        'imscp' => 'acquisition',
        'lesson' => 'acquisition',
        'lti' => 'practice',
        'page' => 'acquisition',
        'quiz' => 'practice',
        'resource' => 'acquisition',
        'scorm' => 'acquisition',
        'survey' => 'investigation',
        'url' => 'acquisition',
        'wiki' => 'collaboration',
        'workshop' => 'production',
    ];

    /** @var string[] Modules that are not learning activities on the course page. */
    const IGNORED = ['label', 'qbank', 'subsection'];

    /**
     * Add one card for each activity of the course sections that has none yet.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @return int Number of cards added.
     */
    public static function import(\stdClass $course, \stdClass $design): int {
        global $DB;
        $linked = [];
        foreach (manager::get_course_cards($course, $design) as $card) {
            $linked[(int) $card->cmid] = true;
        }

        $modinfo = get_fast_modinfo($course);
        $added = 0;
        foreach (manager::get_course_sections($course) as $column => $section) {
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (isset($linked[$cm->id]) || $cm->deletioninprogress || in_array($cm->modname, self::IGNORED, true)) {
                    continue;
                }
                $cardid = manager::save_card($design->id, (object) [
                    'title' => \core_text::substr($cm->name, 0, 255),
                    'type' => self::type_for($cm->modname),
                    'activity' => $cm->modname,
                    // Unknown: the storyboard advises to fill it in.
                    'duration' => 0,
                    'week' => $column,
                ]);
                $DB->set_field('local_abcld_card', 'cmid', $cm->id, ['id' => $cardid]);
                $added++;
            }
        }
        return $added;
    }

    /**
     * Learning type proposed for a module.
     *
     * @param string $modname
     * @return string
     */
    public static function type_for(string $modname): string {
        if (isset(self::TYPES[$modname])) {
            return self::TYPES[$modname];
        }
        foreach (types::ALL as $type) {
            if (activities::default_suited($type, [$modname])) {
                return $type;
            }
        }
        return 'acquisition';
    }
}
