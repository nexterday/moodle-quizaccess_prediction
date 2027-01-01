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

/**
 * Events the rule listens to.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // A course reset deletes attempts without telling anybody about the single ones.
    [
        'eventname' => '\core\event\course_reset_ended',
        'callback' => '\quizaccess_prediction\observer::course_reset_ended',
    ],
    [
        'eventname' => '\core\event\group_deleted',
        'callback' => '\quizaccess_prediction\observer::group_deleted',
    ],
    // Somebody who has seen the result is not asked for a second guess any more.
    [
        'eventname' => '\mod_quiz\event\attempt_reviewed',
        'callback' => '\quizaccess_prediction\observer::attempt_reviewed',
    ],
    [
        'eventname' => '\gradereport_user\event\grade_report_viewed',
        'callback' => '\quizaccess_prediction\observer::grade_report_viewed',
    ],
    [
        'eventname' => '\gradereport_overview\event\grade_report_viewed',
        'callback' => '\quizaccess_prediction\observer::grade_report_viewed',
    ],
];
