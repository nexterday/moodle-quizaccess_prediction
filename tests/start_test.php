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
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\settings;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the way of an answer from the start form to the attempt.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\entries::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\start_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\answer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction::class)]
final class start_test extends prediction_testcase {
    /** @var string[] A complete answer. */
    private const GUESS = ['prediction_goal' => '90', 'prediction_expected' => '72,5'];

    public function test_answer_belongs_to_the_attempt(): void {
        $attempt = $this->start($this->quiz(), 'mara', self::GUESS);
        $entry = entries::for_attempt($attempt->get_attemptid());
        $this->assertSame([90.0, 72.5, 0], [(float)$entry->goal, (float)$entry->expected, (int)$entry->skipped]);
        $this->assertEquals($this->people['mara']->id, $entry->userid);
    }

    public function test_attempt_prepared_before_the_opening(): void {
        global $DB;
        $now = time();
        set_config('precreateperiod', DAYSECS, 'quiz');
        $quiz = $this->quiz(['timeopen' => $now + HOURSECS, 'precreateattempts' => 1]);
        $this->expectOutputRegex('/Created attempts for 1 quizzes/');
        (new \mod_quiz\task\precreate_attempts())->execute();
        $prepared = $DB->get_record('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $this->people['mara']->id]);
        $this->assertSame(quiz_attempt::NOT_STARTED, $prepared->state);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));

