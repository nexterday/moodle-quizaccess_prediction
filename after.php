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
 * Asks for a second guess between handing in and the result.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use quizaccess_prediction\form\after_form;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\ruler;
use quizaccess_prediction\local\second_guess;
use quizaccess_prediction\local\settings;

$attemptid = required_param('attempt', PARAM_INT);
// Where the person was going: to the review of the attempt or to the start page of the quiz.
$review = optional_param('review', 0, PARAM_BOOL);
$PAGE->set_url('/mod/quiz/accessrule/prediction/after.php', ['attempt' => $attemptid, 'review' => $review]);

$attemptobj = quiz_create_attempt_handling_errors($attemptid);
require_login($attemptobj->get_course(), false, $attemptobj->get_cm());
$entry = access::own_entry($attemptobj);
$quiz = $attemptobj->get_quiz();
$settings = settings::from_json($quiz->prediction_config ?? null);
$next = $review ? $attemptobj->review_url() : $attemptobj->view_url();
if (!second_guess::is_due($entry, $attemptobj->get_attempt(), $settings)) {
    redirect($next);
}

$scale = $settings->scale($quiz);
$form = new after_form($PAGE->url, ['scale' => $scale]);
if ($data = $form->get_data()) {
    $errors = [];
    $expected = empty($data->prediction_skip) ? ruler::read((array)$data, 'prediction_expected', $scale, false, $errors) : null;
    second_guess::save((int)$entry->id, $expected);
    redirect($next);
}

$PAGE->set_title(get_string('afterheading', 'quizaccess_prediction'));
$PAGE->set_heading($attemptobj->get_course()->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('afterheading', 'quizaccess_prediction'), 3);
echo html_writer::tag('p', get_string('afterintro', 'quizaccess_prediction'));
$form->display();
echo $OUTPUT->footer();
