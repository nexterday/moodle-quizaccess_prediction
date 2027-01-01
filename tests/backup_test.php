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

use backup;
use backup_controller;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\exemptions;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\settings;
use restore_controller;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/prediction_testcase.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests copies of a quiz and of a course, also from a file somebody has edited.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_quizaccess_prediction_subplugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_quizaccess_prediction_subplugin::class)]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
final class backup_test extends prediction_testcase {
    /** @var \stdClass The quiz people have taken. */
    private \stdClass $quiz;
    /** @var \stdClass The quiz before which a note should come back. */
    private \stdClass $later;
    /** @var \stdClass A group. */
    private \stdClass $group;

    /**
     * A course in which everything of this plugin is used.
     */
    private function fill(): void {
        global $DB;
        $this->quiz = $this->quiz(['prediction_preset' => settings::RESEARCH]);
        $this->later = $this->quiz(['name' => 'Exam rehearsal']);
        \mod_quiz\quiz_settings::create((int)$this->quiz->id)->get_structure()->add_section_heading(2, 'Diagrams & tables');
        $section = $DB->get_field('quiz_sections', 'id', ['quizid' => $this->quiz->id, 'firstslot' => 2]);
        $guess = ['prediction_goal' => '90', 'prediction_expected' => '70', 'prediction_prep_d2' => 1];
        $this->finish($this->start($this->quiz, 'mara', $guess));
        $this->finish($this->start($this->quiz, 'jonas', ['prediction_skip' => 1]));
        $entry = $DB->get_record('quizaccess_prediction_entry', ['userid' => $this->people['mara']->id]);
        $DB->delete_records('quizaccess_prediction_prep');
        $DB->delete_records('quizaccess_prediction_section');
        $DB->insert_record('quizaccess_prediction_prep', (object)['entryid' => $entry->id, 'choice' => 'd2']);
        $row = ['entryid' => $entry->id, 'sectionid' => $section, 'expected' => 40];
        $DB->insert_record('quizaccess_prediction_section', (object)$row);
        notes::save((int)$entry->id, 'Ask Jonas about p<0.05 & loops', true, (int)$this->later->id);

        $this->group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->setUser($this->people['vera']);
        $context = \context_module::instance($this->quiz->cmid);
        $quiz = $DB->get_record('quiz', ['id' => $this->quiz->id]);
        exemptions::grant($quiz, $context, (int)$this->people['jonas']->id, 0, 'Broken arm');
        exemptions::grant($quiz, $context, 0, (int)$this->group->id, 'Other exam');
        $this->setAdminUser();
    }

