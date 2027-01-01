<?php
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

namespace quizaccess_prediction\local;

/**
 * The ruler: fields and handles to choose a value, or flags to show one.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ruler {
    /**
     * What the template of the ruler with handles needs.
     *
     * @param scale $scale
     * @param string[] $values goal, expected
     * @return array
     */
    public static function for_choosing(scale $scale, array $values): array {
        $words = $scale->type === scale::WORDS;
        $handle = fn($value) => in_array($value, $values, true)
            ? ['name' => $value, 'label' => get_string($value, 'quizaccess_prediction')] : null;
        return [
            'goal' => $handle('goal'),
            'expected' => $handle('expected'),
            'words' => $words,
            'min' => $words ? 10 : 0,
            'max' => $words ? 90 : $scale->max(),
            'step' => $scale->step(),
            'pattern' => $scale->type === scale::MARKS
                ? get_string('outof', 'quizaccess_prediction', ['value' => '#', 'max' => format_float($scale->max(), -1)])
                : get_string('percentvalue', 'quizaccess_prediction', '#'),
            'wordlist' => json_encode((object)$scale->words()),
            'decsep' => get_string('decsep', 'langconfig'),
            'marks' => $scale->marks(),
        ];
    }

    /**
     * Adds the field for a value to a form.
     *
     * @param \MoodleQuickForm $mform
     * @param string $name
     * @param string $label
     * @param scale $scale
     */
    public static function add_field(\MoodleQuickForm $mform, string $name, string $label, scale $scale): void {
        if ($scale->type === scale::WORDS) {
            $mform->addElement('select', $name, $label, ['' => get_string('choosedots')] + $scale->words());
            return;
        }
        $unit = $scale->type === scale::MARKS
            ? get_string('unitmarks', 'quizaccess_prediction', format_float($scale->max(), -1))
            : get_string('unitpercent', 'quizaccess_prediction');
        $attributes = ['size' => 6, 'maxlength' => 12, 'inputmode' => 'decimal', 'autocomplete' => 'off'];
        $mform->addElement('text', $name, "$label $unit", $attributes);
        $mform->setType($name, PARAM_RAW_TRIMMED);
    }

    /**
     * Reads a value somebody has sent.
     *
     * @param array $data
     * @param string $name
     * @param scale $scale
     * @param bool $needed
     * @param string[] $errors gets the error, if there is one
     * @return float|null percent
     */
    public static function read(array $data, string $name, scale $scale, bool $needed, array &$errors): ?float {
        $typed = $data[$name] ?? '';
        // A forged request can send a list here.
        $typed = is_scalar($typed) ? trim((string)$typed) : '';
        if ($typed === '') {
            if ($needed) {
                $errors[$name] = get_string('errorempty', 'quizaccess_prediction');
            }
            return null;
        }
        $value = $scale->parse($typed);
        if ($value === null) {
            $errors[$name] = get_string('errorrange', 'quizaccess_prediction', format_float($scale->max(), -1));
        }
        return $value;
    }

    /**
     * What the template of the ruler without handles needs.
     *
     * @param scale $scale
     * @param array $values percent by name: goal, expected, after, result
     * @return array
     */
    public static function for_showing(scale $scale, array $values): array {
        $flags = [];
        foreach (array_filter($values, fn($value) => $value !== null) as $name => $value) {
            $flags[$name] = ['at' => round($value, 2), 'text' => $scale->format($value)];
        }
        return $flags + ['marks' => $scale->marks(), 'words' => $scale->type === scale::WORDS];
    }
}
