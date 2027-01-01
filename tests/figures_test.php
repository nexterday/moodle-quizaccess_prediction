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
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\export;
use quizaccess_prediction\local\figures;
use quizaccess_prediction\local\people;
use quizaccess_prediction\local\settings;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the figures of a class, above all that nobody can be picked out.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\figures::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\people::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\export::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\results::class)]
final class figures_test extends prediction_testcase {
    /** @var int[] People with an answer, in the order in which they handed in. */
    private array $class = [];

    /**
     * Adds marked attempts with an answer, without going through the quiz.
     *
     * @param \stdClass $quiz
     * @param int $number
     * @param float $marks of 2
     * @param array $entry
     * @param string[] $prep
     */
    private function add(\stdClass $quiz, int $number, float $marks = 1, array $entry = [], array $prep = []): void {
        global $DB;
        for ($i = 0; $i < $number; $i++) {
            $place = count($this->class) + 1;
            $userid = (int)$this->person("s$quiz->id-$place")->id;
            $this->class[] = $userid;
            $attemptid = $DB->insert_record('quiz_attempts', (object)[
                'quiz' => $quiz->id, 'userid' => $userid, 'attempt' => 1, 'uniqueid' => 90000 + $place, 'layout' => '1,0',
                'state' => quiz_attempt::FINISHED, 'timestart' => 1000, 'timefinish' => 2000 + $place, 'timemodified' => 2000,
                'sumgrades' => $marks,
            ]);
            $entryid = $DB->insert_record('quizaccess_prediction_entry', (object)($entry + [
                'quizid' => $quiz->id, 'userid' => $userid, 'attemptid' => $attemptid, 'goal' => 80, 'expected' => 60,
                'audience' => 2, 'skipped' => 0, 'timecreated' => 900,
            ]));
            foreach ($prep as $choice) {
                $DB->insert_record('quizaccess_prediction_prep', (object)['entryid' => $entryid, 'choice' => $choice]);
            }
        }
    }

    /**
     * The figures of everybody.
     *
     * @param \stdClass $quiz
     * @return array|null
     */
    private function figures(\stdClass $quiz): ?array {
        $quiz = quiz_settings::create((int)$quiz->id)->get_quiz();
        $people = new people($quiz);
        $rows = $people->counted();
        return $rows ? (new figures($quiz, \context_module::instance($quiz->cmid), $people, $rows))->for_template() : null;
    }

    public function test_class_grows_in_steps(): void {
        $quiz = $this->quiz();
        $this->add($quiz, 4);
        $this->assertNull($this->figures($quiz));
        $this->add($quiz, 1, 2);
        $figures = $this->figures($quiz);
        $this->assertSame(5, $figures['number']);
        $this->assertSame(['80%', '60%', '60%'], array_column($figures['rows'], 'value'));
        $this->assertSame([10, [], []], [$figures['needed'], $figures['gaps'], $figures['prep']]);
        // The next four change nothing, whatever they have entered.
        $this->add($quiz, 4, 0, ['goal' => 10, 'expected' => 5], ['d1']);
        $this->assertSame($figures, $this->figures($quiz));
        $this->add($quiz, 1);
        $this->assertSame(10, $this->figures($quiz)['number']);
    }

    public function test_who_does_not_count(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->add($quiz, 5);
        $before = $this->figures($quiz);
        $this->add($quiz, 5, 0, ['audience' => settings::AUDIENCE_SELF]);
        $this->add($quiz, 5, 0, ['skipped' => 1]);
        $this->assertSame($before, $this->figures($quiz));
        // A second attempt of the same people is not five more people.
        $second = array_slice($this->class, 0, 5);
        $this->add($quiz, 5, 0);
        foreach (array_slice($this->class, -5) as $index => $userid) {
            $DB->set_field('quiz_attempts', 'attempt', 2, ['userid' => $userid]);
            $DB->set_field('quiz_attempts', 'userid', $second[$index], ['userid' => $userid]);
            $DB->set_field('quizaccess_prediction_entry', 'userid', $second[$index], ['userid' => $userid]);
        }
        $this->assertSame($before, $this->figures($quiz));
    }

