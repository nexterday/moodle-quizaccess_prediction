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
 * What a person has entered in the start form.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class answer {
    /**
     * Creates an answer. Values are in percent of the best possible result.
     *
     * @param float|null $goal what the person aims for
     * @param float|null $expected what the person expects
     * @param string[] $prep keys of the ways to prepare
     * @param float[] $sections what the person expects, by section of the quiz
     * @param bool $skipped the person would rather not say
     */
    public function __construct(
        /** @var float|null What the person aims for. */
        public readonly ?float $goal = null,
        /** @var float|null What the person expects. */
        public readonly ?float $expected = null,
        /** @var string[] Keys of the ways to prepare. */
        public readonly array $prep = [],
        /** @var float[] What the person expects, by section of the quiz. */
        public readonly array $sections = [],
        /** @var bool The person would rather not say. */
        public readonly bool $skipped = false,
    ) {
    }
}
