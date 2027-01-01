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

/**
 * Figures of the class and shared notes.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use core_reportbuilder\system_report_factory;
use mod_quiz\quiz_settings;
use quizaccess_prediction\event\report_viewed;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\figures;
use quizaccess_prediction\local\people;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\reportbuilder\local\systemreports\notes;

$cmid = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
access::require_report($context);
$url = new moodle_url('/mod/quiz/accessrule/prediction/report.php', ['id' => $cmid]);
$PAGE->set_url($url);
$groupid = access::active_group($cm);

$quiz = quiz_settings::create((int)$cm->instance)->get_quiz();
$settings = settings::from_json($quiz->prediction_config ?? null);
$figures = null;
$reason = 'figuresoff';
if ($settings->audience >= settings::AUDIENCE_CLASS) {
    $people = new people($quiz);
    $rows = $groupid ? $people->by_group(access::groups($cm))[$groupid] ?? [] : $people->counted();
    $figures = $rows ? (new figures($quiz, $context, $people, $rows))->for_template() : null;
    $reason = $groupid ? 'figuresgroup' : 'figuresfew';
}
report_viewed::create(['context' => $context])->trigger();

$PAGE->set_title(get_string('reportheading', 'quizaccess_prediction'));
$PAGE->set_heading($course->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reportheading', 'quizaccess_prediction'), 3);
echo groups_print_activity_menu($cm, $url, true);
echo $OUTPUT->render_from_template('quizaccess_prediction/report', [
    'figures' => $figures,
    'reason' => get_string($reason, 'quizaccess_prediction', $settings->mingroup),
    'min' => $settings->mingroup,
    'exporturl' => $settings->audience >= settings::AUDIENCE_EXPORT && access::can_see_group($cm, 0)
        ? (new moodle_url('/mod/quiz/accessrule/prediction/export.php', ['id' => $cmid]))->out(false) : null,
    'exempturl' => has_capability('quizaccess/prediction:exempt', $context)
        ? (new moodle_url('/mod/quiz/accessrule/prediction/exempt.php', ['id' => $cmid]))->out(false) : null,
]);
if ($settings->sharing && $settings->has('reflection')) {
    echo $OUTPUT->heading(get_string('sharedheading', 'quizaccess_prediction'), 4);
    echo system_report_factory::create(notes::class, $context, '', '', 0, ['group' => $groupid])->output();
}
echo $OUTPUT->footer();
