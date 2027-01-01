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
use mod_quiz\quiz_settings;

/**
 * The own guesses and notes of somebody in a course.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class history {
    /** @var int Newest attempts on the page. */
    private const LIMIT = 100;
    /** @var array[] The attempts for the template, newest first. */
    private array $attempts = [];
    /** @var int[] How often the result was above, below or just as expected. */
    private array $counts = ['above' => 0, 'same' => 0, 'below' => 0];

    /**
     * Reads the history of the current user.
     *
     * @param \stdClass $course
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course
    ) {
        global $DB, $USER;
        $sql = "SELECT qa.*
                  FROM {quizaccess_prediction_entry} e
                  JOIN {quiz_attempts} qa ON qa.id = e.attemptid
                  JOIN {quiz} q ON q.id = e.quizid
                 WHERE q.course = :course AND e.userid = :userid AND qa.preview = 0 AND qa.state IN (:submitted, :finished)
              ORDER BY qa.timefinish DESC, qa.id DESC";
        $params = ['course' => $course->id, 'userid' => $USER->id, 'submitted' => quiz_attempt::SUBMITTED,
            'finished' => quiz_attempt::FINISHED];
        $modinfo = get_fast_modinfo($course, $USER->id);
        $quizzes = [];
        foreach ($DB->get_records_sql($sql, $params, 0, self::LIMIT) as $attempt) {
            $cm = $modinfo->get_instances_of('quiz')[$attempt->quiz] ?? null;
            if ($cm) {
                $quizzes[$attempt->quiz] ??= quiz_settings::create((int)$attempt->quiz, (int)$USER->id)->get_quiz();
                $this->add($attempt, $quizzes[$attempt->quiz], $cm);
            }
        }
    }

    /**
     * Adds an attempt.
     *
     * @param \stdClass $attempt
     * @param \stdClass $quiz
     * @param \cm_info $cm
     */
    private function add(\stdClass $attempt, \stdClass $quiz, \cm_info $cm): void {
        $entry = entries::for_attempt((int)$attempt->id);
        $note = notes::of_entry((int)$entry->id);
        if ($entry->skipped && !$note) {
            return;
        }
        $row = [
            'date' => userdate($attempt->timefinish, get_string('strftimedate', 'langconfig')),
            'number' => $attempt->attempt,
            'note' => $note ? nl2br(s($note->note)) : '',
        ];
        if (!$cm->uservisible) {
            // The quiz has been hidden since. The own note stays, the rest would tell what the course hides.
            $this->attempts[] = $row + ['name' => get_string('hiddenquiz', 'quizaccess_prediction')];
            return;
        }
        // Without the questions, which nobody needs here.
        $comparison = new comparison(new quiz_attempt($attempt, $quiz, $cm, $this->course, false), $entry);
        if ($comparison->direction()) {
            $this->counts[$comparison->direction()]++;
        }
        $url = new \moodle_url('/mod/quiz/accessrule/prediction/compare.php', ['attempt' => $attempt->id]);
        $this->attempts[] = $row + $comparison->values() + [
            'name' => $cm->get_formatted_name(),
            'url' => $url->out(false),
        ];
    }

    /**
     * What the template needs.
     *
     * @param bool $onlynotes
     * @return array
     */
    public function for_template(bool $onlynotes): array {
        $attempts = $onlynotes ? array_values(array_filter($this->attempts, fn($row) => $row['note'] !== '')) : $this->attempts;
        $known = array_sum($this->counts);
        $sentence = '';
        if ($known >= 3 && !$onlynotes) {
            $parts = [];
            foreach (array_filter($this->counts) as $direction => $count) {
                // The keys are sumabove, sumsame, sumbelow.
                $parts[] = get_string("sum$direction", 'quizaccess_prediction', $count);
            }
            $list = implode(get_string('listsep', 'langconfig') . ' ', $parts);
            $sentence = get_string('historysum', 'quizaccess_prediction', ['all' => $known, 'list' => $list]);
        }
        return [
            'onlynotes' => $onlynotes,
            'sentence' => $sentence,
            'hasattempts' => (bool)$attempts,
            'attempts' => $attempts,
        ];
    }

    /**
     * Whether the current user has something to see in a course.
     *
     * @param int $courseid
     * @return bool
     */
    public static function exists(int $courseid): bool {
        global $DB, $USER;
        $sql = "SELECT 1
                  FROM {quizaccess_prediction_entry} e
                  JOIN {quiz} q ON q.id = e.quizid
                  JOIN {quiz_attempts} qa ON qa.id = e.attemptid
                 WHERE q.course = :course AND e.userid = :userid AND qa.preview = 0 AND qa.timefinish > 0";
        return $DB->record_exists_sql($sql, ['course' => $courseid, 'userid' => $USER->id]);
    }
}
