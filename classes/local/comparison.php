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
 * Puts what somebody has entered next to the real result.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class comparison {
    /** @var \stdClass The quiz with the overrides of this person. */
    private readonly \stdClass $quiz;
    /** @var settings What the quiz asks. */
    public readonly settings $settings;
    /** @var scale The scale of the quiz. */
    private readonly scale $scale;
    /** @var float|null The result, if this person may see it now. */
    public readonly ?float $result;

    /**
     * Creates a comparison for the person who took the attempt.
     *
     * @param quiz_attempt $attemptobj an own attempt
     * @param \stdClass $entry
     */
    public function __construct(
        /** @var quiz_attempt The attempt. */
        private readonly quiz_attempt $attemptobj,
        /** @var \stdClass What the person has entered. */
        private readonly \stdClass $entry
    ) {
        $this->quiz = $attemptobj->get_quiz();
        $this->settings = settings::from_json($this->quiz->prediction_config ?? null);
        $this->scale = $this->settings->scale($this->quiz);
        $context = $attemptobj->get_quizobj()->get_context();
        $this->result = results::visible($this->quiz, $attemptobj->get_attempt(), $context);
    }

    /**
     * The difference between what was entered and what came out, in words.
     *
     * Calculated from the rounded figures, so it always fits to what stands next to it.
     *
     * @param scale $scale
     * @param float|null $entered percent
     * @param float|null $result percent
     * @param string $key start of the keys of the sentences: gap or goal
     * @return string empty if one of the two is missing
     */
    public static function sentence(scale $scale, ?float $entered, ?float $result, string $key = 'gap'): string {
        if ($entered === null || $result === null) {
            return '';
        }
        $difference = round($scale->rounded($result) - $scale->rounded($entered), 5);
        $direction = $difference == 0 ? 'same' : ($difference > 0 ? 'above' : 'below');
        if ($scale->type === scale::WORDS) {
            // The keys are gapwordsame, gapwordabove, gapwordbelow, goalwordsame, goalwordabove, goalwordbelow.
            return get_string("{$key}word$direction", 'quizaccess_prediction');
        }
        // The keys are gapsame, gapabove, gapbelow, goalsame, goalabove, goalbelow.
        return get_string("$key$direction", 'quizaccess_prediction', $scale->distance(abs($difference)));
    }

    /**
     * What the template needs.
     *
     * @return array
     */
    public function for_template(): array {
        $value = fn($name) => $this->entry->$name === null ? null : (float)$this->entry->$name;
        [$goal, $expected, $after] = [$value('goal'), $value('expected'), $value('expectedafter')];
        $rows = [];
        foreach (['goal' => $goal, 'expected' => $expected, 'after' => $after, 'result' => $this->result] as $name => $percent) {
            if ($percent !== null) {
                // The keys are legendgoal, legendexpected, legendafter, legendresult.
                $label = get_string("legend$name", 'quizaccess_prediction');
                $rows[] = ['name' => $name, 'label' => $label, 'value' => $this->scale->format($percent)];
            }
        }
        $flags = ['goal' => $goal, 'expected' => $expected, 'after' => $after, 'result' => $this->result];
        $known = $this->settings->choices->labels($this->attemptobj->get_quizobj()->get_context(), true);
        $prep = array_map(fn($key) => ['label' => $known[$key] ?? ''], entries::prep((int)$this->entry->id));
        $sections = $this->sections();
        return [
            'waiting' => $this->result === null,
            'skipped' => !$rows || (count($rows) === 1 && $this->result !== null),
            'headline' => self::sentence($this->scale, $expected ?? $after, $this->result),
            'goalline' => self::sentence($this->scale, $goal, $this->result, 'goal'),
            'hasrows' => (bool)$rows,
            'rows' => $rows,
            'ruler' => ruler::for_showing($this->scale, $flags),
            'hasprep' => (bool)$prep,
            'prep' => $prep,
            'hassections' => (bool)$sections,
            'sections' => $sections,
        ];
    }

    /**
     * The sections somebody had an expectation for.
     *
     * @return array[]
     */
    private function sections(): array {
        $expected = entries::sections((int)$this->entry->id);
        $names = $expected ? sections::of_quiz((int)$this->quiz->id, $this->attemptobj->get_quizobj()->get_context()) : [];
        $scale = $this->settings->section_scale();
        $results = $expected && $this->result !== null ? results::of_sections($this->attemptobj) : [];
        $rows = [];
        foreach (array_intersect_key($names, $expected) as $id => $name) {
            $rows[] = [
                'name' => $name,
                'expected' => $scale->format($expected[$id]),
                'result' => isset($results[$id]) ? $scale->format($results[$id]) : '',
                'sentence' => self::sentence($scale, $expected[$id], $results[$id] ?? null),
            ];
        }
        return $rows;
    }
}
