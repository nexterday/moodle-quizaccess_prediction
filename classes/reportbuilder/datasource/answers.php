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

namespace quizaccess_prediction\reportbuilder\datasource;

use core_course\reportbuilder\local\entities\course_category;
use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\helpers\database;
use mod_quiz\quiz_attempt;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\reportbuilder\local\entities\answer;

/**
 * Source for own reports over many quizzes, without names.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class answers extends datasource {
    #[\Override]
    public static function get_name(): string {
        return get_string('sourceanswers', 'quizaccess_prediction');
    }

    #[\Override]
    protected function initialise(): void {
        global $DB;
        $answer = new answer();
        $alias = $answer->get_table_alias('quizaccess_prediction_entry');
        $this->set_main_table('quizaccess_prediction_entry', $alias);
        $this->add_entity($answer);

        // The same rule as in the class view: one answer for each person, and only full steps of the smallest number.
        // Attempts that wait for their marks count too. Else they would push in later and show who is behind a row.
        [$audience, $finished, $submitted] = array_map(fn() => database::generate_param_name(), range(1, 3));
        $over = $DB->sql_modulo('counted.total', 'counted.mingroup');
        $this->add_base_condition_sql(
            "$alias.id IN (
                SELECT counted.id
                  FROM (SELECT first.id, p.mingroup,
                               ROW_NUMBER() OVER (PARTITION BY first.quizid ORDER BY first.timefinish, first.id) AS place,
                               COUNT(first.id) OVER (PARTITION BY first.quizid) AS total
                          FROM (SELECT e.id, e.quizid, qa.timefinish,
                                       ROW_NUMBER() OVER (PARTITION BY e.quizid, e.userid ORDER BY qa.timefinish, qa.id) AS turn
                                  FROM {quizaccess_prediction_entry} e
                                  JOIN {quiz_attempts} qa ON qa.id = e.attemptid
                                 WHERE e.audience >= :$audience AND e.skipped = 0 AND qa.preview = 0
                                       AND qa.state IN (:$finished, :$submitted)) first
                          JOIN {quizaccess_prediction} p ON p.quizid = first.quizid
                         WHERE first.turn = 1) counted
                 WHERE counted.place <= counted.total - $over)",
            [$audience => settings::AUDIENCE_EXPORT, $finished => quiz_attempt::FINISHED,
                $submitted => quiz_attempt::SUBMITTED]
        );

        $quiz = database::generate_alias();
        $course = new course();
        $coursealias = $course->get_table_alias('course');
        $joins = ["JOIN {quiz} $quiz ON $quiz.id = $alias.quizid", "JOIN {course} $coursealias ON $coursealias.id = $quiz.course"];
        $this->add_entity($course->add_joins($joins));
        $category = new course_category();
        $categoryalias = $category->get_table_alias('course_categories');
        $joins[] = "JOIN {course_categories} $categoryalias ON $categoryalias.id = $coursealias.category";
        $this->add_entity($category->add_joins($joins));
        $this->add_all_from_entities();
    }

    #[\Override]
    public function get_default_columns(): array {
        return ['course:fullname', 'answer:goal', 'answer:expected', 'answer:expectedafter'];
    }

    #[\Override]
    public function get_default_filters(): array {
        return ['course:fullname'];
    }

    #[\Override]
    public function get_default_conditions(): array {
        return ['course:fullname'];
    }
}
