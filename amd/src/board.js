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
 * Drag and drop of ABC Learning Design cards between weeks.
 *
 * @module     local_abcld/board
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

let dragged = null;
let origin = null;

/**
 * Card container of the column under the pointer: a card can be dropped anywhere in a column.
 *
 * @param {HTMLElement} element Element under the pointer.
 * @returns {HTMLElement|null}
 */
const getZone = element => element.closest('.abcld-week')?.querySelector('[data-region="abcld-cards"]') || null;

/**
 * Index of the card to insert before, from the pointer's vertical position.
 *
 * @param {HTMLElement} zone Week container.
 * @param {number} y Pointer clientY.
 * @returns {HTMLElement|null} The card after the pointer, or null to append.
 */
const getCardAfter = (zone, y) => {
    const cards = [...zone.querySelectorAll('.abcld-card:not(.abcld-dragging)')];
    return cards.find(card => {
        const box = card.getBoundingClientRect();
        return y < box.top + box.height / 2;
    }) || null;
};

/**
 * Save the new place of a card, then reload the storyboard.
 *
 * @param {number} courseid
 * @param {HTMLElement} card
 * @param {HTMLElement} zone Target column.
 * @param {number} position Position in that column.
 * @returns {Promise}
 */
const save = (courseid, card, zone, position) => Ajax.call([{
    methodname: 'local_abcld_move_card',
    args: {
        courseid: courseid,
        cardid: parseInt(card.dataset.cardid, 10),
        week: parseInt(zone.dataset.week, 10),
        position: position,
    },
}])[0].then(() => window.location.reload()).catch(Notification.exception);

/**
 * Where a move button would take its card: the keyboard and touch alternative to dragging.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement} button
 * @returns {Object|null} Card, target column and position, or null if the card cannot go that way.
 */
const target = (root, button) => {
    const card = button.closest('.abcld-card');
    const zone = card.closest('[data-region="abcld-cards"]');
    const zones = [...root.querySelectorAll('[data-region="abcld-cards"]')];
    const cards = [...zone.querySelectorAll('.abcld-card')];
    const index = cards.indexOf(card);
    const direction = button.dataset.move;
    if (direction === 'up') {
        return index > 0 ? {card, zone, position: index - 1} : null;
    }
    if (direction === 'down') {
        return index < cards.length - 1 ? {card, zone, position: index + 1} : null;
    }
    const other = zones[zones.indexOf(zone) + (direction === 'next' ? 1 : -1)];
    return other ? {card, zone: other, position: other.querySelectorAll('.abcld-card').length} : null;
};

/**
 * Initialise the move buttons and drag and drop on the storyboard.
 */
export const init = () => {
    const root = document.querySelector('[data-region="abcld"]');
    if (!root || root.dataset.canmanage !== '1') {
        return;
    }
    const courseid = parseInt(root.dataset.courseid, 10);

    root.querySelectorAll('.abcld-move').forEach(button => {
        button.disabled = !target(root, button);
    });

    // After a move, give the focus back to the button used, or to another one of the same card.
    const last = JSON.parse(window.sessionStorage.getItem('local_abcld_focus') || 'null');
    window.sessionStorage.removeItem('local_abcld_focus');
    if (last) {
        const card = root.querySelector(`.abcld-card[data-cardid="${parseInt(last.cardid, 10)}"]`);
        if (card) {
            const buttons = [...card.querySelectorAll('.abcld-move')];
            const button = buttons.find(b => b.dataset.move === last.move && !b.disabled) || buttons.find(b => !b.disabled);
            if (button) {
                button.focus();
            }
        }
    }

    root.addEventListener('click', e => {
        const button = e.target.closest('.abcld-move');
        const move = button && target(root, button);
        if (!move) {
            return;
        }
        window.sessionStorage.setItem('local_abcld_focus',
            JSON.stringify({cardid: move.card.dataset.cardid, move: button.dataset.move}));
        save(courseid, move.card, move.zone, move.position);
    });

    root.addEventListener('dragstart', e => {
        const card = e.target.closest('.abcld-card');
        if (!card) {
            return;
        }
        dragged = card;
        origin = {parent: card.parentNode, next: card.nextElementSibling};
        card.classList.add('abcld-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.cardid);
    });

    root.addEventListener('dragover', e => {
        const zone = getZone(e.target);
        if (!dragged || !zone) {
            return;
        }
        e.preventDefault();
        root.querySelectorAll('.abcld-dragover').forEach(el => el.classList.remove('abcld-dragover'));
        zone.classList.add('abcld-dragover');
        zone.insertBefore(dragged, getCardAfter(zone, e.clientY));
    });

    root.addEventListener('dragend', () => {
        if (dragged) {
            dragged.classList.remove('abcld-dragging');
            // Released outside any column: show the card where it still is.
            if (origin) {
                origin.parent.insertBefore(dragged, origin.next);
            }
        }
        root.querySelectorAll('.abcld-dragover').forEach(el => el.classList.remove('abcld-dragover'));
        dragged = null;
    });

    root.addEventListener('drop', e => {
        const zone = getZone(e.target);
        if (!dragged || !zone) {
            return;
        }
        e.preventDefault();
        origin = null;
        save(courseid, dragged, zone, [...zone.querySelectorAll('.abcld-card')].indexOf(dragged));
    });
};
