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
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\second_guess;
use quizaccess_prediction\local\settings;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the second guess and the notes.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\second_guess::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\notes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction::class)]
final class after_test extends prediction_testcase {
    /** @var string[] A complete answer. */
    private const GUESS = ['prediction_goal' => '90', 'prediction_expected' => '70'];

    /**
     * Takes a quiz.
     *
     * @param \stdClass $quiz
     * @param string $name
     * @param array $fields
     * @return \stdClass the entry
     */
    private function take(\stdClass $quiz, string $name = 'mara', array $fields = self::GUESS): \stdClass {
        $attempt = $this->start($quiz, $name, $fields);
        $this->finish($attempt);
        return entries::for_attempt($attempt->get_attemptid());
    }

    public function test_second_guess_comes_once(): void {
        global $DB;
        $quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $this->setUser($this->people['mara']);
        $this->assertNull(second_guess::find($quiz));
        $attempt = $this->start($quiz, 'mara', self::GUESS);
        $this->assertNull(second_guess::find($quiz));
        $this->finish($attempt);
        $entry = second_guess::find($quiz);
        $this->assertEquals($attempt->get_attemptid(), $entry->attemptid);
        $this->assertEquals($entry, second_guess::find($quiz, $attempt->get_attemptid()));
        // Somebody else has nothing to answer, also not with the number of this attempt.
        $this->setUser($this->people['jonas']);
        $this->assertNull(second_guess::find($quiz, $attempt->get_attemptid()));

        $this->setUser($this->people['mara']);
        second_guess::save((int)$entry->id, 61.0);
        $this->assertNull(second_guess::find($quiz));
        $this->assertSame(61.0, (float)entries::for_attempt($attempt->get_attemptid())->expectedafter);
        // Too late, or skipped before the attempt: not asked.
        $DB->set_field('quizaccess_prediction_entry', 'afterdone', 0);
        $this->assertNotNull(second_guess::find($quiz));
        $DB->set_field('quiz_attempts', 'timefinish', time() - HOURSECS);
        $this->assertNull(second_guess::find($quiz));
        $this->take($quiz, 'jonas', ['prediction_skip' => 1]);
        $this->assertNull(second_guess::find($quiz));
    }

    /**
     * Pages and services that show a result.
     *
     * @return array
     */
    public static function seen_provider(): array {
        return [
            'review' => ['review', true, true],
            'gradebook' => ['user', true, true],
            'overview of grades' => ['overview', true, true],
            'hidden result' => ['user', false, false],
            'teacher looks' => ['teacher', true, false],
        ];
    }

