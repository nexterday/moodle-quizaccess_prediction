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
 * The ruler in the start form: two handles that follow their fields, and the other way round.
 *
 * @module     quizaccess_prediction/ruler
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Reads what stands in a field.
 *
 * @param {String} typed
 * @param {Number} max
 * @returns {Number|null} null if it is empty or not on the scale
 */
const read = (typed, max) => {
    const text = typed.replace('%', '').trim().replace(',', '.');
    const value = Number(text);
    return text === '' || Number.isNaN(value) || value < 0 || value > max ? null : value;
};

/**
 * Starts one handle.
 *
 * The field is what the server reads. A handle that nobody has moved shows that it has no value yet, because a value in
 * the middle would look like a suggestion.
 *
 * @param {HTMLElement} ruler
 * @param {HTMLInputElement} handle
 * @param {String} unset text for a handle without a value
 */
const start = (ruler, handle, unset) => {
    const form = ruler.closest('form');
    const field = form.elements[handle.dataset.for];
    const words = JSON.parse(ruler.dataset.words);
    const max = Number(ruler.dataset.max);

    const show = () => {
        const value = read(field.value, max);
        const text = value === null ? unset
            : words[value] ?? ruler.dataset.pattern.replace('#', field.value.replace('%', '').trim());
        handle.classList.toggle('prediction-unset', value === null);
        handle.setAttribute('aria-valuetext', text);
        if (value !== null) {
            handle.value = value;
        }
    };
    const take = () => {
        // Steps such as 0.1 add up to 7.300000000000001.
        const value = String(Number(Number(handle.value).toFixed(4)));
        field.value = field.tagName === 'SELECT' ? value : value.replace('.', ruler.dataset.decsep);
        field.dispatchEvent(new Event('change', {bubbles: true}));
        show();
    };

    // The whole row moves, so an error of the server stays next to its field.
    ruler.querySelector(`[data-slot="${handle.dataset.for}"]`).append(field.closest('.fitem'));
    handle.addEventListener('input', take);
    // A click exactly on the middle, or Enter on it, chooses it as well. Both change nothing for the browser.
    handle.addEventListener('click', take);
    handle.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            take();
        }
    });
    field.addEventListener('input', show);
    field.addEventListener('change', show);
    show();
};

/**
 * Starts every ruler of the page.
 */
export const init = async() => {
    const rulers = [...document.querySelectorAll('[data-region="prediction-ruler"][hidden]')];
    const unset = await getString('unset', 'quizaccess_prediction');
    rulers.forEach(ruler => {
        const handles = [...ruler.querySelectorAll('input[type="range"]')];
        handles.forEach(handle => start(ruler, handle, unset));
        const skip = ruler.closest('form').elements.prediction_skip;
        if (skip.type !== 'checkbox') {
            // After the quiz it is a button, which sends the form at once.
            ruler.hidden = false;
            return;
        }
        const lock = () => handles.forEach(handle => {
            handle.disabled = skip.checked;
        });
        skip.addEventListener('change', lock);
        lock();
        ruler.hidden = false;
    });
};
