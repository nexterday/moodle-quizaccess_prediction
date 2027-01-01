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
        if (!preg_match('/^\d{1,6}(?:\.\d{1,5}|,\d{1,2}|,\d{4,5})?$/', $typed)) {
            return null;
        }
        $value = (float)str_replace(',', '.', $typed);
        if ($value > $this->max() || $this->max() <= 0) {
            return null;
        }
        return $value / $this->max() * 100;
    }

    /**
     * A value for people.
     *
     * @param float $percent
     * @return string for example "72%" or "7.2 out of 10"
     */
    public function format(float $percent): string {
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
        $decimals = $this->type === self::MARKS ? max(1, $this->decimals) : 0;
        // Rounded twice: what was typed as 0.575 comes back from the database as 0.57499999.
        return format_float(round(round($percent * $this->max() / 100, 7), $decimals), $decimals, true, true);
    }
}