    /**
     * After the result has been seen, a guess would be none.
     *
     * @param string $where
     * @param bool $visible
     * @param bool $seen
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('seen_provider')]
    public function test_result_already_seen(string $where, bool $visible, bool $seen): void {
        global $DB;
        $quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $entry = $this->take($quiz);
        if (!$visible) {
            $DB->set_field('quiz', 'reviewmarks', 0, ['id' => $quiz->id]);
        }
        $mara = (int)$this->people['mara']->id;
        $this->setUser($this->people[$where === 'teacher' ? 'vera' : 'mara']);
        if ($where === 'review' || $where === 'teacher') {
            quiz_attempt::create((int)$entry->attemptid)->fire_attempt_reviewed_event();
        } else {
            // The overview belongs to the site, the report of a person to the course.
            $context = \context_course::instance($where === 'overview' ? SITEID : $this->course->id);
            $class = "\\gradereport_$where\\event\\grade_report_viewed";
            $class::create(['context' => $context, 'courseid' => $context->instanceid, 'relateduserid' => $mara])->trigger();
        }
        $this->setUser($this->people['mara']);
        $this->assertSame($seen, second_guess::find($quiz) === null);
    }

    public function test_question_comes_before_the_review(): void {
        global $PAGE;
        $quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $entry = $this->take($quiz);
        $_GET['attempt'] = $entry->attemptid;
        // The questions have set up the theme of the old page already.
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/quiz/review.php', ['attempt' => $entry->attemptid]);
        $PAGE->set_cm(get_coursemodule_from_instance('quiz', $quiz->id));
        $PAGE->set_pagetype('mod-quiz-review');
        $hook = new \core\hook\output\before_http_headers($PAGE->get_renderer('core'));
        try {
            hook_callbacks::before_http_headers($hook);
            $this->fail('No redirect.');
        } catch (\moodle_exception $e) {
            $this->assertSame('redirecterrordetected', $e->errorcode);
        }
        second_guess::save((int)$entry->id, null);
        hook_callbacks::before_http_headers($hook);
        $this->assertNull(entries::for_attempt((int)$entry->attemptid)->timeseen);
    }

    public function test_link_on_the_start_page(): void {
        $quiz = $this->quiz();
        $rules = function () use ($quiz) {
            $this->setUser($this->people['mara']);
            $quizobj = \mod_quiz\quiz_settings::create((int)$quiz->id, (int)$this->people['mara']->id);
            return implode($quizobj->get_access_manager(time())->describe_rules());
        };
        $this->assertStringNotContainsString('compare.php', $rules());
        $entry = $this->take($quiz);
        $this->assertStringContainsString("compare.php?attempt=$entry->attemptid", $rules());
    }

    public function test_note_comes_back(): void {
        global $DB;
        [$first, $second, $mara] = [$this->quiz(), $this->quiz(['name' => 'Amplifiers']), (int)$this->people['mara']->id];
        $entry = $this->take($first);
        $read = fn($quiz, $userid) => array_column(notes::before_quiz((int)$quiz->id, $userid), 'note');
        notes::save((int)$entry->id, " Draw the circuit first,\r\np<0.05 <script>alert(1)</script> ", false, notes::NEXT_ATTEMPT);
        $text = "Draw the circuit first,\np<0.05 <script>alert(1)</script>";
        $this->assertSame([[$text], []], [$read($first, $mara), $read($second, $mara)]);
        $this->assertSame([], $read($first, (int)$this->people['jonas']->id));
        notes::save((int)$entry->id, 'For the second one', true, (int)$second->id);
        $this->assertSame([[], ['For the second one']], [$read($first, $mara), $read($second, $mara)]);
        $this->assertSame(1, $DB->count_records('quizaccess_prediction_note'));

        $this->setAdminUser();
        quiz_delete_instance($second->id);
        $this->assertEquals(notes::NEVER, notes::of_entry((int)$entry->id)->targetquizid);
        notes::save((int)$entry->id, " \n ", true, notes::NEVER);
        $this->assertNull(notes::of_entry((int)$entry->id));
        notes::save((int)$entry->id, 'Gone with the attempt', true, notes::NEVER);
        entries::delete_for_attempt((int)$entry->attemptid);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_note'));
    }

    public function test_where_a_note_can_come_back(): void {
        $quiz = $this->quiz(['attempts' => 1]);
        $open = $this->quiz(['name' => 'Diodes & <b>transistors</b>']);
        $this->quiz(['visible' => 0]);
        $this->quiz(['timeclose' => time() - HOURSECS]);
        $this->quiz(['prediction_preset' => settings::OFF]);
        $targets = fn($chosen = notes::NEVER) => notes::targets(
            $quiz,
            settings::presets()[settings::PLAN],
            (int)$this->people['mara']->id,
            $chosen
        );
        $this->assertSame([notes::NEXT_ATTEMPT, (int)$open->id, notes::NEVER], array_keys($targets()));
        $this->assertSame('Before "Diodes & transistors"', $targets()[$open->id]);
        $this->take($quiz);
        $this->assertSame([(int)$open->id, notes::NEVER], array_keys($targets()));
        // What was chosen earlier is never lost when the note is saved again.
        $this->assertArrayHasKey(notes::NEXT_ATTEMPT, $targets(notes::NEXT_ATTEMPT));
    }

    public function test_beginnings_for_the_note(): void {
        $context = \context_system::instance();
        $settings = settings::presets()[settings::PLAN];
        $this->assertSame('Next time I will', $settings->starters($context)[2]);
        $same = $settings->with_form((object)['prediction_own_starters' => $settings->form_values()['prediction_own_starters']]);
        $this->assertEquals($settings, $same);
        $typed = "I & <b>my team</b>\n\nA\nB\nC";
        $own = $settings->with_form((object)['prediction_own_starters' => $typed, 'prediction_own_sharing' => 0]);
        $this->assertSame(['I &amp; my team', 'A', 'B'], $own->starters($context));
        $this->assertFalse($own->sharing);
        $none = $settings->with_form((object)['prediction_own_starters' => '']);
        $this->assertSame([], settings::from_json($none->to_json())->starters($context));
    }
}
