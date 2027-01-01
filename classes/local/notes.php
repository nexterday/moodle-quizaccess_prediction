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

/**
 * Notes people write to themselves after a quiz.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notes {
    /** @var int Longest note, in characters. */
    public const LENGTH = 1000;
    /** @var int The note comes back before the next attempt at the same quiz. */
    public const NEXT_ATTEMPT = 0;
    /** @var int The note does not come back by itself. */
    public const NEVER = -1;

    /**
     * The note of an entry.
     *
     * @param int $entryid
     * @return \stdClass|null
     */
    public static function of_entry(int $entryid): ?\stdClass {
        global $DB;
        return $DB->get_record('quizaccess_prediction_note', ['entryid' => $entryid]) ?: null;
    }

    /**
     * Stores a note. An empty one is deleted.
     *
     * @param int $entryid
     * @param string $text
     * @param bool $shared whether the teachers can read it
     * @param int $target id of a quiz or one of the constants
     */
    public static function save(int $entryid, string $text, bool $shared, int $target): void {
        global $DB;
        $old = self::of_entry($entryid);
        $text = trim(str_replace("\r\n", "\n", $text));
        if ($text === '') {
            $DB->delete_records('quizaccess_prediction_note', ['entryid' => $entryid]);
            return;
        }
        $row = (object)['entryid' => $entryid, 'note' => $text, 'shared' => (int)$shared, 'targetquizid' => $target,
            'timemodified' => \core\di::get(\core\clock::class)->time()];
        if ($old) {
            $row->id = $old->id;
            $DB->update_record('quizaccess_prediction_note', $row);
        } else {
            $DB->insert_record('quizaccess_prediction_note', $row);
        }
    }

    /**
     * The newest notes somebody wanted to read before this quiz.
     *
     * @param int $quizid
     * @param int $userid
     * @return \stdClass[] note, timemodified, name of the quiz they were written after
     */
    public static function before_quiz(int $quizid, int $userid): array {
        global $DB;
        $sql = "SELECT n.id, n.note, n.timemodified, q.name
                  FROM {quizaccess_prediction_note} n
                  JOIN {quizaccess_prediction_entry} e ON e.id = n.entryid
                  JOIN {quiz} q ON q.id = e.quizid
                 WHERE e.userid = :userid AND (n.targetquizid = :quizid OR (n.targetquizid = :next AND e.quizid = :same))
              ORDER BY n.timemodified DESC, n.id DESC";
        $params = ['userid' => $userid, 'quizid' => $quizid, 'next' => self::NEXT_ATTEMPT, 'same' => $quizid];
        return array_values($DB->get_records_sql($sql, $params, 0, 3));
    }

    /**
     * When a note can come back.
     *
     * Only quizzes that ask something can show it: the note stands in their start form.
     *
     * @param \stdClass $quiz the quiz with the overrides of this person
     * @param settings $settings
     * @param int $userid
     * @param int $chosen what was chosen before, stays in the list
     * @return string[] by the value that is stored
     */
    public static function targets(\stdClass $quiz, settings $settings, int $userid, int $chosen = self::NEVER): array {
        global $DB;
        $targets = [];
        $used = $DB->count_records('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $userid, 'preview' => 0]);
        $again = !$quiz->attempts || $used < $quiz->attempts;
        if (($again && $settings->attempts !== 'first') || $chosen === self::NEXT_ATTEMPT) {
            $targets[self::NEXT_ATTEMPT] = get_string('remindattempt', 'quizaccess_prediction');
        }
        $quizzes = $DB->get_records_sql(
            "SELECT q.id, q.timeclose, p.config
               FROM {quiz} q
               JOIN {quizaccess_prediction} p ON p.quizid = q.id
              WHERE q.course = :course AND q.id <> :this AND p.preset IS NOT NULL AND p.preset <> :off",
            ['course' => $quiz->course, 'this' => $quiz->id, 'off' => settings::OFF]
        );
        $now = \core\di::get(\core\clock::class)->time();
        foreach (get_fast_modinfo($quiz->course, $userid)->get_instances_of('quiz') as $id => $cm) {
            $open = isset($quizzes[$id]) && $cm->uservisible && (!$quizzes[$id]->timeclose || $quizzes[$id]->timeclose > $now);
            if ($open) {
                $name = html_entity_decode($cm->get_formatted_name(), ENT_QUOTES);
                $targets[$id] = get_string('remindquiz', 'quizaccess_prediction', $name);
            }
        }
        return $targets + [self::NEVER => get_string('remindnever', 'quizaccess_prediction')];
    }
}
