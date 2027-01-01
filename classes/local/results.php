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
use question_display_options;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Real results, read at the moment they are shown. Nothing of this is ever stored.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class results {
    /**
     * The result of an attempt, if the person who took it may see it now.
     *
     * Both the review options of the quiz and the gradebook have to agree. The caller must not say why there is no
     * result: "hidden" and "not marked yet" are a hint as well.
     *
     * @param \stdClass $quiz the quiz with the overrides of this person
     * @param \stdClass $attempt row of quiz_attempts, belongs to the person who looks
     * @param \context_module $context
     * @return float|null percent
     */
    public static function visible(\stdClass $quiz, \stdClass $attempt, \context_module $context): ?float {
        $percent = self::percent($quiz, $attempt);
        if ($percent === null) {
            return null;
        }
        $options = quiz_get_review_options($quiz, $attempt, $context);
        if ($options->marks < question_display_options::MARK_AND_MAX) {
            return null;
        }
        $hidden = self::is_hidden_in_gradebook($quiz, (int)$attempt->userid);
        return $hidden && !has_capability('moodle/grade:viewhidden', $context) ? null : $percent;
    }

    /**
     * The result of an attempt, whoever may see it.
     *
     * @param \stdClass $quiz
     * @param \stdClass $attempt
     * @return float|null percent, null if it is not finished or not completely marked
     */
    public static function percent(\stdClass $quiz, \stdClass $attempt): ?float {
        $done = $attempt->state === quiz_attempt::FINISHED && $attempt->sumgrades !== null;
        if (!$done || $quiz->sumgrades <= 0 || $quiz->grade <= 0) {
            return null;
        }
        return max(0.0, min(100.0, $attempt->sumgrades / $quiz->sumgrades * 100));
    }

    /**
     * Whether the gradebook keeps the grade of somebody back.
     *
     * @param \stdClass $quiz
     * @param int $userid
     * @return bool
     */
    private static function is_hidden_in_gradebook(\stdClass $quiz, int $userid): bool {
        $item = \grade_item::fetch(['courseid' => $quiz->course, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
            'iteminstance' => $quiz->id, 'itemnumber' => 0]);
        if (!$item) {
            return false;
        }
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]);
        return (bool)($grade ? $grade->is_hidden() : $item->is_hidden());
    }

    /**
     * The results of the sections for many attempts, with a single query.
     *
     * @param int $quizid
     * @param int[] $usageids
     * @return array percent by id of the section and id of the question usage
     */
    public static function of_sections_in_class(int $quizid, array $usageids): array {
        $marks = (new \question_engine_data_mapper())->load_questions_usages_latest_steps(
            new \qubaid_list($usageids),
            null,
            'qas.id, qa.questionusageid, qa.slot, qa.maxmark, qas.fraction'
        );
        $sums = [];
        foreach ($marks as $mark) {
            $sums[$mark->questionusageid][] = [(int)$mark->slot, $mark->fraction * $mark->maxmark, (float)$mark->maxmark];
        }
        $first = self::first_slots($quizid);
        $results = [];
        foreach ($sums as $usageid => $rows) {
            foreach (self::by_section($first, $rows) as $section => $percent) {
                $results[$section][$usageid] = $percent;
            }
        }
        return $results;
    }

    /**
     * The results of the sections of an attempt. Ask only after visible() has returned something.
     *
     * @param quiz_attempt $attemptobj
     * @return float[] percent by id of the section
     */
    public static function of_sections(quiz_attempt $attemptobj): array {
        $rows = [];
        foreach ($attemptobj->get_slots() as $slot) {
            $question = $attemptobj->get_question_attempt($slot);
            $rows[] = [(int)$slot, (float)$question->get_mark(), (float)$question->get_max_mark()];
        }
        return self::by_section(self::first_slots($attemptobj->get_quizid()), $rows);
    }

    /**
     * Where the sections of a quiz begin.
     *
     * @param int $quizid
     * @return int[] first slot by id of the section, in order
     */
    private static function first_slots(int $quizid): array {
        global $DB;
        return $DB->get_records_menu('quiz_sections', ['quizid' => $quizid], 'firstslot', 'id, firstslot');
    }

    /**
     * Adds up the marks of the questions in each section.
     *
     * @param int[] $first first slot by id of the section, in order
     * @param array[] $rows slot, mark and highest mark of each question
     * @return float[] percent by id of the section
     */
    private static function by_section(array $first, array $rows): array {
        $sums = [];
        foreach ($rows as [$slot, $mark, $max]) {
            // The last section that begins at or before the question.
            $section = array_key_last(array_filter($first, fn($start) => $start <= $slot));
            $sums[$section] = [($sums[$section][0] ?? 0) + $mark, ($sums[$section][1] ?? 0) + $max];
        }
        $sums = array_filter($sums, fn($sum) => $sum[1] > 0);
        return array_map(fn($sum) => max(0.0, min(100.0, $sum[0] / $sum[1] * 100)), $sums);
    }
}
