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
 * Prepares texts that staff have typed for the page.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wording {
    /**
     * One line of text, filtered and safe for HTML.
     *
     * Goes through the filters, so a text can hold two languages. A lonely "<", as in "p<0.05", is kept: cleaning
     * would take it for a tag and cut off the rest.
     *
     * @param string $text
     * @param \context $context
     * @return string HTML
     */
    public static function line(string $text, \context $context): string {
        return format_string(preg_replace('~<(?![a-zA-Z/!])~', '&lt;', $text), true, ['context' => $context]);
    }

    /**
     * Splits a text field into its lines.
     *
     * @param string $text
     * @param int $max how many characters of a line are kept
     * @return string[] without empty and repeated ones
     */
    public static function split(string $text, int $max = 300): array {
        $lines = array_map(fn($line) => \core_text::substr(trim($line), 0, $max), preg_split('/\R/u', $text) ?: []);
        return array_values(array_unique(array_filter($lines, fn($line) => $line !== '')));
    }
}
