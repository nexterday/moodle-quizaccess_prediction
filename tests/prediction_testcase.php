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

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_prediction\local\settings;

/**
 * Shared start of the unit tests: a course in electronics with one quiz and named people.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class prediction_testcase extends \advanced_testcase {
    /** @var \stdClass The course. */
    protected \stdClass $course;
    /** @var \stdClass[] People by short name. */
    protected array $people = [];

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Circuits A & B']);
        foreach (['mara' => 'student', 'jonas' => 'student', 'vera' => 'editingteacher'] as $name => $role) {
            $this->people[$name] = $this->person($name, $role);
        }
    }

    /**
     * Enrols somebody.
     *
     * @param string $name
     * @param string $role
     * @return \stdClass
     */
    protected function person(string $name, string $role = 'student'): \stdClass {
        return $this->getDataGenerator()->create_and_enrol(
            $this->course,
            $role,
            ['username' => $name, 'firstname' => ucfirst($name), 'lastname' => 'Test' . $name]
        );
    }

    /**
     * Creates a quiz with two true/false questions worth one mark each and a maximum grade of 20.
     *
     * @param array $options
     * @return \stdClass
     */
    protected function quiz(array $options = []): \stdClass {
        $quiz = $this->getDataGenerator()->create_module('quiz', $options + [
            'course' => $this->course->id, 'name' => 'Filters & resonance', 'grade' => 20, 'sumgrades' => 2,
            'prediction_preset' => settings::PLAN,
        ]);
        $questions = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        foreach ([1, 2] as $page) {
            $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
            quiz_add_quiz_question($question->id, $quiz, $page, 1);
        }
        quiz_settings::create((int)$quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        return $quiz;
    }

    /**
     * Does what startattempt.php does after the button was pressed.
     *
     * @param \stdClass $quiz
     * @param string $name who starts
     * @param array $fields what was sent
     * @return quiz_attempt|array the attempt, or the errors of the form
     */
    protected function start(\stdClass $quiz, string $name, array $fields = []): quiz_attempt|array {
        $this->setUser($this->people[$name]);
        $quizobj = quiz_settings::create((int)$quiz->id, (int)$this->people[$name]->id);
        $manager = $quizobj->get_access_manager(time());
        [$current, $number, $last] = quiz_validate_new_attempt($quizobj, $manager, false, -1, false);
        if ($manager->is_preflight_check_required($current)) {
            $errors = $manager->validate_preflight_check($fields, [], $current);
            if ($errors) {
                return $errors;
            }
            $manager->notify_preflight_check_passed($current);
        }
        return quiz_attempt::create((int)quiz_prepare_and_start_new_attempt($quizobj, $number, $last)->id);
    }

    /**
     * Answers the questions and hands in.
     *
     * @param quiz_attempt $attempt
     * @param bool[] $right which questions are answered correctly, by slot
     */
    protected function finish(quiz_attempt $attempt, array $right = [1 => true, 2 => false]): void {
        $attempt->process_submitted_actions(time(), false, array_map(fn($ok) => ['answer' => (int)$ok], $right));
        $attempt = quiz_attempt::create($attempt->get_attemptid());
        // The two steps exist since Moodle 5.0 and replace process_finish().
        $attempt->process_submit(time(), false);
        $attempt->process_grade_submission(time());
    }
}
