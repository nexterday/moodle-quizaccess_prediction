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

use core_block\output\block_contents;
use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\answer;
use quizaccess_prediction\local\entries;
use quizaccess_prediction\local\history;
use quizaccess_prediction\local\presets;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\local\settings_form;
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
    /** @var start_form|null The part of the start form, once it was needed. */
    private ?start_form $form = null;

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
        return $this->form ??= new start_form($this->quizobj);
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
            entries::wait((int)$this->quiz->id, (int)$USER->id, $this->answer, $this->form()->audience());
            $this->answer = null;
        }
    }

    #[\Override]
    public function description() {
        global $DB, $USER;
        // The last attempt that is over; earlier ones are in the own history.
        $sql = "SELECT qa.id
                  FROM {quiz_attempts} qa
                  JOIN {quizaccess_prediction_entry} e ON e.attemptid = qa.id
                 WHERE qa.quiz = :quiz AND qa.userid = :userid AND qa.state IN (:submitted, :finished)
              ORDER BY qa.attempt DESC";
        $params = ['quiz' => $this->quiz->id, 'userid' => $USER->id, 'submitted' => quiz_attempt::SUBMITTED,
            'finished' => quiz_attempt::FINISHED];
        $attempts = $DB->get_records_sql($sql, $params, 0, 1);
        $links = $attempts ? [self::compare_link((int)array_key_first($attempts))] : [];
        if ($attempts || history::exists((int)$this->quiz->course)) {
            $links[] = self::link('history', ['id' => $this->quiz->course], 'historyheading');
        }
        $context = $this->quizobj->get_context();
        if (access::can_report($context)) {
            $links[] = self::link('report', ['id' => $context->instanceid], 'reportheading');
        } else if (has_capability('quizaccess/prediction:exempt', $context)) {
            $links[] = self::link('exempt', ['id' => $context->instanceid], 'exemptheading');
        }
        return $links;
    }

    #[\Override]
    public function setup_attempt_page($page) {
        $attemptid = $page->pagetype === 'mod-quiz-review' ? optional_param('attempt', 0, PARAM_INT) : 0;
        $entry = $attemptid ? entries::for_attempt($attemptid) : null;
        if ($entry && $entry->userid == $GLOBALS['USER']->id) {
            $block = new block_contents(['class' => 'block']);
            $block->title = get_string('pluginname', 'quizaccess_prediction');
            $block->content = self::compare_link($attemptid);
            $regions = $page->blocks->get_regions();
            $page->blocks->add_fake_block($block, reset($regions));
        }
    }

    /**
     * Link to the page with guess and result.
     *
     * @param int $attemptid
     * @return string HTML
     */
    private static function compare_link(int $attemptid): string {
        return self::link('compare', ['attempt' => $attemptid], 'comparelink');
    }

    /**
     * Link to a page of the plugin.
     *
     * @param string $page
     * @param array $params
     * @param string $key of the text
     * @return string HTML
     */
    private static function link(string $page, array $params, string $key): string {
        $url = new moodle_url("/mod/quiz/accessrule/prediction/$page.php", $params);
        return html_writer::link($url, get_string($key, 'quizaccess_prediction'));
    }

    #[\Override]
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        // Without the field nothing is saved, so the setting stays as it is for people who may not change it.
        if (has_capability('quizaccess/prediction:manage', $quizform->get_context())) {
            settings_form::add_to_quiz($mform, (int)$quizform->get_instance());
        }
    }

    #[\Override]
    public static function validate_settings_form_fields(array $errors, array $data, $files, mod_quiz_mod_form $quizform) {
        $own = ($data['prediction_preset'] ?? '') === settings::OWN && isset($data['prediction_own_scale']);
        return $errors + ($own ? settings_form::validate($data) : []);
    }

    #[\Override]
    public static function save_settings($quiz) {
        global $DB;
        // Without the field (web services, other plugins, people without the right) everything stays as it is.
        if (!isset($quiz->prediction_preset)) {
            return;
        }
        $row = $DB->get_record('quizaccess_prediction', ['quizid' => $quiz->id])
            ?: (object)['quizid' => $quiz->id, 'preset' => settings::OFF, 'config' => null];
        $chosen = $quiz->prediction_preset;
        $old = settings::from_json($row->config);
        $new = $chosen === settings::OWN ? $old->with_form($quiz) : (presets::all()[$chosen] ?? null);
        if ($new) {
            $row->preset = $chosen;
            $row->config = $new->to_json();
            $row->mingroup = $new->mingroup;
        } else if ($chosen !== $row->preset) {
            // Off, or something nobody knows. The settings are kept for the case that it is switched on again.
            $row->preset = settings::OFF;
        }
        if (isset($row->id)) {
            $DB->update_record('quizaccess_prediction', $row);
        } else if ($row->preset !== settings::OFF) {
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
