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
 * Admin settings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_abcld', get_string('pluginname', 'local_abcld'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_configtext('local_abcld/dominantthreshold',
        get_string('dominantthreshold', 'local_abcld'),
        get_string('dominantthreshold_desc', 'local_abcld'),
        \local_abcld\checker::DEFAULT_DOMINANT, PARAM_INT));

    if ($ADMIN->fulltree) {
        $modules = [];
        foreach (array_keys(\core_component::get_plugin_list('mod')) as $name) {
            if ($name !== 'subsection') {
                $modules[$name] = get_string('modulename', 'mod_' . $name);
            }
        }
        core_collator::asort($modules);
        foreach (\local_abcld\types::get_names() as $type => $typename) {
            $default = \local_abcld\activities::default_suited($type, array_keys($modules));
            $settings->add(new \local_abcld\admin_setting_activities('local_abcld/activities_' . $type,
                get_string('typeactivities', 'local_abcld', $typename),
                get_string('typeactivities_desc', 'local_abcld'),
                array_fill_keys($default, 1), $modules));
        }

        $levels = [];
        foreach (\local_abcld\bloom::LEVELS as $level) {
            $levels[$level] = get_string('bloom_' . $level, 'local_abcld');
        }
        foreach (\local_abcld\types::get_names() as $type => $typename) {
            $settings->add(new admin_setting_configmulticheckbox('local_abcld/levels_' . $type,
                get_string('typelevels', 'local_abcld', $typename),
                get_string('typelevels_desc', 'local_abcld'),
                array_fill_keys(\local_abcld\bloom::SUITED[$type], 1), $levels));
        }
    }
}
