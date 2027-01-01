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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use quizaccess_prediction\local\exemptions;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\privacy\provider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests what is told, exported and deleted on request.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\privacy\provider::class)]
final class privacy_test extends prediction_testcase {
    /** @var string[] A complete answer. */
    private const GUESS = ['prediction_goal' => '90', 'prediction_expected' => '70'];

    public function test_metadata_covers_all_columns(): void {
        global $CFG, $DB;
        $described = [];
        foreach (provider::get_metadata(new collection('quizaccess_prediction'))->get_collection() as $item) {
            $described[$item->get_name()] = $item->get_privacy_fields();
            foreach ([$item->get_summary(), ...array_values($item->get_privacy_fields())] as $key) {
                $this->assertTrue(get_string_manager()->string_exists($key, 'quizaccess_prediction'), $key);
            }
        }
        $file = new \xmldb_file(\core_component::get_component_directory('quizaccess_prediction') . '/db/install.xml');
        $file->loadXMLStructure();
        foreach ($file->getStructure()->getTables() as $table) {
            // Settings belong to nobody.
            if (in_array($table->getName(), ['quizaccess_prediction', 'quizaccess_prediction_preset'], true)) {
                continue;
            }
            $columns = array_diff(array_map(fn($field) => $field->getName(), $table->getFields()), ['id']);
            $this->assertEqualsCanonicalizing($columns, array_keys($described[$table->getName()] ?? []), $table->getName());
        }
    }

    public function test_export_and_delete(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->start($quiz, 'mara', self::GUESS);
        $this->start($quiz, 'jonas', self::GUESS);
        $context = \context_module::instance($quiz->cmid);
        [$mara, $jonas] = [$this->people['mara'], $this->people['jonas']];

        $this->assertEquals([$context->id], provider::get_contexts_for_userid((int)$mara->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid((int)$this->people['vera']->id)->get_contextids());
        $users = new userlist($context, 'quizaccess_prediction');
        provider::get_users_in_context($users);
        $this->assertEqualsCanonicalizing([$mara->id, $jonas->id], $users->get_userids());

        $list = new approved_contextlist($mara, 'quizaccess_prediction', [$context->id]);
        provider::export_user_data($list);
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'quizaccess_prediction')]);
        $this->assertCount(1, $data->entries);
        $this->assertSame(70.0, $data->entries[0]->expected);

        provider::delete_data_for_user($list);
        $this->assertSame([(string)$jonas->id], array_map('strval', $DB->get_fieldset('quizaccess_prediction_entry', 'userid')));
        provider::delete_data_for_users(new approved_userlist($context, 'quizaccess_prediction', [$jonas->id]));
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));
        $this->start($quiz, 'vera', self::GUESS);
        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(0, $DB->count_records('quizaccess_prediction_entry'));
    }

    public function test_notes_and_exemptions(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->finish($this->start($quiz, 'mara', self::GUESS));
        $this->finish($this->start($quiz, 'jonas', self::GUESS));
        [$mara, $jonas, $vera] = [$this->people['mara'], $this->people['jonas'], $this->people['vera']];
        $entry = fn($user) => (int)$DB->get_field('quizaccess_prediction_entry', 'id', ['userid' => $user->id]);
        notes::save($entry($mara), 'Draw the circuit first', true, notes::NEXT_ATTEMPT);
        notes::save($entry($jonas), 'Read p<0.05 again', false, notes::NEVER);
        $context = \context_module::instance($quiz->cmid);
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->setUser($vera);
        exemptions::grant($quiz, $context, (int)$mara->id, 0, 'Agreed by phone');
        exemptions::grant($quiz, $context, 0, (int)$group->id, 'Other exam');

        $path = [get_string('pluginname', 'quizaccess_prediction')];
        $list = new approved_contextlist($mara, 'quizaccess_prediction', [$context->id]);
        provider::export_user_data($list);
        $note = writer::with_context($context)->get_data($path)->entries[0]->note;
        $this->assertSame(['Draw the circuit first', get_string('yes')], [$note->text, $note->shared]);
        $exported = writer::with_context($context)->get_data([...$path, get_string('exemptheading', 'quizaccess_prediction')]);
        $this->assertSame(['Agreed by phone'], array_column($exported->exemptions, 'reason'));

        // The teacher has answered nothing, but has entered two exemptions.
        $this->assertEquals([$context->id], provider::get_contexts_for_userid((int)$vera->id)->get_contextids());
        writer::reset();
        $teacher = new approved_contextlist($vera, 'quizaccess_prediction', [$context->id]);
        provider::export_user_data($teacher);
        $exported = writer::with_context($context)->get_data([...$path, get_string('exemptheading', 'quizaccess_prediction')]);
        $this->assertCount(2, $exported->exemptions);
        provider::delete_data_for_user($teacher);
        $this->assertSame([0, 2], [
            $DB->count_records('quizaccess_prediction_exempt', ['usermodified' => $vera->id]),
            $DB->count_records('quizaccess_prediction_exempt'),
        ]);

        provider::delete_data_for_user($list);
        $this->assertSame(['Read p<0.05 again'], $DB->get_fieldset('quizaccess_prediction_note', 'note'));
        $this->assertEquals([0], $DB->get_fieldset('quizaccess_prediction_exempt', 'userid'));
        provider::delete_data_for_all_users_in_context($context);
        foreach (['entry', 'note', 'exempt'] as $table) {
            $this->assertSame(0, $DB->count_records("quizaccess_prediction_$table"), $table);
        }
    }
}
