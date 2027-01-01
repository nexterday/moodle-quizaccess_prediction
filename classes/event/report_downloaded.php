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

namespace quizaccess_prediction\event;

/**
 * Somebody has saved the answers without names.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_downloaded extends report_viewed {
    #[\Override]
    public static function get_name() {
        return get_string('eventreportdownloaded', 'quizaccess_prediction');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' has downloaded the grade predictions without names of the quiz with " .
            "course module id '$this->contextinstanceid'.";
    }
}
