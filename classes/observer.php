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

use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\second_guess;

/**
 * Reacts to events of Moodle.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Deletes what belonged to the attempts a course reset has removed.
     *
     * @param \core\event\course_reset_ended $event
     */
    public static function course_reset_ended(\core\event\course_reset_ended $event): void {
        entries::delete_orphans_in_course((int)$event->courseid);
    }

    /**
     * Deletes the exemptions of a group that is gone.
     *
     * @param \core\event\group_deleted $event
     */
    public static function group_deleted(\core\event\group_deleted $event): void {
        global $DB;
        $DB->delete_records('quizaccess_prediction_exempt', ['groupid' => $event->objectid]);
    }

    /**
     * Notes that somebody has seen the own result in the review, on the page or in the app.
     *
     * @param \mod_quiz\event\attempt_reviewed $event
     */
    public static function attempt_reviewed(\mod_quiz\event\attempt_reviewed $event): void {
        if ($event->relateduserid == $event->userid) {
            second_guess::note_seen((int)$event->userid, 0, (int)$event->objectid);
        }
    }

    /**
     * Notes that somebody has seen the own results in the gradebook.
     *
     * @param \core\event\grade_report_viewed $event
     */
    public static function grade_report_viewed(\core\event\grade_report_viewed $event): void {
        if ($event->relateduserid == $event->userid) {
            // The overview lists all courses.
            $course = $event->courseid == SITEID ? 0 : (int)$event->courseid;
            second_guess::note_seen((int)$event->userid, $event->component === 'gradereport_user' ? $course : 0);
        }
    }
}
