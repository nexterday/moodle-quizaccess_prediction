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
 * Saves the answers of a class without names.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use mod_quiz\quiz_settings;
use quizaccess_prediction\event\report_downloaded;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\export;
use quizaccess_prediction\local\settings;

$cmid = required_param('id', PARAM_INT);
$format = optional_param('dataformat', '', PARAM_ALPHA);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
access::require_report($context);
$PAGE->set_url('/mod/quiz/accessrule/prediction/export.php', ['id' => $cmid]);
$quiz = quiz_settings::create((int)$cm->instance)->get_quiz();
$settings = settings::from_json($quiz->prediction_config ?? null);
// Part of the class next to the whole would show who is who, so there is only one file for all.
if ($settings->audience < settings::AUDIENCE_EXPORT || !access::can_see_group($cm, 0)) {
    throw new required_capability_exception($context, 'quizaccess/prediction:viewreport', 'nopermissions', '');
}
$export = new export($quiz, $context);
if ($format !== '' && $export->is_possible()) {
    report_downloaded::create(['context' => $context])->trigger();
    \core\dataformat::download_data(clean_filename("$cm->name-predictions"), $format, $export->columns(), $export->rows());
    exit;
}

$PAGE->set_title(get_string('exportheading', 'quizaccess_prediction'));
$PAGE->set_heading($course->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exportheading', 'quizaccess_prediction'), 3);
echo html_writer::tag('p', get_string('exportintro', 'quizaccess_prediction', $settings->mingroup));
if ($export->is_possible()) {
    $label = get_string('exportsave', 'quizaccess_prediction');
    echo $OUTPUT->download_dataformat_selector($label, $PAGE->url->out_omit_querystring(), 'dataformat', ['id' => $cmid]);
} else {
    $reason = get_string('figuresfew', 'quizaccess_prediction', $settings->mingroup);
    echo $OUTPUT->notification($reason, \core\output\notification::NOTIFY_INFO, false);
}
$back = new moodle_url('/mod/quiz/accessrule/prediction/report.php', ['id' => $cmid]);
echo html_writer::div(html_writer::link($back, get_string('reportheading', 'quizaccess_prediction')), 'mt-4');
echo $OUTPUT->footer();
