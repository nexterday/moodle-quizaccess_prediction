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

namespace quizaccess_prediction\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\sections;
use quizaccess_prediction\local\settings;

/**
 * What the rule stores about people.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('quizaccess_prediction_entry', [
            'quizid' => 'privacy:metadata:quizid',
            'userid' => 'privacy:metadata:userid',
            'attemptid' => 'privacy:metadata:attemptid',
            'goal' => 'privacy:metadata:goal',
            'expected' => 'privacy:metadata:expected',
            'expectedafter' => 'privacy:metadata:expectedafter',
            'afterdone' => 'privacy:metadata:afterdone',
            'timeseen' => 'privacy:metadata:timeseen',
            'audience' => 'privacy:metadata:audience',
            'skipped' => 'privacy:metadata:skipped',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:entry');
        $collection->add_database_table('quizaccess_prediction_section', [
            'entryid' => 'privacy:metadata:entryid',
            'sectionid' => 'privacy:metadata:sectionid',
            'expected' => 'privacy:metadata:sectionexpected',
        ], 'privacy:metadata:section');
        $collection->add_database_table('quizaccess_prediction_prep', [
            'entryid' => 'privacy:metadata:entryid',
            'choice' => 'privacy:metadata:choice',
        ], 'privacy:metadata:prep');
        $collection->add_database_table('quizaccess_prediction_note', [
            'entryid' => 'privacy:metadata:entryid',
            'note' => 'privacy:metadata:notetext',
            'shared' => 'privacy:metadata:shared',
            'targetquizid' => 'privacy:metadata:targetquizid',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:note');
        $collection->add_database_table('quizaccess_prediction_exempt', [
            'quizid' => 'privacy:metadata:quizid',
            'userid' => 'privacy:metadata:exemptuserid',
            'groupid' => 'privacy:metadata:exemptgroupid',
            'usermodified' => 'privacy:metadata:usermodified',
            'reason' => 'privacy:metadata:reason',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:exempt');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $tables = ['entry' => 't.userid = :userid', 'exempt' => 't.userid = :userid OR t.usermodified = :staff'];
        foreach ($tables as $table => $where) {
            $params = ['level' => CONTEXT_MODULE, 'userid' => $userid] + ($table === 'exempt' ? ['staff' => $userid] : []);
            $contextlist->add_from_sql(
                "SELECT ctx.id
                   FROM {context} ctx
                   JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                   JOIN {quizaccess_prediction_$table} t ON t.quizid = cm.instance
                  WHERE $where",
                $params
            );
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $quizid = self::quizid($userlist->get_context());
        if ($quizid) {
            $sql = 'SELECT userid FROM {quizaccess_prediction_entry} WHERE quizid = :quizid';
            $userlist->add_from_sql('userid', $sql, ['quizid' => $quizid]);
            $sql = 'SELECT userid, usermodified FROM {quizaccess_prediction_exempt} WHERE quizid = :quizid';
            $userlist->add_from_sql('userid', "$sql AND userid > 0", ['quizid' => $quizid]);
            $userlist->add_from_sql('usermodified', "$sql AND usermodified > 0", ['quizid' => $quizid]);
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$quizid = self::quizid($context)) {
                continue;
            }
            self::export_exemptions($context, $quizid, (int)$contextlist->get_user()->id);
            $conditions = ['quizid' => $quizid, 'userid' => $contextlist->get_user()->id];
            $rows = $DB->get_records('quizaccess_prediction_entry', $conditions, 'id');
            if ($rows) {
                $config = $DB->get_field('quizaccess_prediction', 'config', ['quizid' => $quizid]) ?: null;
                $labels = settings::from_json($config)->choices->labels($context, true);
                $names = sections::of_quiz($quizid, $context);
                $entries = array_map(fn($row) => self::entry($row, $labels, $names), array_values($rows));
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'quizaccess_prediction')],
                    (object)['entries' => $entries]
                );
            }
        }
    }

    /**
     * Exports exemptions somebody has got or given.
     *
     * @param \context $context
     * @param int $quizid
     * @param int $userid
     */
    private static function export_exemptions(\context $context, int $quizid, int $userid): void {
        global $DB;
        $where = 'quizid = :quizid AND (userid = :userid OR usermodified = :staff)';
        $rows = $DB->get_records_select(
            'quizaccess_prediction_exempt',
            $where,
            ['quizid' => $quizid, 'userid' => $userid, 'staff' => $userid],
            'id'
        );
        if ($rows) {
            $exemptions = array_map(fn($row) => (object)[
                'forme' => transform::yesno($row->userid == $userid),
                'enteredbyme' => transform::yesno($row->usermodified == $userid),
                'reason' => $row->reason,
                'timemodified' => transform::datetime($row->timemodified),
            ], array_values($rows));
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'quizaccess_prediction'), get_string('exemptheading', 'quizaccess_prediction')],
                (object)['exemptions' => $exemptions]
            );
        }
    }

    /**
     * One entry for the export.
     *
     * @param \stdClass $row
     * @param string[] $labels ways to prepare by key
     * @param string[] $names sections by id
     * @return \stdClass
     */
    private static function entry(\stdClass $row, array $labels, array $names): \stdClass {
        $note = notes::of_entry((int)$row->id);
        $sections = [];
        foreach (entries::sections((int)$row->id) as $id => $expected) {
            $sections[] = (object)['section' => $names[$id] ?? $id, 'expected' => $expected];
        }
        return (object)[
            'attemptid' => (int)$row->attemptid,
            'goal' => $row->goal === null ? null : (float)$row->goal,
            'expected' => $row->expected === null ? null : (float)$row->expected,
            'preparation' => array_map(fn($key) => $labels[$key] ?? $key, entries::prep((int)$row->id)),
            'sections' => $sections,
            'expectedafter' => $row->expectedafter === null ? null : (float)$row->expectedafter,
            'timeseen' => $row->timeseen ? transform::datetime($row->timeseen) : null,
            'note' => $note ? (object)[
                'text' => $note->note,
                'shared' => transform::yesno($note->shared),
                'timemodified' => transform::datetime($note->timemodified),
            ] : null,
            'audience' => get_string("audience$row->audience", 'quizaccess_prediction'),
            'skipped' => transform::yesno($row->skipped),
            'timecreated' => transform::datetime($row->timecreated),
        ];
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($quizid = self::quizid($context)) {
            entries::delete_for_quiz($quizid);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($quizid = self::quizid($context)) {
                entries::delete_for_quiz($quizid, [(int)$contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($quizid = self::quizid($userlist->get_context())) {
            entries::delete_for_quiz($quizid, $userlist->get_userids());
        }
    }

    /**
     * The quiz of a context.
     *
     * @param \context $context
     * @return int 0 if the context does not belong to a quiz
     */
    private static function quizid(\context $context): int {
        if (!$context instanceof \context_module) {
            return 0;
        }
        $cm = get_coursemodule_from_id('quiz', $context->instanceid);
        return $cm ? (int)$cm->instance : 0;
    }
}
