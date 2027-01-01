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
 * Whose answers count in the figures of a class. All rules that keep single people out of sight are here.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class people {
    /** @var \stdClass[] One row for each person, in the order in which they handed in. */
    private array $rows;
    /** @var int Smallest number of people a figure is made of. */
    public readonly int $min;

    /**
     * Collects the first marked answer of each person.
     *
     * @param \stdClass $quiz
     * @param int $audience only answers whose authors were told that they are used for this
     */
    public function __construct(
        /** @var \stdClass The quiz. */
        private readonly \stdClass $quiz,
        int $audience = settings::AUDIENCE_CLASS
    ) {
        global $DB;
        $this->min = settings::from_json($quiz->prediction_config ?? null)->mingroup;
        $sql = "SELECT e.id, e.userid, e.goal, e.expected, e.expectedafter, qa.uniqueid, qa.sumgrades, qa.state
                  FROM {quizaccess_prediction_entry} e
                  JOIN {quiz_attempts} qa ON qa.id = e.attemptid
                 WHERE e.quizid = :quizid AND e.audience >= :audience AND e.skipped = 0 AND qa.preview = 0
                       AND qa.state IN (:finished, :submitted)
              ORDER BY qa.timefinish, qa.id";
        $params = ['quizid' => $quiz->id, 'audience' => $audience, 'finished' => quiz_attempt::FINISHED,
            'submitted' => quiz_attempt::SUBMITTED];
        $this->rows = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            if (isset($this->rows[$row->userid])) {
                continue;
            }
            $row->result = results::percent($quiz, $row);
            if ($row->result === null) {
                // Whoever is marked later would slip in before the others and change the figures alone.
                break;
            }
            $this->rows[$row->userid] = $row;
        }
    }

    /**
     * The people whose answers count, all or those of a group.
     *
     * Only full steps of the smallest number count. Else somebody who looks before and after a single person has handed
     * in could calculate what this person has entered.
     *
     * @param int[]|null $members ids of the people in the group
     * @return \stdClass[] by id of the person
     */
    public function counted(?array $members = null): array {
        $rows = $members === null ? $this->rows : array_intersect_key($this->rows, array_flip($members));
        return array_slice($rows, 0, intdiv(count($rows), $this->min) * $this->min, true);
    }

    /**
     * The groups whose figures can be shown without giving away those of a few others.
     *
     * The same for everybody who looks, so two teachers cannot put their pages together either.
     *
     * @param array $groups ids of the members by id of the group
     * @return array the counted rows by id of the group
     */
    public function by_group(array $groups): array {
        $all = $this->counted();
        $shown = [0 => $all];
        ksort($groups);
        foreach ($groups as $id => $members) {
            $rows = $this->counted($members);
            $rest = $all;
            foreach (array_slice($shown, 1, null, true) + [$id => $rows] as $other) {
                $rest = array_diff_key($rest, $other);
            }
            $safe = $rows && !$this->is_few(count($rest));
            foreach ($shown as $other) {
                $safe = $safe && !$this->gives_away($rows, $other) && !$this->gives_away($other, $rows);
            }
            if ($safe) {
                $shown[$id] = $rows;
            }
        }
        unset($shown[0]);
        return $shown;
    }

    /**
     * Whether one set lies in another one and the difference is only a few people.
     *
     * @param array $small
     * @param array $large
     * @return bool
     */
    private function gives_away(array $small, array $large): bool {
        return !array_diff_key($small, $large) && $this->is_few(count($large) - count($small));
    }

    /**
     * Whether a number of people is too small to say something about them.
     *
     * @param int $number
     * @return bool false for nobody
     */
    public function is_few(int $number): bool {
        return $number > 0 && $number < $this->min;
    }
}
