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
 * Turns what people type into percent, and percent into what people read.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scale {
    /** @var string Percent of the best possible result. */
    public const PERCENT = 'percent';
    /** @var string Marks, as the quiz shows them. */
    public const MARKS = 'marks';
    /** @var string Five steps in words. */
    public const WORDS = 'words';
    /** @var string[] All scales. */
    public const TYPES = [self::PERCENT, self::MARKS, self::WORDS];
    /** @var int[] What the five words stand for, in percent: the middle of each fifth. */
    private const STEPS = [10, 30, 50, 70, 90];

    /**
     * Creates a scale.
     *
     * @param string $type one of the constants
     * @param float $grade the maximum grade of the quiz
     * @param int $decimals decimal places the quiz shows
     */
    public function __construct(
        /** @var string One of the constants. */
        public readonly string $type,
        /** @var float The maximum grade of the quiz. */
        private readonly float $grade = 100.0,
        /** @var int Decimal places the quiz shows. */
        private readonly int $decimals = 0,
    ) {
    }

    /**
     * The highest value somebody can enter.
     *
     * @return float
     */
    public function max(): float {
        return $this->type === self::MARKS ? $this->grade : 100.0;
    }

    /**
     * How far one step of the ruler goes.
     *
     * The best result must be one of the steps, also for a quiz that is marked out of 7.25.
     *
     * @return float
     */
    public function step(): float {
        if ($this->type !== self::MARKS) {
            return $this->type === self::WORDS ? 20 : 1;
        }
        $step = $this->grade <= 10 ? 0.1 : ($this->grade <= 50 ? 0.5 : 1);
        $steps = $this->grade / $step;
        return abs($steps - round($steps)) < 0.0001 ? $step : $this->grade / 100;
    }

    /**
     * The words of the scale.
     *
     * @return string[] by percent, empty for the other scales
     */
    public function words(): array {
        $words = [];
        foreach ($this->type === self::WORDS ? self::STEPS : [] as $step) {
            // The keys are word10 to word90.
            $words[$step] = get_string("word$step", 'quizaccess_prediction');
        }
        return $words;
    }

    /**
     * Reads a typed number.
     *
     * Decimal point and decimal comma both work. What can be read in two ways, such as "1,000", is refused, and so is
     * everything outside of the scale.
     *
     * @param string $typed
     * @return float|null percent, null if it is no value of this scale
     */
    public function parse(string $typed): ?float {
        $typed = trim(str_replace(["\u{00A0}", '%'], [' ', ''], $typed));
        if (!preg_match('/^\d{1,6}(?:\.\d{1,5}|,\d{1,2}|,\d{4,5})?$/D', $typed)) {
            return null;
        }
        $value = (float)str_replace(',', '.', $typed);
        if ($value > $this->max() || $this->max() <= 0 || ($this->type === self::WORDS && !in_array($value, self::STEPS))) {
            return null;
        }
        return $value / $this->max() * 100;
    }

    /**
     * A value for people.
     *
     * @param float $percent
     * @return string for example "72%", "7.2 out of 10" or "Most of it"
     */
    public function format(float $percent): string {
        if ($this->type === self::WORDS) {
            return $this->words()[self::STEPS[max(0, min(4, (int)floor($percent / 20)))]];
        }
        if ($this->type === self::MARKS) {
            return get_string('outof', 'quizaccess_prediction', (object)[
                'value' => $this->number($percent),
                'max' => format_float($this->grade, $this->decimals, true, true),
            ]);
        }
        return get_string('percentvalue', 'quizaccess_prediction', $this->number($percent));
    }

    /**
     * The bare number, as it goes into a field.
     *
     * @param float $percent
     * @return string
     */
    public function number(float $percent): string {
        // Rounded twice: what was typed as 0.575 comes back from the database as 0.57499999.
        $value = round(round($percent * $this->max() / 100, 7), $this->decimals());
        return format_float($value, $this->decimals(), true, true);
    }

    /**
     * A value with the accuracy people see.
     *
     * @param float $percent
     * @return float in the unit of the scale; for words the number of the step
     */
    public function rounded(float $percent): float {
        if ($this->type === self::WORDS) {
            return max(0, min(4, (int)floor($percent / 20)));
        }
        return round(round($percent * $this->max() / 100, 7), $this->decimals());
    }

    /**
     * A difference in words, for example "6 points" or "1.5 marks".
     *
     * @param float $difference in the unit of the scale
     * @return string
     */
    public function distance(float $difference): string {
        $unit = $this->type === self::MARKS ? 'mark' : 'point';
        return $difference == 1 ? get_string($unit, 'quizaccess_prediction')
            : get_string("{$unit}s", 'quizaccess_prediction', format_float($difference, $this->decimals(), true, true));
    }

    /**
     * Decimal places people see.
     *
     * @return int
     */
    private function decimals(): int {
        return $this->type === self::MARKS ? max(1, $this->decimals) : 0;
    }

    /**
     * What stands on the ruler.
     *
     * @return array[] text and place in percent
     */
    public function marks(): array {
        $marks = [];
        foreach ($this->words() as $step => $word) {
            $marks[] = ['text' => $word, 'at' => $step];
        }
        foreach ($marks ? [] : [0, 25, 50, 75, 100] as $at) {
            $marks[] = ['text' => format_float($at * $this->max() / 100, 2, true, true), 'at' => $at];
        }
        return $marks;
    }
}
