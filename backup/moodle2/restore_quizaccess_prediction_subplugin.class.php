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

use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\presets;
use quizaccess_prediction\local\settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Reads settings, exemptions and answers from the backup of a quiz.
 *
 * A backup file can come from anywhere and can have been edited, so each value is checked like one from a form.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_prediction_subplugin extends restore_mod_quiz_access_subplugin {
    /** @var int[] Quizzes of the old course before which a note should come back, by the new id of the note. */
    private array $targets = [];
    /** @var int The entry that sections, preparation and note belong to, 0 if it was left out. */
    private int $entryid = 0;
    /** @var string[]|null Ways to prepare this quiz knows. */
    private ?array $choices = null;

    #[\Override]
    protected function define_quiz_subplugin_structure() {
        return [
            $this->path('settings', '/quizaccess_prediction_settings'),
            $this->path('exempt', '/quizaccess_prediction_exempts/quizaccess_prediction_exempt'),
        ];
    }

    #[\Override]
    protected function define_attempt_subplugin_structure() {
        $entry = '/quizaccess_prediction_entry';
        return [
            $this->path('entry', $entry),
            $this->path('section', "$entry/quizaccess_prediction_sections/quizaccess_prediction_section"),
            $this->path('prep', "$entry/quizaccess_prediction_preps/quizaccess_prediction_prep"),
            $this->path('note', "$entry/quizaccess_prediction_note"),
        ];
    }

    /**
     * A place in the file and the method that reads it.
     *
     * @param string $name
     * @param string $path
     * @return restore_path_element
     */
    private function path(string $name, string $path): restore_path_element {
        return new restore_path_element("quizaccess_prediction_$name", $this->get_pathfor($path));
    }

    /**
     * Settings of the quiz.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_settings(array $data): void {
        global $DB;
        $quizid = (int)$this->get_new_parentid('quiz');
        $preset = (string)($data['preset'] ?? '');
        $own = preg_match('/^p\d+$/D', $preset) && !$this->task->is_samesite();
        if ($preset !== settings::OFF && $preset !== settings::OWN && ($own || !isset(presets::all()[$preset]))) {
            // A preset of another site, or one that is gone. The same number can mean something else here.
            $preset = settings::OWN;
        }
        $settings = settings::from_json($data['config'] ?? null);
        if (!$quizid || $DB->record_exists('quizaccess_prediction', ['quizid' => $quizid])) {
            return;
        }
        $DB->insert_record('quizaccess_prediction', (object)[
            'quizid' => $quizid, 'preset' => $preset, 'config' => $settings->to_json(), 'mingroup' => $settings->mingroup,
        ]);
    }

    /**
     * Somebody, or a group, who starts without being asked.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_exempt(array $data): void {
        global $DB;
        $key = ['quizid' => (int)$this->get_new_parentid('quiz'), 'userid' => 0, 'groupid' => 0];
        $isgroup = !empty($data['groupid']);
        if ($isgroup) {
            $key['groupid'] = (int)$this->get_mappingid('group', $data['groupid'], 0);
        } else {
            $key['userid'] = (int)$this->get_mappingid('user', $data['userid'] ?? 0, 0);
        }
        // Without a partner on this site the row would let somebody else through.
        if ((!$key['userid'] && !$key['groupid']) || $DB->record_exists('quizaccess_prediction_exempt', $key)) {
            return;
        }
        $reason = clean_param((string)($data['reason'] ?? ''), PARAM_TEXT);
        $DB->insert_record('quizaccess_prediction_exempt', (object)($key + [
            'usermodified' => (int)$this->get_mappingid('user', $data['usermodified'] ?? 0, 0),
            'reason' => core_text::substr($reason, 0, 255),
            'timemodified' => (int)($data['timemodified'] ?? 0),
        ]));
    }

    /**
     * What somebody has entered for an attempt.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_entry(array $data): void {
        global $DB;
        $this->entryid = 0;
        // The attempt says whose entry it is. Attempts of people who are not restored have no partner here.
        $attemptid = (int)$this->get_mappingid('quiz_attempt', $data['attemptid'] ?? 0, 0);
        $quizid = (int)$this->get_new_parentid('quiz');
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'quiz' => $quizid], 'id, userid');
        if (!$attempt || $DB->record_exists('quizaccess_prediction_entry', ['attemptid' => $attemptid])) {
            return;
        }
        $audience = (int)($data['audience'] ?? 0);
        $this->entryid = $DB->insert_record('quizaccess_prediction_entry', (object)[
            'quizid' => $quizid,
            'userid' => $attempt->userid,
            'attemptid' => $attemptid,
            'goal' => self::percent($data['goal'] ?? null),
            'expected' => self::percent($data['expected'] ?? null),
            'expectedafter' => self::percent($data['expectedafter'] ?? null),
            'afterdone' => (int)!empty($data['afterdone']),
            'timeseen' => empty($data['timeseen']) ? null : (int)$data['timeseen'],
            'audience' => max(settings::AUDIENCE_SELF, min(settings::AUDIENCE_EXPORT, $audience)),
            'skipped' => (int)!empty($data['skipped']),
            'timecreated' => (int)($data['timecreated'] ?? 0),
        ]);
    }

    /**
     * What somebody expected for a section.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_section(array $data): void {
        global $DB;
        $key = ['entryid' => $this->entryid, 'sectionid' => (int)$this->get_mappingid('quiz_section', $data['sectionid'] ?? 0, 0)];
        $expected = self::percent($data['expected'] ?? null);
        $known = $this->entryid && $key['sectionid'] && $expected !== null;
        if ($known && !$DB->record_exists('quizaccess_prediction_section', $key)) {
            $DB->insert_record('quizaccess_prediction_section', (object)($key + ['expected' => $expected]));
        }
    }

    /**
     * A way to prepare somebody has ticked.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_prep(array $data): void {
        global $DB;
        if ($this->choices === null) {
            $config = $DB->get_field('quizaccess_prediction', 'config', ['quizid' => $this->get_new_parentid('quiz')]);
            $this->choices = array_column(settings::from_json($config ?: null)->choices->export(), 'key');
        }
        $key = ['entryid' => $this->entryid, 'choice' => (string)($data['choice'] ?? '')];
        $known = $this->entryid && in_array($key['choice'], $this->choices, true);
        if ($known && !$DB->record_exists('quizaccess_prediction_prep', $key)) {
            $DB->insert_record('quizaccess_prediction_prep', (object)$key);
        }
    }

    /**
     * What somebody has written after an attempt.
     *
     * @param array $data
     */
    public function process_quizaccess_prediction_note(array $data): void {
        global $DB;
        $text = core_text::substr(trim((string)($data['note'] ?? '')), 0, notes::LENGTH);
        if (!$this->entryid || $text === '' || notes::of_entry($this->entryid)) {
            return;
        }
        $target = (int)($data['targetquizid'] ?? notes::NEVER);
        $id = $DB->insert_record('quizaccess_prediction_note', (object)[
            'entryid' => $this->entryid,
            'note' => $text,
            'shared' => (int)!empty($data['shared']),
            'targetquizid' => $target === notes::NEXT_ATTEMPT ? $target : notes::NEVER,
            'timemodified' => (int)($data['timemodified'] ?? 0),
        ]);
        if ($target > 0) {
            $this->targets[$id] = $target;
        }
    }

    /**
     * Points notes to the new quizzes. A note can wait for a quiz that is restored after its own.
     */
    public function after_restore_attempt(): void {
        global $DB;
        foreach ($this->targets as $id => $target) {
            if ($quizid = (int)$this->get_mappingid('quiz', $target, 0)) {
                $DB->set_field('quizaccess_prediction_note', 'targetquizid', $quizid, ['id' => $id]);
            }
        }
    }

    /**
     * A value between 0 and 100.
     *
     * @param mixed $value
     * @return float|null null for everything else
     */
    private static function percent(mixed $value): ?float {
        return is_numeric($value) && $value >= 0 && $value <= 100 ? (float)$value : null;
    }
}
