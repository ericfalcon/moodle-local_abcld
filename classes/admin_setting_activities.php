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
 * Activities of a learning type: also remembers which modules existed when it was saved.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_activities extends \admin_setting_configmulticheckbox {

    /**
     * Save the ticked modules, and the modules the administrator could choose from.
     *
     * @param mixed $data
     * @return string Error message, empty on success.
     */
    public function write_setting($data) {
        $error = parent::write_setting($data);
        if ($error === '' && $this->load_choices()) {
            set_config('knownmodules', implode(',', array_keys($this->choices)), 'local_abcld');
        }
        return $error;
    }
}
