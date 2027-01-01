// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Beginnings of sentences that go into the note with one click.
 *
 * @module     quizaccess_prediction/note
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Starts the buttons.
 */
export const init = () => {
    const group = document.querySelector('[data-region="prediction-starters"]');
    const field = group?.closest('form').elements.note;
    if (!field) {
        return;
    }
    group.hidden = false;
    group.addEventListener('click', event => {
        const button = event.target.closest('[data-action="prediction-starter"]');
        if (!button) {
            return;
        }
        const before = field.value.trimEnd();
        const text = (before ? before + '\n' : '') + button.textContent.trim() + ' ';
        field.focus();
        if (text.length <= field.maxLength) {
            field.value = text;
            field.setSelectionRange(text.length, text.length);
            field.dispatchEvent(new Event('change', {bubbles: true}));
        }
    });
};
