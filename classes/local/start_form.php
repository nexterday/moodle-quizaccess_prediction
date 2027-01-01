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
use mod_quiz\quiz_settings;

/**
 * The part of the start form that belongs to this rule.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class start_form {
    /** @var settings What this quiz asks. */
    private readonly settings $settings;
    /** @var \stdClass The row of the quiz, with the overrides of this person. */
    private readonly \stdClass $quiz;

    /**
     * Creates the form part.
     *
     * @param quiz_settings $quizobj
     */
    public function __construct(
        /** @var quiz_settings The quiz. */
        private readonly quiz_settings $quizobj
    ) {
        $this->quiz = $quizobj->get_quiz();
        $this->settings = settings::from_json($this->quiz->prediction_config ?? null);
    }

    /**
     * Whether this person has to see the form now.
     *
     * Somebody who continues an attempt is never asked again. An attempt that was prepared before the opening has not
     * begun, although it exists already.
     *
     * @param int|null $attemptid the current attempt, if there is one
     * @return bool
     */
    public function is_due(?int $attemptid): bool {
        global $DB;
        if (!$this->fields()) {
            return false;
        }
        return !$attemptid
            || $DB->get_field('quiz_attempts', 'state', ['id' => $attemptid]) === quiz_attempt::NOT_STARTED;
    }

    /**
     * The values this quiz asks for.
     *
     * @return string[]
     */
    private function fields(): array {
        // Without marks there is nothing to predict.
        if ($this->quiz->grade <= 0 || $this->quiz->sumgrades <= 0) {
            return [];
        }
        return array_values(array_filter(['goal', 'expected'], fn($part) => $this->settings->has($part)));
    }

    /**
     * The scale of this quiz.
     *
     * @return scale
     */
    private function scale(): scale {
        return new scale($this->settings->scale, (float)$this->quiz->grade, (int)$this->quiz->decimalpoints);
    }

    /**
     * Adds the fields.
     *
     * @param \MoodleQuickForm $mform
     */
    public function add_fields(\MoodleQuickForm $mform): void {
        $mform->addElement('header', 'prediction_header', get_string('startheading', 'quizaccess_prediction'));
        $unit = $this->settings->scale === scale::MARKS
            ? get_string('unitmarks', 'quizaccess_prediction', format_float($this->scale()->max(), -1))
            : get_string('unitpercent', 'quizaccess_prediction');
        foreach ($this->fields() as $field) {
            $label = get_string($field, 'quizaccess_prediction') . ' ' . $unit;
            $attributes = ['size' => 6, 'inputmode' => 'decimal', 'autocomplete' => 'off'];
            $mform->addElement('text', "prediction_$field", $label, $attributes);
            $mform->setType("prediction_$field", PARAM_RAW_TRIMMED);
        }
        $mform->addElement('checkbox', 'prediction_skip', '', get_string('skip', 'quizaccess_prediction'));
    }

    /**
     * Reads what was sent, from the form or from a web service.
     *
     * @param array $data
     * @return array the answer, null if something has to be corrected, and the errors by field
     */
    public function read(array $data): array {
        if (!empty($data['prediction_skip'])) {
            return [new answer(skipped: true), []];
        }
        $values = [];
        $errors = [];
        foreach ($this->fields() as $field) {
            $typed = $data["prediction_$field"] ?? '';
            // A forged request can send a list here.
            $typed = is_scalar($typed) ? trim((string)$typed) : '';
            $values[$field] = $typed === '' ? null : $this->scale()->parse($typed);
            if ($typed === '' && $this->settings->required && !$this->quizobj->is_preview_user()) {
                $errors["prediction_$field"] = get_string('errorempty', 'quizaccess_prediction');
            } else if ($typed !== '' && $values[$field] === null) {
                $errors["prediction_$field"] =
                    get_string('errorrange', 'quizaccess_prediction', format_float($this->scale()->max(), -1));
            }
        }
        if ($errors) {
            return [null, $errors];
        }
        $empty = !array_filter($values, fn($value) => $value !== null);
        return [new answer($values['goal'] ?? null, $values['expected'] ?? null, $empty), []];
    }
}
