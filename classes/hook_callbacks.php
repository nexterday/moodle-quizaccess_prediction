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

namespace quizaccess_prediction;

use mod_quiz\hook\attempt_state_changed;
use mod_quiz\quiz_attempt;
use quizaccess_prediction\local\entries;

/**
 * Reacts to hooks of Moodle.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Ties the waiting entry to the attempt that has just started, and forgets it when the attempt is deleted.
     *
     * Runs inside of the transaction that starts the attempt, so it does no more than that.
     *
     * @param attempt_state_changed $hook
     */
    public static function attempt_state_changed(attempt_state_changed $hook): void {
        $before = $hook->get_original_attempt();
        $after = $hook->get_updated_attempt();
        if (!$after) {
            entries::delete_for_attempt((int)$before->id);
            return;
        }
        // Attempts prepared before the opening exist already. They start when they leave the state "not started".
        $starts = !$before || $before->state === quiz_attempt::NOT_STARTED;
        if ($starts && $after->state === quiz_attempt::IN_PROGRESS) {
            entries::bind($after);
        }
    }
}
