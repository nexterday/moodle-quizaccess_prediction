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
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\comparison;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\results;
use quizaccess_prediction\local\scale;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests what stands next to the guess, and when a result may be shown at all.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\comparison::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\results::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\ruler::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\scale::class)]
final class comparison_test extends prediction_testcase {
    /**
     * Takes a quiz: one of two questions right, so the result is 50%.
     *
     * @param \stdClass $quiz
     * @param array $fields
     * @return int id of the attempt
     */
    private function take(\stdClass $quiz, array $fields = ['prediction_goal' => '80', 'prediction_expected' => '44']): int {
        $attempt = $this->start($quiz, 'mara', $fields);
        $this->finish($attempt);
        return $attempt->get_attemptid();
    }

    /**
     * What the page shows now.
     *
     * @param int $attemptid
     * @return array
     */
    private function page(int $attemptid): array {
        $this->setUser($this->people['mara']);
        return (new comparison(quiz_attempt::create($attemptid), entries::for_attempt($attemptid)))->for_template();
    }

    /**
     * Checks that nothing on the page tells the result.
     *
     * @param array $page
     */
    private function assert_no_result(array $page): void {
        $this->assertSame([true, '', ''], [$page['waiting'], $page['headline'], $page['goalline']]);
        $this->assertSame(['goal', 'expected'], array_column($page['rows'], 'name'));
        $this->assertArrayNotHasKey('result', $page['ruler']);
        $this->assertSame([], array_filter(array_column($page['sections'], 'result')));
    }

    public function test_guess_and_result(): void {
        global $DB;
        $id = $this->take($this->quiz());
        $page = $this->page($id);
        $this->assertSame('6 points better than you expected', $page['headline']);
        $this->assertSame('30 points to your goal', $page['goalline']);
        $this->assertSame(['80%', '44%', '50%'], array_column($page['rows'], 'value'));
        // A regrade counts at once, because the result is stored nowhere.
        $DB->set_field('quiz_attempts', 'sumgrades', 2, ['id' => $id]);
        $this->assertSame('20 points above your goal', $this->page($id)['goalline']);
        $DB->set_field('quiz_attempts', 'sumgrades', null, ['id' => $id]);
        $this->assert_no_result($this->page($id));
    }

    public function test_result_hidden_by_the_quiz(): void {
        global $DB;
        $quiz = $this->quiz(['prediction_preset' => 'research']);
        $DB->insert_record('quiz_sections', ['quizid' => $quiz->id, 'firstslot' => 2, 'heading' => 'Two', 'shufflequestions' => 0]);
        $second = $DB->get_field('quiz_sections', 'id', ['quizid' => $quiz->id, 'firstslot' => 2]);
        $id = $this->take($quiz, ['prediction_goal' => '80', 'prediction_expected' => '44', "prediction_section_$second" => '90']);
        $this->assertSame('0%', $this->page($id)['sections'][0]['result']);
        $this->assertSame('90 points lower than you expected', $this->page($id)['sections'][0]['sentence']);
        $DB->set_field('quiz', 'reviewmarks', 0, ['id' => $quiz->id]);
        $this->assert_no_result($this->page($id));
        // Only the maximum is visible, not the mark.
        $DB->set_field('quiz', 'reviewmarks', 0, ['id' => $quiz->id]);
        $DB->set_field('quiz', 'reviewmaxmarks', 0x11110, ['id' => $quiz->id]);
        $this->assert_no_result($this->page($id));
    }

    public function test_result_hidden_by_the_gradebook(): void {
        $quiz = $this->quiz();
        $id = $this->take($quiz);
        $item = \grade_item::fetch(['itemmodule' => 'quiz', 'iteminstance' => $quiz->id, 'courseid' => $this->course->id]);
        $item->set_hidden(1);
        $this->assert_no_result($this->page($id));
        $item->set_hidden(time() + HOURSECS);
        $this->assert_no_result($this->page($id));
        $item->set_hidden(0);
        $this->assertFalse($this->page($id)['waiting']);
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $this->people['mara']->id]);
        $grade->set_hidden(1);
        $this->assert_no_result($this->page($id));
    }

    public function test_override_decides_when_marks_are_shown(): void {
        global $DB;
        $now = time();
        $quiz = $this->quiz();
        $id = $this->take($quiz);
        // Marks only after the quiz has closed, which for this person is in an hour.
        $DB->update_record('quiz', (object)['id' => $quiz->id, 'timeclose' => $now - HOURSECS, 'reviewmarks' => 0x00010]);
        $this->assertFalse($this->page($id)['waiting']);
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_override(
            ['quiz' => $quiz->id, 'userid' => $this->people['mara']->id, 'timeclose' => $now + HOURSECS]
        );
        $this->assert_no_result($this->page($id));
    }

    public function test_only_the_own_attempt(): void {
        $id = $this->take($this->quiz());
        foreach (['jonas', 'vera'] as $name) {
            $this->setUser($this->people[$name]);
            try {
                access::own_entry(quiz_attempt::create($id));
                $this->fail("$name can open the page.");
            } catch (\moodle_exception $e) {
                $this->assertSame('errornoentry', $e->errorcode);
            }
        }
        $this->setUser($this->people['mara']);
        $this->assertEquals($id, access::own_entry(quiz_attempt::create($id))->attemptid);
    }

    public function test_skipped(): void {
        $page = $this->page($this->take($this->quiz(), ['prediction_skip' => 1]));
        $this->assertSame([true, '', 1], [$page['skipped'], $page['headline'], count($page['rows'])]);
    }

    public function test_result_stays_on_the_ruler(): void {
        $quiz = (object)['sumgrades' => 2, 'grade' => 20];
        $attempt = fn($sum) => (object)['state' => quiz_attempt::FINISHED, 'sumgrades' => $sum];
        $this->assertSame([0.0, 100.0], [results::percent($quiz, $attempt(-1)), results::percent($quiz, $attempt(3))]);
        $this->assertNull(results::percent((object)['sumgrades' => 0, 'grade' => 20], $attempt(1)));
    }

    /**
     * Sentences about the difference.
     *
     * @return array
     */
    public static function sentence_provider(): array {
        return [
            'same after rounding' => [scale::PERCENT, 72.4, 71.6, 'gap', 'Just what you expected'],
            'one point' => [scale::PERCENT, 72.0, 73.0, 'gap', '1 point better than you expected'],
            'lower' => [scale::PERCENT, 72.0, 52.0, 'gap', '20 points lower than you expected'],
            'marks' => [scale::MARKS, 75.0, 82.5, 'gap', '1.5 marks better than you expected'],
            'one mark' => [scale::MARKS, 75.0, 70.0, 'goal', '1 mark to your goal'],
            'words, same fifth' => [scale::WORDS, 70.0, 79.9, 'gap', 'About what you expected'],
            'words, next fifth' => [scale::WORDS, 70.0, 80.0, 'gap', 'Better than you expected'],
            'goal' => [scale::PERCENT, 80.0, 80.0, 'goal', 'You reached your goal'],
        ];
    }

    /**
     * The sentence fits the figures people see.
     *
     * @param string $type
     * @param float $entered
     * @param float $result
     * @param string $key
     * @param string $sentence
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sentence_provider')]
    public function test_sentences(string $type, float $entered, float $result, string $key, string $sentence): void {
        $scale = new scale($type, 20.0, 2);
        $this->assertSame($sentence, comparison::sentence($scale, $entered, $result, $key));
        $this->assertSame('', comparison::sentence($scale, null, $result, $key));
    }
}