    public function test_attempt_that_waits_for_its_marks(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->add($quiz, 11);
        // The third one has an essay. Nobody behind counts, or marking it would change the figures by one person.
        $DB->set_field('quiz_attempts', 'sumgrades', null, ['userid' => $this->class[2]]);
        $this->assertNull($this->figures($quiz));
        $DB->set_field('quiz_attempts', 'sumgrades', 1, ['userid' => $this->class[2]]);
        $this->assertSame(10, $this->figures($quiz)['number']);
    }

    public function test_shares_and_preparation(): void {
        $quiz = $this->quiz();
        $this->add($quiz, 6, 2, [], ['d1', 'd2']);
        $this->add($quiz, 4, 0, [], ['d2', 'd3']);
        $this->add($quiz, 5, 1.2, [], ['d2']);
        $figures = $this->figures($quiz);
        $gaps = array_column($figures['gaps'], 'share');
        $this->assertSame(['only a few or nobody', 'about 3 of 10', 'about 4 of 10'], $gaps);
        $this->assertSame('about 4 of 10', $figures['prep'][0]['share']);
        $this->assertSame('Result: 100% with it, 35% without', $figures['prep'][0]['results']);
        $this->assertSame(['nearly everybody', ''], [$figures['prep'][1]['share'], $figures['prep'][1]['results']]);
        $this->assertSame(['only a few or nobody', ''], [$figures['prep'][2]['share'], $figures['prep'][2]['results']]);
        // Nobody and a few look the same.
        $this->assertSame($figures['prep'][2]['share'], $figures['prep'][3]['share']);
    }

    public function test_few_without_a_value(): void {
        $quiz = $this->quiz();
        $this->add($quiz, 8);
        $this->add($quiz, 2, 1, ['goal' => null]);
        $this->assertSame(['expected', 'result'], array_column($this->figures($quiz)['rows'], 'name'));
    }

    /**
     * Sizes of groups and which of them can be shown.
     *
     * @return array
     */
    public static function group_provider(): array {
        return [
            'two halves' => [['a' => [0, 10], 'b' => [10, 10]], 20, ['a', 'b']],
            'rest of four' => [['a' => [0, 5]], 9, ['a']],
            'group in a group' => [['a' => [0, 15], 'b' => [0, 10]], 30, ['a', 'b']],
            'too small' => [['a' => [0, 4], 'b' => [4, 16]], 20, ['b']],
            'all but a few in no group' => [['a' => [0, 10], 'b' => [10, 10]], 25, ['a', 'b']],
        ];
    }

