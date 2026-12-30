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

    /** @var string[][] Usual levels of each learning type: the default of the site setting. */
    const SUITED = [
        'acquisition' => ['remember', 'understand'],
        'investigation' => ['understand', 'analyse', 'evaluate'],
        'collaboration' => ['apply', 'analyse', 'create'],
        'discussion' => ['understand', 'evaluate'],
        'practice' => ['apply', 'analyse'],
        'production' => ['evaluate', 'create'],
    ];

    /**
     * Levels suited to a learning type.
     *
     * @param string $type
     * @return string[] Level keys, from the simplest to the most complex.
     */
    public static function suited(string $type): array {
        $setting = get_config('local_abcld', 'levels_' . $type);
        return $setting === false ? self::SUITED[$type] : array_values(array_intersect(self::LEVELS, explode(',', $setting)));
    }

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
     * Script listing first the levels suited to the selected learning type, and putting
     * the chosen verb at the start of the objective: a verb of the list already there is
     * replaced, other text is kept.
     *
     * @return string
     */
    public static function javascript(): string {
        $suited = [];
        foreach (types::ALL as $type) {
            // Position of each level in the menu, after the "choose a verb" group.
            $suited[$type] = array_map(function ($level) {
                return array_search($level, self::LEVELS) + 1;
            }, self::suited($type));
        }
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        return '(function(suited) {
    const list = document.getElementById("id_bloomverb");
    const field = document.getElementById("id_objective");
    const type = document.getElementById("id_type");
    if (!list || !field || !type) {
        return;
    }
    const groups = [...list.querySelectorAll("optgroup")];
    const labels = groups.map(g => g.label);
    const update = () => {
        const chosen = list.value;
        const good = suited[type.value] || [];
        groups.forEach((g, i) => g.label = good.includes(i) ? "★ " + labels[i] : labels[i]);
        const rank = i => i === 0 ? 0 : (good.includes(i) ? 1 : 2);
        groups.map((g, i) => i).sort((a, b) => rank(a) - rank(b) || a - b).forEach(i => list.appendChild(groups[i]));
        list.value = chosen;
    };
    type.addEventListener("change", update);
    update();
    const verbs = [...list.options].map(o => o.value).filter(Boolean).sort((a, b) => b.length - a.length);
    list.addEventListener("change", () => {
        const verb = list.value;
        if (!verb) {
            return;
        }
        let rest = field.value.trim();
        const old = verbs.find(v => rest.toLowerCase() === v.toLowerCase()
            || rest.toLowerCase().startsWith(v.toLowerCase() + " "));
        if (old) {
            rest = rest.slice(old.length).trim();
        } else if (/^\p{Lu}\p{Ll}/u.test(rest)) {
            rest = rest.charAt(0).toLowerCase() + rest.slice(1);
        }
        field.value = verb + " " + rest;
        field.focus();
    });
})(' . json_encode($suited, $flags) . ');';
    }
}
