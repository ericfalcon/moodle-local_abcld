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

    /** @var string[][] Usual modules of each learning type: the default of the site setting. */
    const SUITED = [
        'acquisition' => ['page', 'book', 'resource', 'url', 'folder', 'label', 'lesson', 'h5pactivity', 'imscp', 'scorm'],
        'investigation' => ['page', 'url', 'forum', 'data', 'lesson', 'feedback', 'survey', 'label'],
        'collaboration' => ['wiki', 'glossary', 'forum', 'data', 'workshop'],
        'discussion' => ['forum', 'chat', 'choice', 'bigbluebuttonbn'],
        'practice' => ['quiz', 'assign', 'lesson', 'h5pactivity', 'scorm', 'choice', 'feedback', 'lti'],
        'production' => ['assign', 'workshop', 'forum', 'wiki', 'data', 'glossary'],
    ];

    /** @var string[][] For other plugins, the types matching the purpose they declare to Moodle. */
    const PURPOSES = [
        'content' => ['acquisition'],
        'interactivecontent' => ['acquisition', 'practice'],
        'assessment' => ['practice', 'production'],
        'collaboration' => ['collaboration', 'investigation'],
        'communication' => ['discussion'],
    ];

    /**
     * Modules proposed for a learning type when the site has not chosen.
     *
     * @param string $type
     * @param string[] $modules Installed module names.
     * @return string[]
     */
    public static function default_suited(string $type, array $modules): array {
        global $CFG;
        require_once($CFG->libdir . '/moodlelib.php');
        $known = array_unique(array_merge(...array_values(self::SUITED)));
        $suited = [];
        foreach ($modules as $name) {
            if (in_array($name, $known, true)) {
                $match = in_array($name, self::SUITED[$type], true);
            } else {
                $purpose = defined('FEATURE_MOD_PURPOSE') ? plugin_supports('mod', $name, FEATURE_MOD_PURPOSE) : null;
                $match = in_array($type, self::PURPOSES[$purpose] ?? [], true);
            }
            if ($match) {
                $suited[] = $name;
            }
        }
        return $suited;
    }

    /**
     * Available modules that suit a learning type.
     *
     * @param string $type
     * @param string[] $options Result of options().
     * @return string[] Module names, in the order of the options.
     */
    public static function suited(string $type, array $options): array {
        $setting = get_config('local_abcld', 'activities_' . $type);
        $names = array_keys($options);
        if ($setting === false) {
            return self::default_suited($type, $names);
        }
        // Modules installed since the setting was saved are still proposed by their purpose.
        $known = (string) get_config('local_abcld', 'knownmodules');
        $new = $known === '' ? [] : array_diff($names, explode(',', $known));
        $chosen = array_merge(explode(',', $setting), self::default_suited($type, $new));
        return array_values(array_intersect($names, $chosen));
    }

    /**
     * Script listing first, in the activity menu, the modules suited to the selected learning type.
     *
     * @param string[] $options Result of options().
     * @return string
     */
    public static function javascript(array $options): string {
        $suited = [];
        foreach (types::ALL as $type) {
            $suited[$type] = self::suited($type, $options);
        }
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $labels = [get_string('activitysuited', 'local_abcld'), get_string('activityother', 'local_abcld')];
        return '(function(suited, labels) {
    const type = document.getElementById("id_type");
    const list = document.getElementById("id_activity");
    if (!type || !list) {
        return;
    }
    const all = [...list.options];
    const update = () => {
        const chosen = list.value;
        const good = suited[type.value] || [];
        const groups = labels.map(label => {
            const group = document.createElement("optgroup");
            group.label = label;
            return group;
        });
        all.filter(o => o.value).forEach(o => groups[good.includes(o.value) ? 0 : 1].appendChild(o));
        list.replaceChildren(all.find(o => !o.value), ...groups.filter(g => g.children.length));
        list.value = chosen;
    };
    type.addEventListener("change", update);
    update();
})(' . json_encode($suited, $flags) . ', ' . json_encode($labels, $flags) . ');';
    }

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
        // A usual module the site keeps for this type, else any it keeps, else a usual one.
        $preferred = array_values(array_intersect(self::PREFERRED[$card->type], array_keys($options)));
        $suited = self::suited($card->type, $options);
        $candidates = array_merge(array_intersect($preferred, $suited), $suited, $preferred);
        return $candidates ? reset($candidates) : '';
    }
}
