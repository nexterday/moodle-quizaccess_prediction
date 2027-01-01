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

use core_reportbuilder\system_report_factory;
use mod_quiz\quiz_settings;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\exemptions;
use quizaccess_prediction\local\history;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\reportbuilder\datasource\answers;
use quizaccess_prediction\reportbuilder\local\systemreports\notes as notes_report;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the own history, exemptions, events and the sources for reports.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\history::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\exemptions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\event\prediction_made::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\event\exemption_granted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\event\exemption_removed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\event\report_viewed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\event\report_downloaded::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\reportbuilder\datasource\answers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\reportbuilder\local\entities\answer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\reportbuilder\local\entities\note::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\reportbuilder\local\systemreports\notes::class)]
final class history_test extends prediction_testcase {
    /** @var string[] A complete answer. */
    private const GUESS = ['prediction_goal' => '90', 'prediction_expected' => '40'];

    /**
     * Takes a quiz with 50% as result.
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

    public function test_own_history(): void {
        global $DB;
        $this->setUser($this->people['mara']);
        $this->assertFalse(history::exists((int)$this->course->id));
        $this->assertFalse((new history($this->course))->for_template(false)['hasattempts']);
        [$first, $second, $third] = [$this->quiz(['name' => 'A & B']), $this->quiz(), $this->quiz()];
        $this->take($first);
        $entry = $this->take($second, 'mara', ['prediction_goal' => '90', 'prediction_expected' => '50']);
        $this->take($third, 'mara', ['prediction_goal' => '90', 'prediction_expected' => '70']);
        $this->take($first, 'jonas');
        notes::save((int)$entry->id, "Draw it\nfirst <b>", false, notes::NEVER);
        $this->setUser($this->people['mara']);
        $this->assertTrue(history::exists((int)$this->course->id));
        $page = (new history($this->course))->for_template(false);
        $this->assertCount(3, $page['attempts']);
        $this->assertContains('A &amp; B', array_column($page['attempts'], 'name'));
        $this->assertSame(
            '3 results so far: 1 better than you expected, 1 just as you expected, 1 lower than you expected.',
            $page['sentence']
        );
        $notes = (new history($this->course))->for_template(true)['attempts'];
        $this->assertSame(["Draw it<br />\nfirst &lt;b&gt;"], array_column($notes, 'note'));

        // A hidden mark leaves the sum as well, or it would tell which way the result went.
        $DB->set_field('quiz', 'reviewmarks', 0, ['id' => $third->id]);
        $page = (new history($this->course))->for_template(false);
        $this->assertSame('', $page['sentence']);
        $this->assertCount(2, array_filter(array_column($page['attempts'], 'headline')));

        // A hidden quiz keeps the own note and nothing else.
        set_coursemodule_visible($second->cmid, 0);
        rebuild_course_cache($this->course->id, true);
        $page = (new history($this->course))->for_template(false);
        $hidden = array_values(array_filter($page['attempts'], fn($row) => !isset($row['url'])));
        $this->assertSame(['A quiz that is hidden now'], array_column($hidden, 'name'));
        $this->assertSame(['date', 'number', 'note', 'name'], array_keys($hidden[0]));
    }

    public function test_exempted_person_and_group(): void {
        global $DB;
        $quiz = $this->quiz();
        $context = \context_module::instance($quiz->cmid);
        $asked = function (string $name) use ($quiz) {
            $this->setUser($this->people[$name]);
            return quiz_settings::create((int)$quiz->id, (int)$this->people[$name]->id)->get_access_manager(time())
                ->is_preflight_check_required(null);
        };
        $this->assertTrue($asked('mara'));
        $this->setUser($this->people['vera']);
        $sink = $this->redirectEvents();
        exemptions::grant($quiz, $context, (int)$this->people['mara']->id, 0, 'Agreed by phone');
        exemptions::grant($quiz, $context, (int)$this->people['mara']->id, 0, 'Agreed in writing');
        $this->assertSame([false, true], [$asked('mara'), $asked('jonas')]);
        $row = $DB->get_record('quizaccess_prediction_exempt', ['quizid' => $quiz->id]);
        $this->assertSame('Agreed in writing', $row->reason);

        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group, $this->people['jonas']);
        $this->setUser($this->people['vera']);
        exemptions::grant($quiz, $context, 0, (int)$group->id, 'Trial run');
        $this->assertFalse($asked('jonas'));
        // Somebody with another group sees neither of them.
        $this->assertSame([], exemptions::visible((int)$quiz->id, [1], [1]));
        $this->assertCount(2, exemptions::visible((int)$quiz->id, null, null));
        $this->setUser($this->people['vera']);
        exemptions::remove($row, $context);
        $this->assertTrue($asked('mara'));
        $events = $sink->get_events();
        // While the events are caught, nobody reacts to them.
        $sink->close();
        groups_delete_group($group);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_exempt'));
        $own = array_filter($events, fn($event) => $event->component === 'quizaccess_prediction');
        $names = array_map(fn($event) => $event->eventname, array_values($own));
        $granted = '\quizaccess_prediction\event\exemption_granted';
        $this->assertSame([$granted, $granted, $granted, '\quizaccess_prediction\event\exemption_removed'], $names);
        foreach ($own as $event) {
            $whom = $event->relateduserid ? 'the user with id' : 'the group with id';
            $this->assertStringContainsString($whom, $event->get_description());
            $this->assertNotEmpty($event->get_url());
            $this->assertNotEmpty($event::get_name());
        }
    }

    public function test_answer_in_the_log(): void {
        $quiz = $this->quiz();
        $sink = $this->redirectEvents();
        $this->take($quiz, 'mara', ['prediction_skip' => 1]);
        $events = array_filter($sink->get_events(), fn($event) => $event instanceof event\prediction_made);
        $event = reset($events);
        $this->assertCount(1, $events);
        $this->assertEquals($this->people['mara']->id, $event->userid);
        $this->assertEquals(\context_module::instance($quiz->cmid), $event->get_context());
        foreach ([event\report_viewed::class, event\report_downloaded::class] as $class) {
            $event = $class::create(['context' => \context_module::instance($quiz->cmid)]);
            $text = $event->get_description() . $event->get_url() . $event::get_name();
            $this->assertStringContainsString((string)$quiz->cmid, $text);
        }
    }

    public function test_shared_notes(): void {
        global $PAGE;
        $PAGE->set_url('/');
        $quiz = $this->quiz(['groupmode' => SEPARATEGROUPS]);
        $context = \context_module::instance($quiz->cmid);
        notes::save((int)$this->take($quiz)->id, '<b>Draw</b> it', true, notes::NEVER);
        notes::save((int)$this->take($quiz, 'jonas')->id, 'Only mine', false, notes::NEVER);
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $report = function (int $groupid) use ($context): string {
            // A page shows one group; core keeps the report for the rest of the request.
            \core_reportbuilder\manager::reset_caches();
            return system_report_factory::create(notes_report::class, $context, '', '', 0, ['group' => $groupid])->output();
        };
        $this->setUser($this->people['vera']);
        $html = $report(0);
        $this->assertStringContainsString('&lt;b&gt;Draw&lt;/b&gt; it', $html);
        $this->assertStringNotContainsString('Only mine', $html);
        $this->assertStringNotContainsString('Draw', $report((int)$group->id));
        // An assistant without this group changes the number in the request.
        $tim = $this->person('tim', 'teacher');
        $this->setUser($tim);
        foreach ([0, (int)$group->id] as $groupid) {
            try {
                $report($groupid);
                $this->fail('Foreign group is shown.');
            } catch (\core_reportbuilder\exception\report_access_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        groups_add_member($group, $tim);
        $this->assertStringNotContainsString('Draw', $report((int)$group->id));
    }

    public function test_source_for_reports(): void {
        global $DB;
        $this->setAdminUser();
        [$quiz, $closed] = [$this->quiz(['prediction_preset' => settings::RESEARCH]), $this->quiz()];
        foreach ([$quiz, $closed] as $index => $target) {
            for ($i = 0; $i < 7; $i++) {
                $attemptid = $DB->insert_record('quiz_attempts', (object)[
                    'quiz' => $target->id, 'userid' => 5000 + $i, 'attempt' => 1, 'uniqueid' => 80000 + 10 * $index + $i,
                    'layout' => '', 'state' => $i === 2 ? 'submitted' : 'finished', 'timestart' => 1, 'timefinish' => 100 + $i,
                    'timemodified' => 1, 'sumgrades' => 1,
                ]);
                $DB->insert_record('quizaccess_prediction_entry', (object)[
                    'quizid' => $target->id, 'userid' => 5000 + $i, 'attemptid' => $attemptid, 'expected' => 50 + $i,
                    'audience' => $index ? 1 : 2, 'skipped' => 0, 'timecreated' => 1,
                ]);
            }
        }
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Guesses', 'source' => answers::class, 'default' => 1]);
        $table = \core_reportbuilder\table\custom_report_table_view::create((int)$report->get('id'));
        $table->setup();
        $table->query_db(100, false);
        $values = array_map(fn($row) => array_values($table->format_row($row)), iterator_to_array($table->rawdata, false));
        // The third one waits for its marks and keeps its place.
        $this->assertSame(['50', '51', '52', '53', '54'], $this->sorted(array_column($values, 2)));
        $columns = array_keys((new answers($report))->get_columns());
        $this->assertSame([], preg_grep('/user|result|time/', preg_grep('/^answer:/', $columns)));
    }

    /**
     * Sorted values.
     *
     * @param string[] $values
     * @return string[]
     */
    private function sorted(array $values): array {
        sort($values);
        return $values;
    }
}