        $DB->set_field('quiz', 'timeopen', $now - 1, ['id' => $quiz->id]);
        $this->assertArrayHasKey('prediction_goal', $this->start($quiz, 'mara'));
        $attempt = $this->start($quiz, 'mara', self::GUESS);
        $this->assertEquals($prepared->id, $attempt->get_attemptid());
        $this->assertNotNull(entries::for_attempt((int)$prepared->id));
        $this->assertSame(1, $DB->count_records('quizaccess_prediction_entry'));
    }

    public function test_refusal_of_another_rule_stores_nothing(): void {
        global $DB;
        $quiz = $this->quiz(['quizpassword' => 'kirchhoff']);
        $errors = $this->start($quiz, 'mara', self::GUESS + ['quizpassword' => 'ohm']);
        $this->assertSame(['quizpassword'], array_keys($errors));
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));
        $this->assertInstanceOf(quiz_attempt::class, $this->start($quiz, 'mara', self::GUESS + ['quizpassword' => 'kirchhoff']));
        $this->assertSame(1, $DB->count_records_select('quizaccess_prediction_entry', 'attemptid > 0'));
    }

    public function test_running_attempt_is_not_asked_again(): void {
        $quiz = $this->quiz();
        $attempt = $this->start($quiz, 'mara', self::GUESS);
        $manager = quiz_settings::create((int)$quiz->id, (int)$this->people['mara']->id)->get_access_manager(time());
        $this->assertFalse($manager->is_preflight_check_required($attempt->get_attemptid()));
        $this->assertTrue($manager->is_preflight_check_required(null));
    }

    public function test_empty_and_wrong_answers(): void {
        $quiz = $this->quiz();
        $this->assertSame(['prediction_goal', 'prediction_expected'], array_keys($this->start($quiz, 'mara')));
        $errors = $this->start($quiz, 'mara', ['prediction_goal' => '101', 'prediction_expected' => 'good']);
        $this->assertStringContainsString('between 0 and 100', $errors['prediction_goal']);
        $this->assertArrayHasKey('prediction_expected', $errors);
        $this->assertArrayHasKey('prediction_goal', $this->start($quiz, 'mara', ['prediction_goal' => ['50']]));
        $attempt = $this->start($quiz, 'mara', ['prediction_skip' => '1']);
        $entry = entries::for_attempt($attempt->get_attemptid());
        $this->assertSame([null, null, 1], [$entry->goal, $entry->expected, (int)$entry->skipped]);
    }

    public function test_teacher_previews_without_an_answer(): void {
        global $DB;
        $quiz = $this->quiz();
        $first = $this->start($quiz, 'vera', self::GUESS);
        $this->assertNotNull(entries::for_attempt($first->get_attemptid()));
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::ABANDONED, ['id' => $first->get_attemptid()]);
        $second = $this->start($quiz, 'vera');
        $this->assertNull(entries::for_attempt($first->get_attemptid()));
        $this->assertSame(1, (int)entries::for_attempt($second->get_attemptid())->skipped);
    }

    public function test_quiz_without_marks_and_rule_off(): void {
        $this->assertInstanceOf(quiz_attempt::class, $this->start($this->quiz(['grade' => 0]), 'mara'));
        $off = $this->quiz(['prediction_preset' => settings::OFF]);
        $this->assertInstanceOf(quiz_attempt::class, $this->start($off, 'mara'));
    }

    public function test_answer_left_over_from_a_failed_start(): void {
        global $DB;
        $quiz = $this->quiz();
        entries::wait((int)$quiz->id, (int)$this->people['mara']->id, new local\answer(50.0, 40.0));
        $DB->set_field('quizaccess_prediction_entry', 'timecreated', time() - DAYSECS);
        $quizobj = quiz_settings::create((int)$quiz->id, (int)$this->people['mara']->id);
        $this->setUser($this->people['mara']);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, false);
        $this->assertNull(entries::for_attempt((int)$attempt->id));
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));
    }

    public function test_second_answer_replaces_the_waiting_one(): void {
        global $DB;
        $quiz = $this->quiz();
        entries::wait((int)$quiz->id, (int)$this->people['mara']->id, new local\answer(50.0, 40.0));
        entries::wait((int)$quiz->id, (int)$this->people['mara']->id, new local\answer(skipped: true));
        $row = $DB->get_record('quizaccess_prediction_entry', [], '*', MUST_EXIST);
        $this->assertSame([null, 1], [$row->goal, (int)$row->skipped]);
    }

    public function test_entry_goes_with_attempt_quiz_and_reset(): void {
        global $DB;
        $quiz = $this->quiz();
        $attempt = $this->start($quiz, 'mara', self::GUESS);
        $this->start($quiz, 'jonas', self::GUESS);
        $this->setAdminUser();
        quiz_delete_attempt($attempt->get_attempt(), $attempt->get_quiz());
        $this->assertNull(entries::for_attempt($attempt->get_attemptid()));
        $this->assertSame(1, $DB->count_records('quizaccess_prediction_entry'));

        $other = $this->quiz();
        $this->start($other, 'mara', self::GUESS);
        $this->setAdminUser();
        quiz_delete_instance($other->id);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry', ['quizid' => $other->id]));
        $this->assertSame(0, $DB->count_records('quizaccess_prediction', ['quizid' => $other->id]));

        reset_course_userdata((object)['id' => $this->course->id, 'courseid' => $this->course->id,
            'reset_quiz_attempts' => 1, 'reset_start_date' => 0, 'reset_end_date' => 0]);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));
        $this->assertSame(1, $DB->count_records('quizaccess_prediction', ['quizid' => $quiz->id]));
    }

    public function test_start_by_web_service(): void {
        $quiz = $this->quiz();
        $this->setUser($this->people['mara']);
        // The app reads the names of the active rules and offers the browser for those it does not know.
        $info = \mod_quiz_external::get_quiz_access_information($quiz->id);
        $this->assertContains('quizaccess_prediction', $info['activerulenames']);
        try {
            \mod_quiz_external::start_attempt($quiz->id);
            $this->fail('Started without an answer.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('I would rather not say', $e->getMessage());
        }
        $data = [['name' => 'prediction_goal', 'value' => '80'], ['name' => 'prediction_expected', 'value' => '60']];
        $result = \mod_quiz_external::start_attempt($quiz->id, $data);
        $this->assertSame(60.0, (float)entries::for_attempt((int)$result['attempt']->id)->expected);
    }
}
