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
     * Script listing first the verbs suited to the selected learning type, each with its
     * Bloom level, and putting the chosen verb at the start of the objective: a verb of
     * the list already there is replaced, other text is kept.
     *
     * @return string
     */
    public static function javascript(): string {
        $suited = [];
        foreach (types::ALL as $type) {
            $suited[$type] = self::suited($type);
        }
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        return '(function(suited, heading) {
    const list = document.getElementById("id_bloomverb");
    const field = document.getElementById("id_objective");
    const type = document.getElementById("id_type");
    if (!list || !field || !type) {
        return;
    }
    const groups = [...list.querySelectorAll("optgroup")];
    const levels = groups.slice(1).map(g => ({group: g, name: g.label.replace(/^\d+\.\s*/, ""), options: [...g.children]}));
    const known = new Map();
    levels.forEach(l => l.options.forEach(o => known.set(o.value, {option: o, level: l.name})));
    const best = document.createElement("optgroup");
    best.label = heading;
    let custom = [];
    const update = () => {
        const chosen = list.value;
        custom.forEach(o => o.remove());
        custom = [];
        best.replaceChildren();
        levels.forEach(l => {
            l.options.forEach(o => o.textContent = o.value);
            l.group.replaceChildren(...l.options);
        });
        (suited[type.value] || []).forEach(verb => {
            const entry = known.get(verb);
            const option = entry ? entry.option : new Option(verb, verb);
            if (entry) {
                option.textContent = verb + " (" + entry.level + ")";
            } else {
                custom.push(option);
            }
            best.appendChild(option);
        });
        list.insertBefore(best, groups[1] || null);
        best.hidden = !best.children.length;
        list.value = chosen;
    };
    type.addEventListener("change", update);
    update();
    list.addEventListener("change", () => {
        const verb = list.value;
        if (!verb) {
            return;
        }
        const verbs = [...list.options].map(o => o.value).filter(Boolean).sort((a, b) => b.length - a.length);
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
})(' . json_encode($suited, $flags) . ', ' . json_encode(get_string('verbssuited', 'local_abcld'), $flags) . ');';
    }
}
