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
 * Button giving access to the storyboard on the course page in edit mode.
 *
 * @module     local_abcld/coursebutton
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Insert the button above the course content.
 *
 * @param {string} url Storyboard address.
 * @param {string} label Button text.
 */
export const init = (url, label) => {
    const content = document.querySelector('.course-content');
    if (!content || document.querySelector('.local-abcld-button')) {
        return;
    }
    const bar = document.createElement('div');
    bar.className = 'local-abcld-button mb-3';
    const link = document.createElement('a');
    link.className = 'btn btn-primary';
    link.href = url;
    link.textContent = label;
    bar.appendChild(link);
    content.parentNode.insertBefore(bar, content);
};
