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
 * The figures of a class: rounded averages and rough shares, never anything exact.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class figures {
    /** @var int Averages are rounded to this many percent. */
    private const STEP = 5;
    /** @var int A result this close to the guess counts as met. */
    private const CLOSE = 10;
    /** @var settings What the quiz asks. */
    private readonly settings $settings;
    /** @var scale The scale of the quiz. */
    private readonly scale $scale;

    /**
     * Creates the figures.
     *
     * @param \stdClass $quiz
     * @param \context_module $context
     * @param people $people
     * @param \stdClass[] $rows the people that count, see the class of that name
     */
    public function __construct(
        /** @var \stdClass The quiz. */
        private readonly \stdClass $quiz,
        /** @var \context_module Context of the quiz. */
        private readonly \context_module $context,
        /** @var people Knows how many are too few. */
        private readonly people $people,
        /** @var \stdClass[] Rows of the people that count. */
        private readonly array $rows
    ) {
        $this->settings = settings::from_json($quiz->prediction_config ?? null);
        $this->scale = $this->settings->scale($quiz);
    }

    /**
     * What the template needs.
     *
     * @return array
     */
    public function for_template(): array {
        $number = count($this->rows);
        $averages = [];
        $columns = ['goal' => 'goal', 'expected' => 'expected', 'after' => 'expectedafter', 'result' => 'result'];
        foreach ($columns as $name => $column) {
            $averages[$name] = $this->average(array_column($this->rows, $column));
        }
        $legend = [];
        foreach (array_filter($averages, fn($value) => $value !== null) as $name => $value) {
            // The keys are averagegoal, averageexpected, averageafter, averageresult.
            $label = get_string("average$name", 'quizaccess_prediction');
            $legend[] = ['name' => $name, 'label' => $label, 'value' => $this->scale->format($value)];
        }
        // Below twice the smallest number, one of two parts is always too small.
        $detailed = $number >= 2 * $this->people->min;
        [$gaps, $prep] = $detailed ? [$this->gaps(), $this->prep()] : [[], []];
        $sections = $this->sections();
        return [
            'number' => $number,
            'ruler' => ruler::for_showing($this->scale, $averages),
            'rows' => $legend,
            'needed' => $detailed ? 0 : 2 * $this->people->min,
            'hasgaps' => (bool)$gaps,
            'gaps' => $gaps,
            'hasprep' => (bool)$prep,
            'prep' => $prep,
            'hassections' => (bool)$sections,
            'sections' => $sections,
        ];
    }

    /**
     * A rounded average.
     *
     * @param array $values percent, null where somebody gave none
     * @return float|null null if it would be made of too few, or tell something about the few without a value
     */
    private function average(array $values): ?float {
        $given = array_filter($values, fn($value) => $value !== null);
        if (!$given || $this->people->is_few(count($given)) || $this->people->is_few(count($values) - count($given))) {
            return null;
        }
        return round(array_sum($given) / count($given) / self::STEP) * self::STEP;
    }

    /**
     * A share in words.
     *
     * @param int $part
     * @param int $all
     * @return string
     */
    private function share(int $part, int $all): string {
        if ($part < $this->people->min) {
            return get_string('sharefew', 'quizaccess_prediction');
        }
        if ($all - $part < $this->people->min) {
            return get_string('sharemost', 'quizaccess_prediction');
        }
        return get_string('shareabout', 'quizaccess_prediction', max(1, min(9, (int)round($part / $all * 10))));
    }

    /**
     * How well the class has judged itself.
     *
     * @return array[]
     */
    private function gaps(): array {
        $guesses = array_filter($this->rows, fn($row) => $row->expected !== null);
        if (count($guesses) < 2 * $this->people->min || $this->people->is_few(count($this->rows) - count($guesses))) {
            return [];
        }
        $counts = ['below' => 0, 'close' => 0, 'above' => 0];
        foreach ($guesses as $row) {
            $gap = $row->result - $row->expected;
            $counts[abs($gap) <= self::CLOSE ? 'close' : ($gap > 0 ? 'above' : 'below')]++;
        }
        $rows = [];
        foreach ($counts as $name => $count) {
            // The keys are classbelow, classclose, classabove.
            $label = get_string("class$name", 'quizaccess_prediction', self::CLOSE);
            $rows[] = ['label' => $label, 'share' => $this->share($count, count($guesses))];
        }
        return $rows;
    }

    /**
     * How the class has prepared, and the results with and without each way.
     *
     * @return array[]
     */
    private function prep(): array {
        global $DB;
        if (!$this->settings->has('prep')) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_column($this->rows, 'id'));
        $ticks = [];
        foreach ($DB->get_records_select('quizaccess_prediction_prep', "entryid $in", $params) as $tick) {
            $ticks[$tick->choice][$tick->entryid] = true;
        }
        $rows = [];
        foreach ($this->settings->choices->labels($this->context) as $key => $label) {
            $with = array_filter($this->rows, fn($row) => isset($ticks[$key][$row->id]));
            $without = array_diff_key($this->rows, $with);
            $averages = [$this->average(array_column($with, 'result')), $this->average(array_column($without, 'result'))];
            $known = !in_array(null, $averages, true);
            $rows[] = [
                'label' => $label,
                'share' => $this->share(count($with), count($this->rows)),
                'results' => $known ? get_string('prepresults', 'quizaccess_prediction', [
                    'with' => $this->scale->format($averages[0]),
                    'without' => $this->scale->format($averages[1]),
                ]) : '',
            ];
        }
        return $rows;
    }

    /**
     * Guess and result for each section.
     *
     * @return array[]
     */
    private function sections(): array {
        global $DB;
        $names = $this->settings->has('sections') ? sections::of_quiz((int)$this->quiz->id, $this->context) : [];
        if (!$names) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_column($this->rows, 'id'));
        $expected = [];
        foreach ($DB->get_records_select('quizaccess_prediction_section', "entryid $in", $params) as $row) {
            $expected[$row->sectionid][$row->entryid] = (float)$row->expected;
        }
        $results = results::of_sections_in_class((int)$this->quiz->id, array_column($this->rows, 'uniqueid'));
        $scale = $this->settings->section_scale();
        $rows = [];
        foreach ($names as $id => $name) {
            $guess = $this->average(array_map(fn($row) => $expected[$id][$row->id] ?? null, $this->rows));
            $result = $this->average(array_map(fn($row) => $results[$id][$row->uniqueid] ?? null, $this->rows));
            if ($guess !== null && $result !== null) {
                $rows[] = ['name' => $name, 'expected' => $scale->format($guess), 'result' => $scale->format($result)];
            }
        }
        return $rows;
    }
}
