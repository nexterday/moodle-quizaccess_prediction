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
 * Settings of a quiz: own settings start with the values of the preset that was chosen before.
 *
 * @module     quizaccess_prediction/presets
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Starts the menu.
 */
export const init = () => {
    const store = document.querySelector('[data-region="prediction-presets"]');
    const menu = store?.closest('form').elements.prediction_preset;
    if (!menu) {
        return;
    }
    const presets = JSON.parse(store.dataset.presets);
    let before = menu.value;
    menu.addEventListener('change', () => {
        const values = menu.value === 'own' ? presets[before] : null;
        before = menu.value;
        Object.entries(values ?? {}).forEach(([name, value]) => {
            // A checkbox of Moodle comes with a hidden field of the same name.
            const field = menu.form.querySelector(`[name="${name}"]:not([type="hidden"])`);
            if (!field) {
                return;
            }
            if (field.type === 'checkbox') {
                field.checked = Boolean(value);
            } else {
                field.value = value;
            }
            field.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });
};
