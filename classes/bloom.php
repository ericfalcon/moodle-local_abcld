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
 * Action verbs of Bloom's revised taxonomy (Anderson and Krathwohl, 2001).
 *
 * The verbs are language strings, so a site can adapt them in its language customisation.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bloom {
    /** @var string[] The six cognitive processes, from the simplest to the most complex. */
    const LEVELS = ['remember', 'understand', 'apply', 'analyse', 'evaluate', 'create'];

    /**
     * Verbs put forward for a learning type: the site setting, else the list of the language pack.
     *
     * @param string $type
     * @return string[]
     */
    public static function suited(string $type): array {
        $verbs = trim((string) get_config('local_abcld', 'verbs_' . $type));
        return self::split($verbs !== '' ? $verbs : get_string('verbs_' . $type, 'local_abcld'));
    }

    /**
     * Read a list of verbs separated by commas or lines.
     *
     * @param string $list
     * @return string[]
     */
    protected static function split(string $list): array {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\n]+/', $list)), 'strlen')));
    }

    /**
     * Verbs grouped by level, in the shape a "selectgroups" form element expects.
     *
     * @return array[] Level name => [verb => verb].
     */
    public static function options(): array {
        $groups = [get_string('bloomchoose', 'local_abcld') => ['' => get_string('bloomnone', 'local_abcld')]];
        foreach (self::LEVELS as $index => $level) {
            $verbs = self::split(get_string('bloom_' . $level . '_verbs', 'local_abcld'));
            $groups[($index + 1) . '. ' . get_string('bloom_' . $level, 'local_abcld')] = array_combine($verbs, $verbs);
        }
        return $groups;
    }

    /**
     * What the card form needs to list first the verbs suited to the selected learning type.
     *
     * @return array
     */
    public static function form_data(): array {
        $suited = [];
        foreach (types::ALL as $type) {
            $suited[$type] = self::suited($type);
        }
        return ['suited' => $suited, 'heading' => get_string('verbssuited', 'local_abcld')];
    }
}
