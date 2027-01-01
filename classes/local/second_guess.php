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

use mod_quiz\quiz_attempt;

/**
 * The guess right after handing in, as long as nobody has shown the result.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class second_guess {
    /** @var int Seconds after the end of an attempt in which the question still makes sense. */
    private const WINDOW = 1800;

    /**
     * Whether somebody should be asked now.
     *
     * @param \stdClass $entry
     * @param \stdClass $attempt row of quiz_attempts
     * @param settings $settings
     * @return bool
     */
    public static function is_due(\stdClass $entry, \stdClass $attempt, settings $settings): bool {
        return $settings->has('after') && !$entry->skipped && !$entry->afterdone && !$entry->timeseen
            && in_array($attempt->state, [quiz_attempt::SUBMITTED, quiz_attempt::FINISHED], true)
            && $attempt->timefinish > \core\di::get(\core\clock::class)->time() - self::WINDOW;
    }

    /**
     * Looks for an attempt of the current user that has just ended, and where the question belongs before the page.
     *
     * @param \stdClass $quiz row of the quiz
     * @param int $attemptid 0 for the last attempt
     * @return \stdClass|null the entry
     */
    public static function find(\stdClass $quiz, int $attemptid = 0): ?\stdClass {
        global $DB, $USER;
        $config = $DB->get_record('quizaccess_prediction', ['quizid' => $quiz->id]);
        $settings = settings::from_json($config->config ?? null);
        if (!$config || (string)$config->preset === settings::OFF || !$settings->has('after')) {
            return null;
        }
        $conditions = ['quiz' => $quiz->id, 'userid' => $USER->id] + ($attemptid ? ['id' => $attemptid] : []);
        $attempts = $DB->get_records('quiz_attempts', $conditions, 'attempt DESC', '*', 0, 1);
        $attempt = reset($attempts);
        $entry = $attempt ? entries::for_attempt((int)$attempt->id) : null;
        return $entry && self::is_due($entry, $attempt, $settings) ? $entry : null;
    }

    /**
     * Remembers that somebody has seen results, so a guess would not be one any more.
     *
     * Only recent attempts matter: after the window nobody is asked anyway.
     *
     * @param int $userid
     * @param int $courseid 0 for all courses
     * @param int $attemptid 0 for all attempts
     */
    public static function note_seen(int $userid, int $courseid = 0, int $attemptid = 0): void {
        global $DB;
        $now = \core\di::get(\core\clock::class)->time();
        $sql = "SELECT e.id, qa.id AS attemptid, q.id AS quizid
                  FROM {quizaccess_prediction_entry} e
                  JOIN {quiz_attempts} qa ON qa.id = e.attemptid
                  JOIN {quiz} q ON q.id = e.quizid
                 WHERE e.userid = :userid AND e.timeseen IS NULL AND qa.timefinish > :since";
        $params = ['userid' => $userid, 'since' => $now - self::WINDOW];
        foreach (['q.course' => $courseid, 'qa.id' => $attemptid] as $column => $id) {
            if ($id) {
                $name = str_replace('.', '', $column);
                $sql .= " AND $column = :$name";
                $params[$name] = $id;
            }
        }
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $attemptobj = quiz_attempt::create((int)$row->attemptid);
            $context = $attemptobj->get_quizobj()->get_context();
            if (results::visible($attemptobj->get_quiz(), $attemptobj->get_attempt(), $context) !== null) {
                $DB->set_field('quizaccess_prediction_entry', 'timeseen', $now, ['id' => $row->id]);
            }
        }
    }

    /**
     * Stores the answer.
     *
     * @param int $entryid
     * @param float|null $expected percent, null if the person would rather not say
     */
    public static function save(int $entryid, ?float $expected): void {
        global $DB;
        $row = ['id' => $entryid, 'expectedafter' => $expected, 'afterdone' => 1];
        $DB->update_record('quizaccess_prediction_entry', (object)$row);
    }
}