    /**
     * Writes a backup of the course and restores it as a new one.
     *
     * @param array $settings of the backup, by name
     * @param callable|null $edit gets the folder of the backup before it is restored
     * @return int id of the new course
     */
    private function copy_course(array $settings = ['users' => true], ?callable $edit = null): int {
        global $CFG, $USER;
        $CFG->backup_file_logger_level = backup::LOG_NONE;
        $backup = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        foreach ($settings as $name => $value) {
            $backup->get_plan()->get_setting($name)->set_status(\backup_setting::NOT_LOCKED);
            $backup->get_plan()->get_setting($name)->set_value($value);
        }
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        if ($edit) {
            $edit(make_backup_temp_directory($backupid));
        }
        $courseid = \restore_dbops::create_new_course('Copy', 'copy' . random_string(5), $this->course->category);
        $restore = new restore_controller(
            $backupid,
            $courseid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();
        return $courseid;
    }

    /**
     * The copy of a quiz.
     *
     * @param int $courseid
     * @param \stdClass $quiz
     * @return \stdClass with the settings of this rule
     */
    private function copied(int $courseid, \stdClass $quiz): \stdClass {
        global $DB;
        $id = $DB->get_field('quiz', 'id', ['course' => $courseid, 'name' => $quiz->name], MUST_EXIST);
        return \mod_quiz\quiz_settings::create((int)$id)->get_quiz();
    }

    /**
     * The entry of somebody in a quiz.
     *
     * @param \stdClass $quiz
     * @param string $name
     * @return \stdClass
     */
    private function entry(\stdClass $quiz, string $name): \stdClass {
        global $DB;
        return $DB->get_record('quizaccess_prediction_entry', ['quizid' => $quiz->id, 'userid' => $this->people[$name]->id]);
    }

    public function test_course_with_people(): void {
        global $DB;
        $this->fill();
        $courseid = $this->copy_course();
        $quiz = $this->copied($courseid, $this->quiz);
        $this->assertSame(settings::RESEARCH, $quiz->prediction_preset);
        $this->assertEquals(
            settings::from_json(\mod_quiz\quiz_settings::create((int)$this->quiz->id)->get_quiz()->prediction_config),
            settings::from_json($quiz->prediction_config)
        );

        $entry = $this->entry($quiz, 'mara');
        $attempt = $DB->get_record('quiz_attempts', ['id' => $entry->attemptid]);
        $this->assertEquals([$quiz->id, $this->people['mara']->id], [$attempt->quiz, $attempt->userid]);
        $this->assertEquals([90, 70, 2], [(float)$entry->goal, (float)$entry->expected, (int)$entry->audience]);
        $this->assertSame(['d2'], entries::prep((int)$entry->id));
        $section = $DB->get_field('quiz_sections', 'id', ['quizid' => $quiz->id, 'firstslot' => 2]);
        $this->assertSame([(int)$section => 40.0], entries::sections((int)$entry->id));
        $note = notes::of_entry((int)$entry->id);
        $this->assertSame('Ask Jonas about p<0.05 & loops', $note->note);
        $this->assertEquals([1, $this->copied($courseid, $this->later)->id], [$note->shared, $note->targetquizid]);
        $this->assertEquals(1, $this->entry($quiz, 'jonas')->skipped);

        $rows = $DB->get_records('quizaccess_prediction_exempt', ['quizid' => $quiz->id], 'groupid');
        [$person, $group] = array_values($rows);
        $this->assertEquals([$this->people['jonas']->id, 'Broken arm'], [$person->userid, $person->reason]);
        $this->assertEquals([$this->people['vera']->id, $courseid], [
            $person->usermodified, $DB->get_field('groups', 'courseid', ['id' => $group->groupid]),
        ]);
        // The old quiz is as it was.
        $this->assertEquals($this->later->id, notes::of_entry((int)$this->entry($this->quiz, 'mara')->id)->targetquizid);
    }

    public function test_course_without_people(): void {
        global $DB;
        $this->fill();
        $quiz = $this->copied($this->copy_course([]), $this->quiz);
        $this->assertSame(settings::RESEARCH, $quiz->prediction_preset);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry', ['quizid' => $quiz->id]));
        $named = "quizid = ? AND (userid > 0 OR usermodified > 0 OR reason <> '')";
        $this->assertSame(0, $DB->count_records_select('quizaccess_prediction_exempt', $named, [$quiz->id]));
    }

    public function test_copied_quiz(): void {
        global $DB;
        $this->fill();
        $course = $DB->get_record('course', ['id' => $this->course->id]);
        // The function was replaced in Moodle 5.2.
        $copy = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($course)->duplicate((int)$this->quiz->cmid)
            : duplicate_module($course, get_coursemodule_from_id('quiz', $this->quiz->cmid));
        $quiz = \mod_quiz\quiz_settings::create((int)$copy->instance)->get_quiz();
        $this->assertSame(settings::RESEARCH, $quiz->prediction_preset);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry', ['quizid' => $quiz->id]));
        $this->assertSame(0, $DB->count_records_select('quizaccess_prediction_exempt', 'quizid = ? AND userid > 0', [$quiz->id]));
    }

    public function test_without_names(): void {
        global $DB;
        $this->fill();
        $quiz = $this->copied($this->copy_course(['users' => true, 'anonymize' => true], function (string $folder): void {
            foreach (glob("$folder/activities/quiz_*/quiz.xml") as $file) {
                $this->assertStringNotContainsString('Ask Jonas', file_get_contents($file));
                $this->assertStringNotContainsString('Broken arm', file_get_contents($file));
            }
        }), $this->quiz);
        $this->assertSame(2, $DB->count_records('quizaccess_prediction_entry', ['quizid' => $quiz->id]));
        $this->assertSame(1, $DB->count_records('quizaccess_prediction_note'));
    }

    public function test_edited_file(): void {
        global $DB;
        $this->fill();
        $config = json_encode(['parts' => ['goal' => 1], 'mingroup' => 1, 'audience' => 7, 'scale' => '../x']);
        $changes = [
            '~<preset>research</preset>~' => '<preset>p1</preset>',
            '~<config>.*?</config>~s' => '<config>' . $config . '</config>',
            '~<goal>90[.0]*</goal>~' => '<goal>900</goal>',
            '~<expected>70[.0]*</expected>~' => '<expected>lots</expected>',
            '~<audience>2</audience>~' => '<audience>99</audience>',
            '~<choice>d2</choice>~' => '<choice>d9</choice>',
            '~<sectionid>\d+</sectionid>~' => '<sectionid>1</sectionid>',
            '~<targetquizid>\d+</targetquizid>~' => '<targetquizid>1</targetquizid>',
            '~<note>Ask~' => '<note>' . str_repeat('x', 2000),
            '~<reason>Broken arm</reason>~' => '<reason>' . str_repeat('y', 400) . '</reason>',
            '~<groupid>[1-9]\d*</groupid>~' => '<groupid>1</groupid>',
        ];
        $DB->insert_record('quizaccess_prediction_preset', (object)['id' => 1, 'name' => 'Ours', 'config' => '{}']);
        $courseid = $this->copy_course(['users' => true], function (string $folder) use ($changes): void {
            $done = 0;
            foreach (glob("$folder/activities/quiz_*/quiz.xml") as $file) {
                $xml = file_get_contents($file);
                if (str_contains($xml, '<preset>research</preset>')) {
                    foreach ($changes as $pattern => $new) {
                        $xml = preg_replace($pattern, $new, $xml, -1, $count);
                        $this->assertGreaterThan(0, $count, $pattern);
                        $done++;
                    }
                    file_put_contents($file, $xml);
                }
            }
            $this->assertSame(count($changes), $done);
            // From another site, so a number of a preset means nothing here.
            $file = "$folder/moodle_backup.xml";
            $hash = '~(<original_site_identifier_hash>)[^<]*~';
            file_put_contents($file, preg_replace($hash, '$1elsewhere', file_get_contents($file)));
        });
        $quiz = $this->copied($courseid, $this->quiz);
        $settings = settings::from_json($quiz->prediction_config);
        $this->assertSame([settings::OWN, 5, 1], [$quiz->prediction_preset, $settings->mingroup, $settings->audience]);
        $this->assertEquals(5, $DB->get_field('quizaccess_prediction', 'mingroup', ['quizid' => $quiz->id]));
        $entry = $this->entry($quiz, 'mara');
        $this->assertSame([null, null], [$entry->goal, $entry->expected]);
        $this->assertEquals(settings::AUDIENCE_EXPORT, $entry->audience);
        $this->assertSame([[], []], [entries::prep((int)$entry->id), entries::sections((int)$entry->id)]);
        $note = notes::of_entry((int)$entry->id);
        $this->assertSame([notes::LENGTH, notes::NEVER], [strlen($note->note), (int)$note->targetquizid]);
        $exempts = array_values($DB->get_records('quizaccess_prediction_exempt', ['quizid' => $quiz->id]));
        $this->assertCount(1, $exempts);
        $this->assertSame(255, strlen($exempts[0]->reason));
    }
}
