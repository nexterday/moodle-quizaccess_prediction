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

use quizaccess_prediction\event\prediction_made;

/**
 * Stores what people have entered and ties it to their attempts.
 *
 * An entry is written when the start form has been accepted, before the attempt exists. Until then it waits with the
 * attempt number 0. There is at most one waiting entry for a person and a quiz.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class entries {
    /** @var int Attempt number of an entry that waits for its attempt. */
    private const WAITING = 0;
    /** @var int Seconds after which a waiting entry is taken as left over from a start that failed. */
    private const WAIT = 900;

    /**
     * Keeps an answer until the attempt starts. A later answer replaces an earlier one.
     *
     * @param int $quizid
     * @param int $userid
     * @param answer $answer
     * @param int $audience who may use it, as the person was told just now
     */
    public static function wait(int $quizid, int $userid, answer $answer, int $audience = settings::AUDIENCE_SELF): void {
        global $DB;
        $key = ['quizid' => $quizid, 'userid' => $userid, 'attemptid' => self::WAITING];
        $row = (object)($key + [
            'goal' => $answer->goal,
            'expected' => $answer->expected,
            'skipped' => (int)$answer->skipped,
            'audience' => $audience,
            'timecreated' => \core\di::get(\core\clock::class)->time(),
        ]);
        $id = self::write($key, $row);
        foreach (['section', 'prep'] as $part) {
            $DB->delete_records("quizaccess_prediction_$part", ['entryid' => $id]);
        }
        foreach ($answer->sections as $sectionid => $expected) {
            $section = ['entryid' => $id, 'sectionid' => $sectionid, 'expected' => $expected];
            $DB->insert_record('quizaccess_prediction_section', (object)$section);
        }
        foreach ($answer->prep as $choice) {
            $DB->insert_record('quizaccess_prediction_prep', (object)['entryid' => $id, 'choice' => $choice]);
        }
    }

    /**
     * Writes the row of a waiting entry, new or over the old one.
     *
     * @param array $key
     * @param \stdClass $row
     * @return int its id
     */
    private static function write(array $key, \stdClass $row): int {
        global $DB;
        $id = $DB->get_field('quizaccess_prediction_entry', 'id', $key);
        if (!$id) {
            try {
                return $DB->insert_record('quizaccess_prediction_entry', $row);
            } catch (\dml_write_exception $e) {
                // A second click was faster. Its row is replaced below.
                $id = $DB->get_field('quizaccess_prediction_entry', 'id', $key, MUST_EXIST);
            }
        }
        $row->id = $id;
        $DB->update_record('quizaccess_prediction_entry', $row);
        return (int)$id;
    }

    /**
     * Ties the waiting entry of a person to the attempt that starts.
     *
     * @param \stdClass $attempt row of quiz_attempts
     */
    public static function bind(\stdClass $attempt): void {
        global $DB;
        $key = ['quizid' => $attempt->quiz, 'userid' => $attempt->userid];
        $row = $DB->get_record('quizaccess_prediction_entry', $key + ['attemptid' => self::WAITING]);
        if (!$row) {
            return;
        }
        if ($row->timecreated < \core\di::get(\core\clock::class)->time() - self::WAIT) {
            self::delete_rows('id = :id', ['id' => $row->id]);
            return;
        }
        if ($attempt->preview) {
            // Core does not tell rules when it deletes a preview, and it has just deleted the one before.
            self::delete_orphans('quizid = :quizid AND userid = :userid', $key);
        }
        $DB->set_field('quizaccess_prediction_entry', 'attemptid', $attempt->id, ['id' => $row->id]);
        if (!$attempt->preview) {
            $cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
            prediction_made::create([
                'objectid' => $row->id, 'userid' => $attempt->userid, 'context' => \context_module::instance($cm->id),
            ])->trigger();
        }
    }

    /**
     * The entry of an attempt.
     *
     * @param int $attemptid
     * @return \stdClass|null
     */
    public static function for_attempt(int $attemptid): ?\stdClass {
        global $DB;
        return $DB->get_record('quizaccess_prediction_entry', ['attemptid' => $attemptid]) ?: null;
    }

    /**
     * The ways to prepare somebody has ticked.
     *
     * @param int $entryid
     * @return string[] keys
     */
    public static function prep(int $entryid): array {
        global $DB;
        return $DB->get_fieldset('quizaccess_prediction_prep', 'choice', ['entryid' => $entryid]);
    }

    /**
     * What somebody expects for the sections.
     *
     * @param int $entryid
     * @return float[] percent by id of the section
     */
    public static function sections(int $entryid): array {
        global $DB;
        $rows = $DB->get_records_menu('quizaccess_prediction_section', ['entryid' => $entryid], 'id', 'sectionid, expected');
        return array_map(floatval(...), $rows);
    }

    /**
     * Deletes the entry of an attempt.
     *
     * @param int $attemptid
     */
    public static function delete_for_attempt(int $attemptid): void {
        self::delete_rows('attemptid = :attemptid', ['attemptid' => $attemptid]);
    }

    /**
     * Deletes the entries of a quiz.
     *
     * @param int $quizid
     * @param int[]|null $userids only these people, null for everybody
     */
    public static function delete_for_quiz(int $quizid, ?array $userids = null): void {
        global $DB;
        $where = 'quizid = :quizid';
        $params = ['quizid' => $quizid];
        if ($userids !== null) {
            [$in, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u', true, -1);
            $DB->delete_records_select('quizaccess_prediction_exempt', "$where AND userid $in", $params + $inparams);
            // The exemption stays for the other person, without the name of who entered it.
            $entered = "$where AND usermodified $in";
            $DB->set_field_select('quizaccess_prediction_exempt', 'usermodified', 0, $entered, $params + $inparams);
            $where .= " AND userid $in";
            $params += $inparams;
        } else {
            $DB->delete_records('quizaccess_prediction_exempt', $params);
            // Notes of other quizzes that should come back before this one.
            $DB->set_field('quizaccess_prediction_note', 'targetquizid', notes::NEVER, ['targetquizid' => $quizid]);
        }
        self::delete_rows($where, $params);
    }

    /**
     * Deletes the entries of a course whose attempts are gone.
     *
     * @param int $courseid
     */
    public static function delete_orphans_in_course(int $courseid): void {
        self::delete_orphans('quizid IN (SELECT id FROM {quiz} WHERE course = :courseid)', ['courseid' => $courseid]);
    }

    /**
     * Deletes entries whose attempt does not exist any more. Waiting ones stay.
     *
     * @param string $where
     * @param array $params
     */
    private static function delete_orphans(string $where, array $params): void {
        self::delete_rows(
            "$where AND attemptid <> :waiting AND attemptid NOT IN (SELECT id FROM {quiz_attempts})",
            $params + ['waiting' => self::WAITING]
        );
    }

    /**
     * Deletes entries with everything that hangs on them.
     *
     * @param string $where
     * @param array $params
     */
    private static function delete_rows(string $where, array $params): void {
        global $DB;
        foreach (['section', 'prep', 'note'] as $part) {
            $entries = "SELECT id FROM {quizaccess_prediction_entry} WHERE $where";
            $DB->delete_records_select("quizaccess_prediction_$part", "entryid IN ($entries)", $params);
        }
        $DB->delete_records_select('quizaccess_prediction_entry', $where, $params);
    }
}
