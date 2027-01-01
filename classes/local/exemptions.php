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

namespace quizaccess_prediction\local;

use quizaccess_prediction\event\exemption_granted;
use quizaccess_prediction\event\exemption_removed;

/**
 * People and groups who start without being asked.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exemptions {
    /**
     * Whether somebody is exempted, alone or with a group.
     *
     * @param \stdClass $quiz
     * @param int $userid
     * @return bool
     */
    public static function has(\stdClass $quiz, int $userid): bool {
        global $DB;
        $rows = $DB->get_records('quizaccess_prediction_exempt', ['quizid' => $quiz->id], '', 'id, userid, groupid');
        if (!$rows) {
            return false;
        }
        $groups = groups_get_user_groups($quiz->course, $userid)[0];
        foreach ($rows as $row) {
            if ($row->userid == $userid || ($row->groupid && in_array($row->groupid, $groups))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Exempts a person or a group. A second time only changes the reason.
     *
     * @param \stdClass $quiz
     * @param \context_module $context
     * @param int $userid 0 for a group
     * @param int $groupid 0 for a person
     * @param string $reason
     */
    public static function grant(\stdClass $quiz, \context_module $context, int $userid, int $groupid, string $reason): void {
        global $DB, $USER;
        $key = ['quizid' => $quiz->id, 'userid' => $userid, 'groupid' => $groupid];
        $row = (object)($key + ['usermodified' => $USER->id, 'reason' => $reason,
            'timemodified' => \core\di::get(\core\clock::class)->time()]);
        if ($id = $DB->get_field('quizaccess_prediction_exempt', 'id', $key)) {
            $row->id = $id;
            $DB->update_record('quizaccess_prediction_exempt', $row);
        } else {
            $row->id = $DB->insert_record('quizaccess_prediction_exempt', $row);
        }
        exemption_granted::create(self::event_data($row, $context))->trigger();
    }

    /**
     * Takes an exemption back.
     *
     * @param \stdClass $row
     * @param \context_module $context
     */
    public static function remove(\stdClass $row, \context_module $context): void {
        global $DB;
        $DB->delete_records('quizaccess_prediction_exempt', ['id' => $row->id]);
        exemption_removed::create(self::event_data($row, $context))->trigger();
    }

    /**
     * The exemptions of a quiz that somebody may see.
     *
     * @param int $quizid
     * @param int[]|null $userids only these people, null for all
     * @param int[]|null $groupids only these groups, null for all
     * @return \stdClass[] by id
     */
    public static function visible(int $quizid, ?array $userids, ?array $groupids): array {
        global $DB;
        $rows = $DB->get_records('quizaccess_prediction_exempt', ['quizid' => $quizid], 'timemodified DESC, id DESC');
        return array_filter($rows, fn($row) => $row->groupid
            ? $groupids === null || in_array($row->groupid, $groupids)
            : $userids === null || in_array($row->userid, $userids));
    }

    /**
     * Data for both events.
     *
     * @param \stdClass $row
     * @param \context_module $context
     * @return array
     */
    private static function event_data(\stdClass $row, \context_module $context): array {
        $data = ['objectid' => $row->id, 'context' => $context, 'other' => ['groupid' => (int)$row->groupid]];
        return $data + ($row->userid ? ['relateduserid' => $row->userid] : []);
    }
}
