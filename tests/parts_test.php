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
use quizaccess_prediction\local\sections;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests each part of the start form by itself.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\start_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\sections::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\entries::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\scale::class)]
final class parts_test extends prediction_testcase {
    /**
     * A quiz with own settings.
     *
     * @param array $own without the prefix
     * @return \stdClass
     */
    private function own(array $own): \stdClass {
        $data = ['prediction_preset' => 'own'];
        foreach ($own + ['goal' => 0, 'expected' => 0, 'prep' => 0, 'sections' => 0] as $name => $value) {
            $data["prediction_own_$name"] = $value;
        }
        return $this->quiz($data);
    }

    public function test_preparation_only(): void {
        $quiz = $this->own(['prep' => 1, 'choices' => "Lab protocol\nSolved exercises"]);
        $this->assertSame(['prediction_prep'], array_keys($this->start($quiz, 'mara')));
        // A choice that is not on offer is ignored.
        $this->assertIsArray($this->start($quiz, 'mara', ['prediction_prep_d1' => 1]));
        $attempt = $this->start($quiz, 'mara', ['prediction_prep_c1' => 1, 'prediction_prep_d2' => 1]);
        $entry = entries::for_attempt($attempt->get_attemptid());
        $this->assertSame(['c1', 'd2'], entries::prep((int)$entry->id));
        $this->assertSame(0, (int)$entry->skipped);
    }

    public function test_sections(): void {
        global $DB;
        $quiz = $this->own(['expected' => 1, 'sections' => 1]);
        $context = \context_module::instance($quiz->cmid);
        $this->assertSame([], sections::of_quiz((int)$quiz->id, $context));
        $second = $DB->insert_record('quiz_sections', ['quizid' => $quiz->id, 'firstslot' => 2, 'heading' => 'Gain & <b>phase</b>',
            'shufflequestions' => 0]);
        $names = sections::of_quiz((int)$quiz->id, $context);
        $this->assertSame(['Part 1', 'Gain &amp; phase'], array_values($names));
        $errors = $this->start($quiz, 'mara', ['prediction_expected' => '50', "prediction_section_$second" => '120']);
        $this->assertSame(["prediction_section_$second"], array_keys($errors));
        $attempt = $this->start($quiz, 'mara', ['prediction_expected' => '50', "prediction_section_$second" => '30',
            'prediction_section_99999' => '10']);
        $entry = entries::for_attempt($attempt->get_attemptid());
        $this->assertSame([$second => 30.0], entries::sections((int)$entry->id));
        entries::delete_for_attempt($attempt->get_attemptid());
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_section'));
        // A section without marks is nothing to guess.
        $DB->set_field('quiz_slots', 'maxmark', 0, ['quizid' => $quiz->id, 'slot' => 2]);
        $this->assertSame([], sections::of_quiz((int)$quiz->id, $context));
    }

    public function test_answer_can_be_left_empty(): void {
        $quiz = $this->own(['goal' => 1, 'expected' => 1, 'required' => 0]);
        $entry = entries::for_attempt($this->start($quiz, 'mara')->get_attemptid());
        $this->assertSame(1, (int)$entry->skipped);
        $entry = entries::for_attempt($this->start($quiz, 'jonas', ['prediction_goal' => '0'])->get_attemptid());
        $this->assertSame([0.0, null, 0], [(float)$entry->goal, $entry->expected, (int)$entry->skipped]);
    }

    public function test_marks_and_words(): void {
        $quiz = $this->own(['expected' => 1, 'scale' => 'marks']);
        $this->assertIsArray($this->start($quiz, 'mara', ['prediction_expected' => '20.5']));
        $entry = entries::for_attempt($this->start($quiz, 'mara', ['prediction_expected' => '15'])->get_attemptid());
        $this->assertSame(75.0, (float)$entry->expected);
        $quiz = $this->own(['expected' => 1, 'scale' => 'words']);
        $this->assertIsArray($this->start($quiz, 'mara', ['prediction_expected' => '75']));
        $entry = entries::for_attempt($this->start($quiz, 'mara', ['prediction_expected' => '70'])->get_attemptid());
        $this->assertSame(70.0, (float)$entry->expected);
    }

    /**
     * In which attempts somebody is asked.
     *
     * @return array
     */
    public static function attempts_provider(): array {
        return ['all' => ['all', true, true], 'first' => ['first', true, false], 'later' => ['later', false, true]];
    }

    /**
     * Asks only in the attempts the teacher has chosen.
     *
     * @param string $when
     * @param bool $first
     * @param bool $second
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('attempts_provider')]
    public function test_chosen_attempts(string $when, bool $first, bool $second): void {
        $quiz = $this->own(['expected' => 1, 'attempts' => $when]);
        $asked = function () use ($quiz) {
            $this->setUser($this->people['mara']);
            return quiz_settings::create((int)$quiz->id, (int)$this->people['mara']->id)->get_access_manager(time())
                ->is_preflight_check_required(null);
        };
        $this->assertSame($first, $asked());
        $attempt = $this->start($quiz, 'mara', ['prediction_expected' => '50']);
        $this->assertInstanceOf(quiz_attempt::class, $attempt);
        $this->finish($attempt);
        $this->assertSame($second, $asked());
        $this->setUser($this->people['vera']);
        $staff = quiz_settings::create((int)$quiz->id, (int)$this->people['vera']->id)->get_access_manager(time());
        $this->assertTrue($staff->is_preflight_check_required(null));
    }

    public function test_form_shows_what_is_asked(): void {
        global $PAGE;
        $quiz = $this->own(['goal' => 1, 'prep' => 1, 'choices' => "p<0.05 & more\n<script>alert(1)</script>"]);
        $PAGE->set_url('/mod/quiz/view.php', ['id' => $quiz->cmid]);
        $this->setUser($this->people['mara']);
        $quizobj = quiz_settings::create((int)$quiz->id, (int)$this->people['mara']->id);
        $html = $quizobj->get_access_manager(time())->get_preflight_check_form($PAGE->url, null)->render();
        $this->assertStringContainsString('name="prediction_goal"', $html);
        $this->assertStringNotContainsString('name="prediction_expected"', $html);
        $this->assertStringContainsString('p&lt;0.05 &amp; more', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
    }
}
