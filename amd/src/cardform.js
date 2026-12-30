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
 * Card form: activities and verbs suited to the learning type, and verb insertion.
 *
 * @module     local_abcld/cardform
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * List first the activities suited to the selected learning type.
 *
 * @param {HTMLSelectElement} type
 * @param {Object} data Suited modules by type, and group labels.
 */
const sortActivities = (type, data) => {
    const list = document.getElementById('id_activity');
    if (!list) {
        return;
    }
    const all = [...list.options];
    const update = () => {
        const chosen = list.value;
        const good = data.suited[type.value] || [];
        const groups = data.labels.map(label => {
            const group = document.createElement('optgroup');
            group.label = label;
            return group;
        });
        all.filter(o => o.value).forEach(o => groups[good.includes(o.value) ? 0 : 1].appendChild(o));
        list.replaceChildren(all.find(o => !o.value), ...groups.filter(g => g.children.length));
        list.value = chosen;
    };
    type.addEventListener('change', update);
    update();
};

/**
 * List first the verbs suited to the selected learning type, each with its Bloom level,
 * and put the chosen verb at the start of the objective: a verb of the list already there
 * is replaced, other text is kept.
 *
 * @param {HTMLSelectElement} type
 * @param {Object} data Suited verbs by type, and the group heading.
 */
const sortVerbs = (type, data) => {
    const list = document.getElementById('id_bloomverb');
    const field = document.getElementById('id_objective');
    if (!list || !field) {
        return;
    }
    const groups = [...list.querySelectorAll('optgroup')];
    const levels = groups.slice(1).map(group => ({
        group,
        name: group.label.replace(/^\d+\.\s*/, ''),
        options: [...group.children],
    }));
    const known = new Map();
    levels.forEach(level => level.options.forEach(option => known.set(option.value, {option, level: level.name})));
    const best = document.createElement('optgroup');
    best.label = data.heading;

    const update = () => {
        const chosen = list.value;
        best.replaceChildren();
        levels.forEach(level => {
            level.options.forEach(option => {
                option.textContent = option.value;
            });
            level.group.replaceChildren(...level.options);
        });
        (data.suited[type.value] || []).forEach(verb => {
            const entry = known.get(verb);
            const option = entry ? entry.option : new Option(verb, verb);
            if (entry && entry.level !== verb) {
                option.textContent = `${verb} (${entry.level})`;
            }
            best.appendChild(option);
        });
        list.insertBefore(best, groups[1] || null);
        best.hidden = !best.children.length;
        list.value = chosen;
    };
    type.addEventListener('change', update);
    update();

    list.addEventListener('change', () => {
        const verb = list.value;
        if (!verb) {
            return;
        }
        const verbs = [...list.options].map(o => o.value).filter(Boolean).sort((a, b) => b.length - a.length);
        let rest = field.value.trim();
        const old = verbs.find(v => rest.toLowerCase() === v.toLowerCase()
            || rest.toLowerCase().startsWith(v.toLowerCase() + ' '));
        if (old) {
            rest = rest.slice(old.length).trim();
        } else if (/^\p{Lu}\p{Ll}/u.test(rest)) {
            rest = rest.charAt(0).toLowerCase() + rest.slice(1);
        }
        field.value = `${verb} ${rest}`;
        field.focus();
    });
};

/**
 * Initialise the card form. The data is read from the page: it is too large for init arguments.
 */
export const init = () => {
    const holder = document.querySelector('[data-region="abcld-cardform"]');
    const type = document.getElementById('id_type');
    if (!holder || !type) {
        return;
    }
    sortActivities(type, JSON.parse(holder.dataset.activities));
    sortVerbs(type, JSON.parse(holder.dataset.verbs));
};
