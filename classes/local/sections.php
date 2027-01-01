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
 * The sections of a quiz that carry marks.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sections {
    /**
     * Names of the sections somebody can have an expectation for.
     *
     * @param int $quizid
     * @param \context $context
     * @return string[] HTML by id of the section, empty if the quiz has fewer than two of them
     */
    public static function of_quiz(int $quizid, \context $context): array {
        global $DB;
        $rows = $DB->get_records('quiz_sections', ['quizid' => $quizid], 'firstslot', 'id, heading, firstslot');
        $slots = $DB->get_records_menu('quiz_slots', ['quizid' => $quizid], 'slot', 'slot, maxmark');
        $names = [];
        $ids = array_keys($rows);
        foreach ($ids as $index => $id) {
            $next = isset($ids[$index + 1]) ? $rows[$ids[$index + 1]]->firstslot : PHP_INT_MAX;
            $inside = fn($slot) => $slot >= $rows[$id]->firstslot && $slot < $next;
            if (array_sum(array_filter($slots, $inside, ARRAY_FILTER_USE_KEY)) > 0) {
                $heading = wording::line((string)$rows[$id]->heading, $context);
                $names[$id] = $heading !== '' ? $heading : get_string('sectionnumber', 'quizaccess_prediction', $index + 1);
            }
        }
        return count($names) > 1 ? $names : [];
    }
}
