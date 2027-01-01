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
    /** @var string[]|null Names of the sections, once they were needed. */
    private ?array $sections = null;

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
        global $DB, $USER;
        // Without marks there is nothing to predict.
        $asks = array_filter(settings::CORE, $this->settings->has(...));
        if (!$asks || $this->quiz->grade <= 0 || $this->quiz->sumgrades <= 0) {
            return false;
        }
        $current = $attemptid ? $DB->get_record('quiz_attempts', ['id' => $attemptid], 'id, state') : null;
        if ($current && $current->state !== quiz_attempt::NOT_STARTED) {
            return false;
        }
        if (exemptions::has($this->quiz, (int)$USER->id)) {
            return false;
        }
        // A preview always counts as the first attempt, so staff see the form whatever is set here.
        if ($this->settings->attempts === 'all' || $this->quizobj->is_preview_user()) {
            return true;
        }
        $earlier = $DB->record_exists_select(
            'quiz_attempts',
            'quiz = :quiz AND userid = :userid AND preview = 0 AND state <> :prepared',
            ['quiz' => $this->quiz->id, 'userid' => $USER->id, 'prepared' => quiz_attempt::NOT_STARTED]
        );
        return $earlier === ($this->settings->attempts === 'later');
    }

    /**
     * Who may use the answers, as the form says.
     *
     * @return int
     */
    public function audience(): int {
        return $this->settings->audience;
    }

    /**
     * The values on the ruler that this quiz asks for.
     *
     * @return string[]
     */
    private function values(): array {
        return array_values(array_filter(['goal', 'expected'], $this->settings->has(...)));
    }

    /**
     * The sections this quiz asks for.
     *
     * @return string[] names by id
     */
    private function sections(): array {
        return $this->sections ??= $this->settings->has('sections')
            ? sections::of_quiz((int)$this->quiz->id, $this->quizobj->get_context()) : [];
    }

    /**
     * The ways to prepare this quiz asks for.
     *
     * @return string[] labels by key
     */
    private function choices(): array {
        return $this->settings->has('prep') ? $this->settings->choices->labels($this->quizobj->get_context()) : [];
    }

    /**
     * Adds the fields.
     *
     * Everything works without JavaScript. The ruler is drawn hidden and shows itself once its script has started.
     *
     * @param \MoodleQuickForm $mform
     */
    public function add_fields(\MoodleQuickForm $mform): void {
        global $OUTPUT, $PAGE;
        $mform->addElement('header', 'prediction_header', get_string('startheading', 'quizaccess_prediction'));
        $mform->addElement('html', $OUTPUT->render_from_template('quizaccess_prediction/start', $this->for_template()));
        foreach ($this->values() as $value) {
            $label = get_string($value, 'quizaccess_prediction');
            ruler::add_field($mform, "prediction_$value", $label, $this->settings->scale($this->quiz));
        }
        $ticks = [];
        foreach ($this->choices() as $key => $label) {
            $ticks[] = $mform->createElement('checkbox', "prediction_prep_$key", '', $label);
        }
        if ($ticks) {
            $label = get_string('prepquestion', 'quizaccess_prediction');
            $mform->addGroup($ticks, 'prediction_prep', $label, '<div class="w-100"></div>', false);
        }
        if ($this->sections()) {
            $mform->addElement('static', 'prediction_sections', '', get_string('sectionquestion', 'quizaccess_prediction'));
            foreach ($this->sections() as $id => $name) {
                ruler::add_field($mform, "prediction_section_$id", $name, $this->settings->section_scale());
            }
        }
        $mform->addElement('checkbox', 'prediction_skip', '', get_string('skip', 'quizaccess_prediction'));
        foreach (['goal', 'expected', 'prep', ...array_map(fn($id) => "section_$id", array_keys($this->sections()))] as $name) {
            if ($mform->elementExists("prediction_$name")) {
                $mform->disabledIf("prediction_$name", 'prediction_skip', 'checked');
            }
        }
        $PAGE->requires->js_call_amd('quizaccess_prediction/ruler', 'init');
    }

    /**
     * What the template needs.
     *
     * @return array
     */
    private function for_template(): array {
        global $USER;
        $notes = array_map(fn($note) => [
            'text' => nl2br(s($note->note)),
            'quiz' => html_entity_decode(wording::line($note->name, $this->quizobj->get_context()), ENT_QUOTES),
            'date' => userdate($note->timemodified, get_string('strftimedate', 'langconfig')),
        ], notes::before_quiz((int)$this->quiz->id, (int)$USER->id));
        return [
            // The keys are startintro0, startintro1, startintro2.
            'intro' => get_string("startintro{$this->settings->audience}", 'quizaccess_prediction'),
            'optional' => !$this->settings->required,
            'hasnotes' => (bool)$notes,
            'notes' => $notes,
            'ruler' => $this->values() ? ruler::for_choosing($this->settings->scale($this->quiz), $this->values()) : false,
        ];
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
        $errors = [];
        $values = [];
        $needed = $this->settings->required && !$this->quizobj->is_preview_user();
        foreach ($this->values() as $value) {
            $values[$value] = ruler::read($data, "prediction_$value", $this->settings->scale($this->quiz), $needed, $errors);
        }
        $sections = [];
        foreach (array_keys($this->sections()) as $id) {
            $sections[$id] = ruler::read($data, "prediction_section_$id", $this->settings->section_scale(), false, $errors);
        }
        $sections = array_filter($sections, fn($value) => $value !== null);
        $prep = array_values(array_filter(array_keys($this->choices()), fn($key) => !empty($data["prediction_prep_$key"])));
        // The ticks are needed only where they are the one thing the quiz asks for.
        if ($needed && !$values && !$prep) {
            $errors['prediction_prep'] = get_string('errornoprep', 'quizaccess_prediction');
        }
        if ($errors) {
            return [null, $errors];
        }
        $given = array_filter($values, fn($value) => $value !== null);
        $empty = !$given && !$prep && !$sections;
        return [new answer($values['goal'] ?? null, $values['expected'] ?? null, $prep, $sections, $empty), []];
    }
}
