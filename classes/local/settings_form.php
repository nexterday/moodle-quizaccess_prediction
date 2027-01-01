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

use mod_quiz\quiz_attempt;

/**
 * The settings of a quiz in its form, and the same fields for the presets of the site.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_form {
    /**
     * Adds the part for one quiz.
     *
     * @param \MoodleQuickForm $mform
     * @param int $quizid 0 for a new quiz
     */
    public static function add_to_quiz(\MoodleQuickForm $mform, int $quizid): void {
        global $DB, $OUTPUT, $PAGE;
        $row = $quizid ? $DB->get_record('quizaccess_prediction', ['quizid' => $quizid]) : null;
        $current = $row->preset ?? settings::OFF;
        $names = presets::names();
        $own = (bool)get_config('quizaccess_prediction', 'ownsettings');
        if ($own || $current === settings::OWN) {
            $names[settings::OWN] = get_string('presetown', 'quizaccess_prediction');
        }
        // A preset the site has deleted since. The quiz keeps what it had.
        $names += $current === settings::OFF ? [] : [$current => get_string('presetgone', 'quizaccess_prediction')];
        $mform->addElement(
            'select',
            'prediction_preset',
            get_string('pluginname', 'quizaccess_prediction'),
            [settings::OFF => get_string('presetoff', 'quizaccess_prediction')] + $names
        );
        $mform->addHelpButton('prediction_preset', 'preset', 'quizaccess_prediction');
        $default = $quizid ? $current : (string)get_config('quizaccess_prediction', 'defaultpreset');
        $mform->setDefault('prediction_preset', isset($names[$default]) ? $default : settings::OFF);

        if ($quizid && $current !== settings::OFF) {
            $open = $DB->count_records_select(
                'quiz_attempts',
                'quiz = :quiz AND preview = 0 AND state IN (:running, :overdue)',
                ['quiz' => $quizid, 'running' => quiz_attempt::IN_PROGRESS, 'overdue' => quiz_attempt::OVERDUE]
            );
            if ($open) {
                $mform->addElement('static', 'prediction_open', '', get_string('openattempts', 'quizaccess_prediction', $open));
            }
        }
        if (!isset($names[settings::OWN])) {
            return;
        }
        self::add_fields($mform, $row ? settings::from_json($row->config) : settings::presets()[settings::PLAN], true);

        // Whoever goes from a preset to own settings starts with the values of that preset.
        $values = array_map(fn($settings) => $settings->form_values(), presets::all());
        $mform->addElement('html', \html_writer::div('', '', [
            'hidden' => 'hidden',
            'data-region' => 'prediction-presets',
            'data-presets' => json_encode($values),
        ]));
        $PAGE->requires->js_call_amd('quizaccess_prediction/presets', 'init');
    }

    /**
     * Adds the fields for the single settings.
     *
     * @param \MoodleQuickForm $mform
     * @param settings $values
     * @param bool $onlyown show them only when own settings are chosen
     */
    public static function add_fields(\MoodleQuickForm $mform, settings $values, bool $onlyown = false): void {
        $name = fn($key) => get_string($key, 'quizaccess_prediction');
        $parts = [];
        foreach (array_filter(settings::PARTS, settings::is_available(...)) as $part) {
            $parts[] = $mform->createElement('advcheckbox', "prediction_own_$part", '', $name("part$part"));
        }
        $mform->addGroup($parts, 'prediction_own_parts', $name('parts'), '<div class="w-100"></div>', false);
        $mform->addHelpButton('prediction_own_parts', 'parts', 'quizaccess_prediction');
        $mform->addElement('textarea', 'prediction_own_choices', $name('choices'), ['rows' => 6, 'cols' => 50]);
        $mform->setType('prediction_own_choices', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('prediction_own_choices', 'choices', 'quizaccess_prediction');
        $mform->addElement('textarea', 'prediction_own_starters', $name('starters'), ['rows' => 3, 'cols' => 50]);
        $mform->setType('prediction_own_starters', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('prediction_own_starters', 'starters', 'quizaccess_prediction');
        $options = [
            'sharing' => [1 => $name('noteschoice'), 0 => $name('notesprivate')],
            'audience' => [1 => $name('audience1'), 2 => $name('audience2'), 0 => $name('audience0')],
            'mingroup' => array_combine(settings::MINGROUP, settings::MINGROUP),
            'scale' => [
                scale::PERCENT => $name('scalepercent'),
                scale::MARKS => $name('scalemarks'),
                scale::WORDS => $name('scalewords'),
            ],
            'required' => [1 => $name('requiredyes'), 0 => $name('requiredno')],
            'attempts' => ['all' => $name('attemptsall'), 'first' => $name('attemptsfirst'), 'later' => $name('attemptslater')],
        ];
        foreach ($options as $field => $menu) {
            $mform->addElement('select', "prediction_own_$field", $name($field === 'sharing' ? 'notes' : $field), $menu);
        }
        $mform->hideIf('prediction_own_choices', 'prediction_own_prep', 'notchecked');
        $mform->hideIf('prediction_own_starters', 'prediction_own_reflection', 'notchecked');
        $mform->hideIf('prediction_own_sharing', 'prediction_own_reflection', 'notchecked');
        $mform->hideIf('prediction_own_mingroup', 'prediction_own_audience', 'eq', settings::AUDIENCE_SELF);
        foreach ($values->form_values() as $field => $value) {
            $mform->setDefault($field, $value);
        }
        if ($onlyown) {
            foreach (['parts', 'choices', 'starters', ...array_keys($options)] as $field) {
                $mform->hideIf("prediction_own_$field", 'prediction_preset', 'neq', settings::OWN);
            }
        }
    }

    /**
     * Checks the fields of the single settings.
     *
     * @param array $data
     * @return string[] errors by field
     */
    public static function validate(array $data): array {
        $errors = [];
        $on = fn($part) => !empty($data["prediction_own_$part"]);
        if (!array_filter(settings::CORE, $on)) {
            $errors['prediction_own_parts'] = get_string('errornoparts', 'quizaccess_prediction');
        }
        if ($on('prep')) {
            $lines = wording::split($data['prediction_own_choices'] ?? '', PHP_INT_MAX);
            if (!$lines || count($lines) > choices::MAX) {
                $errors['prediction_own_choices'] = get_string('errorchoices', 'quizaccess_prediction', choices::MAX);
            } else if (max(array_map(\core_text::strlen(...), $lines)) > 300) {
                $errors['prediction_own_choices'] = get_string('errorlong', 'quizaccess_prediction', 300);
            }
        }
        $starters = wording::split($data['prediction_own_starters'] ?? '', PHP_INT_MAX);
        if (count($starters) > settings::STARTERS) {
            $errors['prediction_own_starters'] = get_string('errorstarters', 'quizaccess_prediction', settings::STARTERS);
        } else if (max([0, ...array_map(\core_text::strlen(...), $starters)]) > 300) {
            $errors['prediction_own_starters'] = get_string('errorlong', 'quizaccess_prediction', 300);
        }
        return $errors;
    }
}
