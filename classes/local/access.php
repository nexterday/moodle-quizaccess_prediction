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
 * The one place that decides who can open which page.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * What was entered for an own attempt. Everybody else is refused, staff as well. The login comes before.
     *
     * @param quiz_attempt $attemptobj
     * @return \stdClass the entry
     */
    public static function own_entry(quiz_attempt $attemptobj): \stdClass {
        global $USER;
        $context = $attemptobj->get_quizobj()->get_context();
        $takes = has_any_capability(['mod/quiz:attempt', 'mod/quiz:reviewmyattempts', 'mod/quiz:preview'], $context);
        $own = (int)$attemptobj->get_userid() === (int)$USER->id && $takes;
        $entry = $own ? entries::for_attempt((int)$attemptobj->get_attemptid()) : null;
        // The same answer for a foreign attempt and for one without an entry.
        if (!$entry) {
            throw new \moodle_exception('errornoentry', 'quizaccess_prediction', $attemptobj->view_url());
        }
        return $entry;
    }
}
