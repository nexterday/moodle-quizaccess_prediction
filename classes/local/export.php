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
 * The answers of a class as rows without names.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class export {
    /** @var int Width of a band of results, in percent. */
    private const BAND = 20;
    /** @var settings What the quiz asks. */
    private readonly settings $settings;
    /** @var people Who counts. */
    private readonly people $people;

    /**
     * Creates an export.
     *
     * @param \stdClass $quiz
     * @param \context_module $context
     */
    public function __construct(
        /** @var \stdClass The quiz. */
        private readonly \stdClass $quiz,
        /** @var \context_module Context of the quiz. */
        private readonly \context_module $context
    ) {
        $this->settings = settings::from_json($quiz->prediction_config ?? null);
        $this->people = new people($quiz, settings::AUDIENCE_EXPORT);
    }

    /**
     * Whether there are enough answers.
     *
     * @return bool
     */
    public function is_possible(): bool {
        return (bool)$this->people->counted();
    }

    /**
     * Headings of the columns.
     *
     * @return string[] by name of the column
     */
    public function columns(): array {
        $columns = [];
        foreach (['goal', 'expected', 'after', 'result'] as $name) {
            // The keys are columngoal, columnexpected, columnafter, columnresult.
            $columns[$name] = get_string("column$name", 'quizaccess_prediction');
        }
        foreach ($this->prep() as $key => $label) {
            $columns["prep_$key"] = self::heading($label);
        }
        foreach ($this->sections() as $id => $name) {
            $columns["section_$id"] = self::heading(get_string('columnsection', 'quizaccess_prediction', $name));
        }
        return $columns;
    }

    /**
     * The rows, in a new order each time, so their place says nothing about who it was.
     *
     * @return array[]
     */
    public function rows(): array {
        global $DB;
        $people = $this->people->counted();
        $bands = $this->bands(array_column($people, 'result', 'userid'));
        [$in, $params] = $DB->get_in_or_equal(array_column($people, 'id'), SQL_PARAMS_QM, '', true, 0);
        $prep = $sections = [];
        foreach ($DB->get_records_select('quizaccess_prediction_prep', "entryid $in", $params) as $row) {
            $prep[$row->entryid][$row->choice] = true;
        }
        foreach ($DB->get_records_select('quizaccess_prediction_section', "entryid $in", $params) as $row) {
            $sections[$row->entryid][$row->sectionid] = round((float)$row->expected);
        }
        $percent = fn($value) => $value === null ? '' : round((float)$value);
        $rows = [];
        foreach ($people as $person) {
            $row = [
                'goal' => $percent($person->goal),
                'expected' => $percent($person->expected),
                'after' => $percent($person->expectedafter),
                'result' => $bands[$person->userid],
            ];
            foreach (array_keys($this->prep()) as $key) {
                $row["prep_$key"] = (int)isset($prep[$person->id][$key]);
            }
            foreach (array_keys($this->sections()) as $id) {
                $row["section_$id"] = $sections[$person->id][$id] ?? '';
            }
            $rows[] = $row;
        }
        shuffle($rows);
        return $rows;
    }

    /**
     * Results as bands. Bands with a few people stay empty, because the teacher knows who got such a result.
     *
     * @param float[] $results percent by person
     * @return string[] by person
     */
    public function bands(array $results): array {
        $bands = array_map(fn($percent) => min(4, intdiv((int)floor($percent), self::BAND)), $results);
        $sizes = array_count_values($bands);
        asort($sizes);
        $hidden = 0;
        foreach ($sizes as $band => $size) {
            // If only one person were left out, the gap itself would give this person away.
            if ($size >= $this->people->min && !$this->people->is_few($hidden)) {
                break;
            }
            $hidden += $size;
            unset($sizes[$band]);
        }
        return array_map(
            fn($band) => isset($sizes[$band]) ? ($band * self::BAND) . '-' . ($band + 1) * self::BAND : '',
            $bands
        );
    }

    /**
     * Ways to prepare, if the quiz asks for them.
     *
     * @return string[] HTML by key
     */
    private function prep(): array {
        return $this->settings->has('prep') ? $this->settings->choices->labels($this->context) : [];
    }

    /**
     * The sections, if the quiz asks for them.
     *
     * @return string[] HTML by id
     */
    private function sections(): array {
        return $this->settings->has('sections') ? sections::of_quiz((int)$this->quiz->id, $this->context) : [];
    }

    /**
     * A heading as plain text that a spreadsheet does not take for a formula.
     *
     * @param string $html
     * @return string
     */
    private static function heading(string $html): string {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES));
        return preg_match('/^[=+\-@]/', $text) ? "'$text" : $text;
    }
}
