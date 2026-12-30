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
     * Verbs grouped by level, in the shape a "selectgroups" form element expects.
     *
     * @return array[] Level name => [verb => verb].
     */
    public static function options(): array {
        $groups = [get_string('bloomchoose', 'local_abcld') => ['' => get_string('bloomnone', 'local_abcld')]];
        foreach (self::LEVELS as $index => $level) {
            $verbs = array_filter(array_map('trim', explode(',', get_string('bloom_' . $level . '_verbs', 'local_abcld'))));
            $groups[($index + 1) . '. ' . get_string('bloom_' . $level, 'local_abcld')] = array_combine($verbs, $verbs);
        }
        return $groups;
    }

    /**
     * Script putting the chosen verb at the start of the objective.
     * A verb of the list already there is replaced; other text is kept.
     *
     * @return string
     */
    public static function javascript(): string {
        return <<<'JS'
(function() {
    const list = document.getElementById('id_bloomverb');
    const field = document.getElementById('id_objective');
    if (!list || !field) {
        return;
    }
    const verbs = [...list.options].map(o => o.value).filter(Boolean).sort((a, b) => b.length - a.length);
    list.addEventListener('change', () => {
        const verb = list.value;
        if (!verb) {
            return;
        }
        let rest = field.value.trim();
        const old = verbs.find(v => rest.toLowerCase() === v.toLowerCase()
            || rest.toLowerCase().startsWith(v.toLowerCase() + ' '));
        if (old) {
            rest = rest.slice(old.length).trim();
        } else if (/^\p{Lu}\p{Ll}/u.test(rest)) {
            rest = rest.charAt(0).toLowerCase() + rest.slice(1);
        }
        field.value = verb + ' ' + rest;
        field.focus();
    });
})();
JS;
    }
}