    /**
     * No group is shown whose figures, taken from those of all, would leave a few people.
     *
     * @param array $sizes first person and number of people by group
     * @param int $all
     * @param string[] $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('group_provider')]
    public function test_groups(array $sizes, int $all, array $expected): void {
        $quiz = $this->quiz();
        $this->add($quiz, $all);
        $groups = $names = [];
        foreach ($sizes as $name => [$first, $number]) {
            $names[] = $name;
            $groups[count($names)] = array_slice($this->class, $first, $number);
        }
        $people = new people(quiz_settings::create((int)$quiz->id)->get_quiz());
        $shown = $people->by_group($groups);
        $this->assertSame($expected, array_map(fn($id) => $names[$id - 1], array_keys($shown)));
        $everybody = $people->counted();
        foreach ($shown as $rows) {
            $this->assertSame(0, count($rows) % 5);
            $rest = count(array_diff_key($everybody, $rows));
            $this->assertTrue($rest === 0 || $rest >= 5 || array_diff_key($rows, $everybody) !== []);
        }
    }

    public function test_two_groups_that_differ_by_one(): void {
        global $DB;
        $quiz = $this->quiz();
        $DB->set_field('quizaccess_prediction', 'config', settings::from_json(null)->with_form(
            (object)['prediction_own_expected' => 1, 'prediction_own_mingroup' => 10]
        )->to_json(), ['quizid' => $quiz->id]);
        $this->add($quiz, 40);
        $people = new people(quiz_settings::create((int)$quiz->id)->get_quiz());
        $first = array_slice($this->class, 0, 20);
        // The same people without one: cut to full steps, ten are left, and the difference is ten as well.
        $shown = $people->by_group([1 => $first, 2 => array_slice($first, 1)]);
        $this->assertSame([20, 10], array_map(count(...), array_values($shown)));
    }

    public function test_who_sees_which_group(): void {
        global $DB;
        $quiz = $this->quiz(['groupmode' => SEPARATEGROUPS]);
        $cm = get_fast_modinfo($this->course)->get_cm($quiz->cmid);
        $context = \context_module::instance($quiz->cmid);
        [$own, $other] = [
            (int)$this->getDataGenerator()->create_group(['courseid' => $this->course->id, 'name' => 'A & B'])->id,
            (int)$this->getDataGenerator()->create_group(['courseid' => $this->course->id])->id,
        ];
        $tim = $this->person('tim', 'teacher');
        $ann = $this->person('ann');
        // As it comes from an old import; the functions of today would clean it.
        $DB->update_record('user', (object)['id' => $ann->id, 'firstname' => '<b>Ann</b>', 'lastname' => 'Ng']);
        groups_add_member($own, $ann);
        groups_add_member($other, $this->people['jonas']);
        $this->setUser($tim);
        $this->assertTrue(access::can_report($context));
        foreach ([fn() => access::active_group($cm), fn() => access::exemptable($cm)] as $page) {
            try {
                $page();
                $this->fail('Somebody in no group sees a page.');
            } catch (\moodle_exception $e) {
                $this->assertSame('nogroup', $e->errorcode);
            }
        }
        groups_add_member($own, $tim);
        $this->assertSame([false, true, false], array_map(fn($id) => access::can_see_group($cm, $id), [0, $own, $other]));
        $this->assertSame($own, access::active_group($cm));
        [$people, $groups] = access::exemptable($cm);
        $this->assertSame([(int)$ann->id], array_keys($people));
        $this->assertStringContainsString('&lt;b&gt;Ann&lt;/b&gt; Ng', reset($people));
        $this->assertSame([$own => 'A &amp; B'], $groups);
        $this->setUser($this->people['vera']);
        $this->assertTrue(access::can_see_group($cm, 0));
        $this->assertCount(3, access::exemptable($cm)[0]);
        $this->setUser($this->people['mara']);
        $this->assertFalse(access::can_report($context));
    }

    public function test_sections(): void {
        global $DB;
        $quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $section = ['quizid' => $quiz->id, 'firstslot' => 2, 'heading' => 'R & C', 'shufflequestions' => 0];
        $second = $DB->insert_record('quiz_sections', $section);
        foreach (range(1, 5) as $number) {
            $this->people["p$number"] = $this->person("p$number");
            $fields = ['prediction_goal' => '80', 'prediction_expected' => '60'];
            $fields["prediction_section_$second"] = (string)(70 + $number);
            $this->finish($this->start($quiz, "p$number", $fields), [1 => true, 2 => $number > 2]);
        }
        $this->assertSame([['name' => 'R &amp; C', 'expected' => '75%', 'result' => '60%']], $this->figures($quiz)['sections']);
    }

    public function test_file_without_names(): void {
        $quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $this->add($quiz, 6, 2, ['goal' => 91], ['d1']);
        $this->add($quiz, 3, 1);
        $this->add($quiz, 2, 0.1);
        $context = \context_module::instance($quiz->cmid);
        $export = new export(quiz_settings::create((int)$quiz->id)->get_quiz(), $context);
        $rows = $export->rows();
        $this->assertCount(10, $rows);
        $this->assertSame(array_keys($export->columns()), array_keys($rows[0]));
        // Four people are too few, so the next range is left out as well.
        $this->assertSame([''], array_values(array_unique(array_column($rows, 'result'))));
        $this->assertSame(6, array_sum(array_column($rows, 'prep_d1')));
        foreach ($this->class as $userid) {
            $this->assertStringNotContainsString((string)$userid, json_encode(array_keys($rows[0])));
        }
        $none = new export(quiz_settings::create((int)$this->quiz()->id)->get_quiz(), $context);
        $this->assertFalse($none->is_possible());
    }

    public function test_ranges_of_results(): void {
        $quiz = quiz_settings::create((int)$this->quiz()->id)->get_quiz();
        $export = new export($quiz, \context_module::instance($quiz->cmid));
        $bands = fn(array $results) => array_count_values($export->bands($results));
        $this->assertSame(['0-20' => 5, '80-100' => 5], $bands([0, 1, 5, 10, 19.9, 80, 85, 90, 99, 100]));
        // One person alone in a range: five more are left out, or the empty field would say who it is.
        $this->assertEquals(['' => 6, '80-100' => 7], $bands([5, ...array_fill(0, 5, 50), ...array_fill(0, 7, 90)]));
        $this->assertSame(['' => 4], $bands([5, 25, 45, 65]));
    }
}
