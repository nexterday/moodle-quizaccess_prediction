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

use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
use quizaccess_prediction\local\answer;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\local\start_form;

/**
 * Asks for a guess of the own result before an attempt starts.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_prediction extends access_rule_base {
    /** @var answer|null The accepted answer, from the check until the quiz says that all rules agree. */
    private ?answer $answer = null;

    #[\Override]
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        return empty($quizobj->get_quiz()->prediction_preset) ? null : new self($quizobj, $timenow);
    }

    /**
     * The part of the start form that belongs to this rule.
     *
     * @return start_form
     */
    private function form(): start_form {
        return new start_form($this->quizobj);
    }

    #[\Override]
    public function is_preflight_check_required($attemptid) {
        return $this->form()->is_due($attemptid ? (int)$attemptid : null);
    }

    #[\Override]
    public function add_preflight_check_form_fields(preflight_check_form $quizform, MoodleQuickForm $mform, $attemptid) {
        $this->form()->add_fields($mform);
    }

    #[\Override]
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        [$this->answer, $own] = $this->form()->read($data);
        return $errors + $own;
    }

    #[\Override]
    public function notify_preflight_check_passed($attemptid) {
        global $USER;
        // Core calls this without the data of the form, and also when only another rule had asked something.
        if ($this->answer) {
            entries::wait((int)$this->quiz->id, (int)$USER->id, $this->answer);
            $this->answer = null;
        }
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        // Without the field nothing is saved, so the setting stays as it is for people who may not change it.
        if (!has_capability('quizaccess/prediction:manage', $quizform->get_context())) {
            return;
        }
        $mform->addElement('select', 'prediction_preset', get_string('pluginname', 'quizaccess_prediction'), [
            settings::OFF => get_string('presetoff', 'quizaccess_prediction'),
            settings::ONE => get_string('presetone', 'quizaccess_prediction'),
            settings::PLAN => get_string('presetplan', 'quizaccess_prediction'),
        ]);
        $mform->addHelpButton('prediction_preset', 'preset', 'quizaccess_prediction');
        $mform->setDefault('prediction_preset', settings::OFF);
    }

    #[\Override]
    public static function save_settings($quiz) {
        global $DB;
        // Without the field (web services, other plugins, people without the right) everything stays as it is.
        if (!isset($quiz->prediction_preset)) {
            return;
        }
        $row = $DB->get_record('quizaccess_prediction', ['quizid' => $quiz->id]) ?: (object)['quizid' => $quiz->id];
        $preset = settings::presets()[$quiz->prediction_preset] ?? null;
        $row->preset = $preset ? $quiz->prediction_preset : settings::OFF;
        $row->config = ($preset ?? settings::from_json($row->config ?? null))->to_json();
        if (isset($row->id)) {
            $DB->update_record('quizaccess_prediction', $row);
        } else if ($preset) {
            $DB->insert_record('quizaccess_prediction', $row);
        }
    }

    #[\Override]
    public static function delete_settings($quiz) {
        global $DB;
        entries::delete_for_quiz((int)$quiz->id);
        $DB->delete_records('quizaccess_prediction', ['quizid' => $quiz->id]);
    }

    #[\Override]
    public static function get_settings_sql($quizid) {
        return [
            'prediction.preset AS prediction_preset, prediction.config AS prediction_config',
            'LEFT JOIN {quizaccess_prediction} prediction ON prediction.quizid = quiz.id',
            [],
        ];
    }
}
